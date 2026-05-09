<?php

namespace App\Http\Controllers;

use App\Http\Concerns\ResolvesTablePerPage;
use App\Http\Requests\MemberGenerateUrlRequest;
use App\Enums\Role as UserRole;
use App\Models\ShortUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class MemberPanelController extends Controller
{
    use ResolvesTablePerPage;

    public function panel(Request $request)
    {
        $member = auth()->user();
        if (! $member->hasRole(UserRole::Member)) {
            abort(403, 'Only member can access this panel.');
        }

        $tab = $request->string('tab', 'dashboard')->toString();
        $period = $request->string('period', 'this_month')->toString();
        $perPage = $this->tablePerPage($request);
        $shortUrls = $this->buildFilteredUrlsQuery($member->company_id, $member->id, $period)->paginate($perPage, ['*'], 'urls_page');

        return view('member.panel', compact('tab', 'shortUrls', 'period'));
    }

    public function generateUrl(MemberGenerateUrlRequest $request)
    {
        $member = auth()->user();
        if (! $member->hasRole(UserRole::Member)) {
            abort(403, 'Only member can generate URLs.');
        }

        $data = $request->validated();

        $code = Str::lower(Str::random(8));
        while (ShortUrl::where('code', $code)->exists()) {
            $code = Str::lower(Str::random(8));
        }

        ShortUrl::create([
            'company_id' => $member->company_id,
            'created_by' => $member->id,
            'code' => $code,
            'original_url' => $data['original_url'],
        ]);

        return redirect()->route('member.panel', ['tab' => 'urls'])->with('status', 'Short URL generated successfully.');
    }

    public function downloadUrls(Request $request)
    {
        $member = auth()->user();
        if (! $member->hasRole(UserRole::Member)) {
            abort(403, 'Only member can download URLs.');
        }

        $period = $request->string('period', 'this_month')->toString();
        $rows = $this->buildFilteredUrlsQuery($member->company_id, $member->id, $period)->get();

        $filename = 'member-generated-urls-'.$period.'-'.Carbon::now()->format('Ymd_His').'.csv';
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, ['Short URL', 'Long URL', 'Hits', 'Created On']);

        foreach ($rows as $url) {
            fputcsv($handle, [
                url('/s/'.$url->code),
                $url->original_url,
                $url->hits ?? 0,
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

    private function buildFilteredUrlsQuery(int $companyId, int $memberId, string $period)
    {
        $query = ShortUrl::query()
            ->with(['company', 'creator'])
            ->where('company_id', $companyId)
            ->where('created_by', $memberId)
            ->latest();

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

