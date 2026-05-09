<?php

namespace App\Http\Controllers;

use App\Http\Concerns\ResolvesTablePerPage;
use App\Enums\Role;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    use ResolvesTablePerPage;

    public function panel(Request $request)
    {
        $user = auth()->user();
        if (! $user->hasRole(Role::SuperAdmin)) {
            abort(403, 'Only SuperAdmin can access this panel.');
        }

        $tab = $request->string('tab', 'dashboard')->toString();
        $period = $request->string('period', 'this_month')->toString();
        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();
        $companyId = $request->input('company_id');
        $perPage = $this->tablePerPage($request);

        $clients = Company::query()
            ->whereHas('invitations', function ($query) use ($user) {
                $query->where('invited_by', $user->id)
                    ->where('role', Role::Admin->value);
            })
            ->whereHas('users', function ($query) {
                $query->where('role', Role::Admin->value);
            })
            ->withCount(['users', 'shortUrls'])
            ->withSum('shortUrls as total_url_hits', 'hits')
            ->with(['users' => function ($query) {
                $query->where('role', Role::Admin->value)->select('id', 'company_id', 'name', 'email', 'role');
            }])
            ->latest()
            ->paginate($perPage, ['*'], 'clients_page');

        $urlsQuery = ShortUrl::query()->with(['company', 'creator'])->latest();

        if (! empty($companyId)) {
            $urlsQuery->where('company_id', $companyId);
        }

        if ($period === 'today') {
            $urlsQuery->whereDate('created_at', now()->toDateString());
        } elseif ($period === 'last_week') {
            $lastWeekStart = now()->subWeek()->startOfWeek();
            $lastWeekEnd = now()->subWeek()->endOfWeek();
            $urlsQuery->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd]);
        } elseif ($period === 'last_month') {
            $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
            $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth();
            $urlsQuery->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd]);
        } elseif ($period === 'custom' && $startDate && $endDate) {
            $urlsQuery->whereBetween('created_at', [
                $startDate.' 00:00:00',
                $endDate.' 23:59:59',
            ]);
        } else {
            $urlsQuery->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        }

        $shortUrls = $urlsQuery->paginate($perPage, ['*'], 'urls_page');
        $companies = Company::query()->orderBy('name')->get();

        return view('super-admin.panel', compact(
            'tab',
            'clients',
            'shortUrls',
            'period',
            'startDate',
            'endDate',
            'companies',
            'companyId'
        ));
    }

    public function inviteClient(Request $request)
    {
        $user = auth()->user();
        if (! $user->hasRole(Role::SuperAdmin)) {
            abort(403, 'Only SuperAdmin can invite clients.');
        }

        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:255', 'unique:companies,name'],
            'email' => ['required', 'email', Rule::unique(User::class, 'email')],
        ]);

        $company = Company::create([
            'name' => $data['client_name'],
        ]);

        $adminUser = User::create([
            'company_id' => $company->id,
            'name' => $data['client_name'],
            'email' => $data['email'],
            'role' => Role::Admin->value,
            'password' => 'password',
        ]);

        Invitation::create([
            'invited_by' => $user->id,
            'company_id' => $company->id,
            'invitee_name' => $adminUser->name,
            'email' => $adminUser->email,
            'role' => Role::Admin->value,
            'token' => Str::uuid()->toString(),
        ]);

        return redirect()
            ->route('super-admin.panel', ['tab' => 'clients'])
            ->with('status', 'Client created and invitation sent.');
    }

    public function downloadUrls(Request $request)
    {
        $user = auth()->user();
        if (! $user->hasRole(Role::SuperAdmin)) {
            abort(403, 'Only SuperAdmin can download URLs.');
        }

        $period = $request->string('period', 'this_month')->toString();
        $rows = $this->buildFilteredUrlsQuery($period)->get();

        $filename = 'super-admin-urls-'.$period.'-'.Carbon::now()->format('Ymd_His').'.csv';
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, ['Short URL', 'Long URL', 'Hits', 'Client', 'Created On']);

        foreach ($rows as $url) {
            fputcsv($handle, [
                url('/s/'.$url->code),
                $url->original_url,
                $url->hits ?? 0,
                $url->company?->name,
                optional($url->created_at)->format('Y-m-d H:i:s'),
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function buildFilteredUrlsQuery(string $period)
    {
        $query = ShortUrl::query()->with(['company', 'creator'])->latest();

        if ($period === 'today') {
            $query->whereDate('created_at', now()->toDateString());
        } elseif ($period === 'last_week') {
            $lastWeekStart = now()->subWeek()->startOfWeek();
            $lastWeekEnd = now()->subWeek()->endOfWeek();
            $query->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd]);
        } elseif ($period === 'last_month') {
            $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
            $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth();
            $query->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd]);
        } else {
            $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        }

        return $query;
    }
}
