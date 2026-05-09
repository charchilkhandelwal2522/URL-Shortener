<?php

namespace App\Http\Controllers;

use App\Http\Concerns\ResolvesTablePerPage;
use App\Enums\Role as UserRole;
use App\Models\Invitation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminPanelController extends Controller
{
    use ResolvesTablePerPage;

    public function panel(Request $request)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can access this panel.');
        }

        $this->ensureDefaultRolesAndPermissions($admin->company_id);

        $tab = $request->string('tab', 'dashboard')->toString();
        $period = $request->string('period', 'this_month')->toString();
        $perPage = $this->tablePerPage($request);

        $employees = User::query()
            ->where('company_id', $admin->company_id)
            ->whereIn('role', [UserRole::Admin->value, UserRole::Member->value])
            ->withCount('shortUrls')
            ->withSum('shortUrls as total_url_hits', 'hits')
            ->latest()
            ->paginate($perPage, ['*'], 'employees_page');

        $invitations = Invitation::query()
            ->where('company_id', $admin->company_id)
            ->latest()
            ->get();

        $permissions = Permission::query()->orderBy('name')->get();
        $roles = Role::query()
            ->where(function ($query) use ($admin) {
                $query->where('company_id', $admin->company_id)
                    ->orWhereNull('company_id');
            })
            ->with('permissions')
            ->latest()
            ->get();
        $selectedRoleId = $request->integer('role_id');
        $selectedRole = $roles->firstWhere('id', $selectedRoleId) ?? $roles->first();

        $urlsQuery = $this->buildFilteredUrlsQuery($admin->company_id, $period);

        $shortUrls = $urlsQuery->paginate($perPage, ['*'], 'urls_page');

        return view('admin.panel', compact(
            'tab',
            'employees',
            'invitations',
            'permissions',
            'roles',
            'selectedRole',
            'shortUrls',
            'period'
        ));
    }

    public function inviteEmployee(Request $request)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can invite employees.');
        }

        abort_unless($admin->company_id, 403, 'Admin must belong to a company (tenant).');

        $data = $request->validate([
            'invitee_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique(User::class, 'email')],
            'role' => ['required', 'in:admin,member'],
        ]);

        User::create([
            'company_id' => $admin->company_id,
            'name' => $data['invitee_name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => 'password',
        ]);

        return redirect()->route('admin.panel', ['tab' => 'employees'])->with('status', 'Employee created for your company.');
    }

    public function createRole(Request $request)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can create roles.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        Role::create([
            'company_id' => $admin->company_id,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'is_system' => false,
        ]);

        return redirect()->route('admin.panel', ['tab' => 'roles'])->with('status', 'Role created successfully.');
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can update role permissions.');
        }

        if ($role->company_id !== $admin->company_id) {
            abort(403, 'Role is outside your company.');
        }

        $data = $request->validate([
            'permission_ids' => ['array'],
            'permission_ids.*' => ['exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permission_ids'] ?? []);

        return redirect()->route('admin.panel', [
            'tab' => 'roles',
            'role_id' => $role->id,
        ])->with('status', 'Permissions updated successfully.');
    }

    public function assignRole(Request $request)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can assign roles.');
        }

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'company_role_id' => ['required', 'exists:roles,id'],
        ]);

        $user = User::where('company_id', $admin->company_id)->findOrFail($data['user_id']);
        $role = Role::where('company_id', $admin->company_id)->findOrFail($data['company_role_id']);

        $user->role = $role->slug;
        $user->save();

        return redirect()->route('admin.panel', ['tab' => 'roles'])->with('status', 'Role assigned to employee.');
    }

    public function generateUrl(Request $request)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can generate URLs.');
        }

        $data = $request->validate([
            'original_url' => ['required', 'url'],
        ]);

        $code = Str::lower(Str::random(8));
        while (ShortUrl::where('code', $code)->exists()) {
            $code = Str::lower(Str::random(8));
        }

        ShortUrl::create([
            'company_id' => $admin->company_id,
            'created_by' => $admin->id,
            'code' => $code,
            'original_url' => $data['original_url'],
        ]);

        return redirect()->route('admin.panel', ['tab' => 'urls'])->with('status', 'Short URL generated successfully.');
    }

    public function downloadUrls(Request $request)
    {
        $admin = auth()->user();
        if (! $admin->hasRole(UserRole::Admin)) {
            abort(403, 'Only admin can download URLs.');
        }

        $period = $request->string('period', 'this_month')->toString();
        $rows = $this->buildFilteredUrlsQuery($admin->company_id, $period)->get();

        $filename = 'generated-urls-'.$period.'-'.Carbon::now()->format('Ymd_His').'.csv';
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

    private function ensureDefaultRolesAndPermissions(?int $companyId): void
    {
        $permissionDefaults = [
            ['name' => 'Create Employees', 'slug' => 'create_employees'],
            ['name' => 'View Employees', 'slug' => 'view_employees'],
            ['name' => 'Generate URLs', 'slug' => 'generate_urls'],
            ['name' => 'View URLs', 'slug' => 'view_urls'],
        ];

        foreach ($permissionDefaults as $permission) {
            Permission::firstOrCreate(['slug' => $permission['slug']], $permission);
        }

        if (! $companyId) {
            return;
        }

        $defaultRoles = [
            ['name' => 'Super Admin', 'slug' => 'super_admin'],
            ['name' => 'Admin', 'slug' => 'admin'],
            ['name' => 'Member', 'slug' => 'member'],
        ];

        foreach ($defaultRoles as $defaultRole) {
            Role::firstOrCreate(
                ['company_id' => $companyId, 'slug' => $defaultRole['slug']],
                ['name' => $defaultRole['name'], 'is_system' => true]
            );
        }
    }

    private function buildFilteredUrlsQuery(int $companyId, string $period)
    {
        $query = ShortUrl::query()
            ->with(['company', 'creator'])
            ->where('company_id', $companyId)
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
