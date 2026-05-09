@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/panel-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush

@section('content')
    @php
        $panelCrumb = match ($tab) {
            'employees' => 'Employees',
            'urls' => 'Generated URLs',
            'roles' => 'Roles & Permissions',
            default => 'Dashboard',
        };
    @endphp

    <div class="panel-app">
        <aside class="panel-sidebar" aria-label="Main navigation">
            <div class="panel-sidebar__header">
                <div class="panel-sidebar__brand">
                    <span class="panel-sidebar__badge">&gt;URL&lt;</span>
                    <span class="panel-sidebar__title">Sembark URL Shortner</span>
                </div>
                <div class="panel-sidebar__subtitle">Admin panel</div>
            </div>
            <div class="panel-sidebar__user">
                <div class="panel-sidebar__avatar" aria-hidden="true">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="panel-sidebar__user-meta">
                    <div class="panel-sidebar__user-name">{{ auth()->user()->name ?? 'N/A' }}</div>
                    <div class="panel-sidebar__user-email">{{ auth()->user()->email }}</div>
                </div>
            </div>
            <nav class="panel-nav">
                <a href="{{ route('admin.panel', ['tab' => 'dashboard']) }}" class="{{ $tab === 'dashboard' ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.panel', ['tab' => 'employees']) }}" class="{{ $tab === 'employees' ? 'active' : '' }}">Employees</a>
                <a href="{{ route('admin.panel', ['tab' => 'urls']) }}" class="{{ $tab === 'urls' ? 'active' : '' }}">Generated URLs</a>
            </nav>
            <div class="panel-sidebar__footer">URL Shortener Assignment</div>
        </aside>

        <div class="panel-main">
            <header class="panel-topbar">
                <div class="panel-breadcrumb">
                    <span class="panel-breadcrumb__root">Admin</span>
                    <span class="panel-breadcrumb__sep" aria-hidden="true">›</span>
                    <strong class="panel-breadcrumb__current">{{ $panelCrumb }}</strong>
                </div>
                <div class="panel-topbar-actions">
                    <span class="panel-topbar-user">{{ auth()->user()->name ?? 'N/A' }}</span>
                    <form class="panel-logout-form" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="panel-logout-btn">Logout</button>
                    </form>
                </div>
            </header>

            <div class="panel-content">
                    @if ($tab === 'dashboard')
                        <p class="panel-page-heading">Welcome, {{ auth()->user()->name ?? 'User' }}</p>
                        <div class="ap-card">
                            <h3>Dashboard</h3>
                            <p><strong>Name:</strong> {{ auth()->user()->name ?? 'N/A' }}</p>
                            <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
                        </div>
                    @endif

                    @if ($tab === 'employees')
                        <div class="ap-card">
                            <div class="ap-section-head">
                                <h3>Team Members</h3>
                                <button class="ap-btn ap-btn-invite" type="button" id="openInviteModal">Invite</button>
                            </div>
                        </div>

                        <div class="ap-card">
                            <table class="ap-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Total Generated URLs</th>
                                        <th>Total URL Hits</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($employees as $employee)
                                        <tr>
                                            <td>{{ $employee->name ?? '—' }}</td>
                                            <td>{{ $employee->email }}</td>
                                            <td>{{ $employee->role }}</td>
                                            <td>{{ $employee->short_urls_count ?? 0}}</td>
                                            <td>{{ $employee->total_url_hits ?? 0 }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5">No employees found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @include('partials.datatable-pager', ['paginator' => $employees, 'pageParam' => 'employees_page'])
                        </div>

                        <div
                            id="inviteEmployeeModal"
                            class="ap-modal-overlay {{ $errors->has('invitee_name') || $errors->has('email') || $errors->has('role') ? 'open' : '' }}"
                        >
                            <div class="ap-modal">
                                <div class="ap-modal-head">
                                    <strong>Invite team member</strong>
                                    <button type="button" class="ap-btn" id="closeInviteModal">X</button>
                                </div>
                                <div class="ap-modal-body">
                                    <form action="{{ route('admin.employees.invite') }}" method="POST">
                                        @csrf
                                        <div>
                                            <label>Name</label><br>
                                            <input
                                                type="text"
                                                name="invitee_name"
                                                value="{{ old('invitee_name') }}"
                                                placeholder="Full name"
                                                required
                                            >
                                        </div>
                                        <div class="ap-mt-12">
                                            <label>Email</label><br>
                                            <input
                                                type="email"
                                                name="email"
                                                value="{{ old('email') }}"
                                                placeholder="email@example.com"
                                                required
                                            >
                                        </div>
                                        <div class="ap-mt-12">
                                            <label>Role</label><br>
                                            <select name="role" required>
                                                <option value="" disabled @selected(old('role', '') === '')>Select role</option>
                                                <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                                                <option value="member" @selected(old('role') === 'member')>Member</option>
                                            </select>
                                        </div>
                                        <div class="ap-mt-12">
                                            <button type="submit" class="ap-btn">Send invitation</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- @if ($tab === 'roles')
                        <div class="ap-card">
                            <button type="button" class="ap-role-btn" id="openRoleModal">Manage Role</button>
                        </div>

                        <div class="ap-card ap-role-wrap">
                            <div class="ap-role-list">
                                @forelse ($roles as $role)
                                    <div class="ap-role-card {{ $selectedRole && $selectedRole->id === $role->id ? 'active' : '' }}">
                                        <div>
                                            <div class="ap-role-name-title">{{ $role->name }}</div>
                                            <div class="ap-role-meta">{{ $employees->where('role', $role->slug)->count() }} Member</div>
                                        </div>
                                        <button type="button" class="ap-role-perm role-toggle" data-role-id="{{ $role->id }}">Permissions</button>
                                    </div>
                                    <div
                                        id="permission-panel-{{ $role->id }}"
                                        class="ap-permission-panel {{ $selectedRole && $selectedRole->id === $role->id ? 'open' : '' }}"
                                    >
                                        <form action="{{ route('admin.roles.permissions.update', $role) }}" method="POST">
                                            @csrf
                                            <div class="ap-row">
                                                @foreach ($permissions as $permission)
                                                    <label>
                                                        <input
                                                            type="checkbox"
                                                            name="permission_ids[]"
                                                            value="{{ $permission->id }}"
                                                            @checked($role->permissions->contains('id', $permission->id))
                                                        >
                                                        {{ $permission->name }}
                                                    </label>
                                                @endforeach
                                            </div>
                                            <div class="ap-mt-12">
                                                <button type="submit" class="ap-btn">Save Permissions</button>
                                            </div>
                                        </form>
                                    </div>
                                @empty
                                    <div>No roles created yet.</div>
                                @endforelse
                            </div>
                        </div>

                        <div id="roleModal" class="ap-modal-overlay {{ $errors->has('name') ? 'open' : '' }}">
                            <div class="ap-modal">
                                <div class="ap-modal-head">
                                    <strong>Create New Role</strong>
                                    <button type="button" class="ap-btn" id="closeRoleModal">X</button>
                                </div>
                                <div class="ap-modal-body">
                                    <form action="{{ route('admin.roles.create') }}" method="POST">
                                        @csrf
                                        <div>
                                            <label>Role Name</label><br>
                                            <input type="text" name="name" value="{{ old('name') }}" required>
                                        </div>
                                        <div class="ap-mt-12">
                                            <button type="submit" class="ap-btn">Create Role</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif -->

                    @if ($tab === 'urls')
                        <div class="ap-card">
                            <div class="ap-section-head">
                                <h3>Generated URLs</h3>
                                <div class="ap-inline-actions">
                                    <button type="button" class="ap-btn" id="openGenerateUrlModal">Generate</button>
                                    <form method="GET" action="{{ route('admin.panel') }}" class="ap-inline-form" id="adminUrlFilterForm">
                                        <input type="hidden" name="tab" value="urls">
                                        <select name="period" id="adminUrlPeriodFilter">
                                            <option value="this_month" @selected($period === 'this_month')>This Month</option>
                                            <option value="last_month" @selected($period === 'last_month')>Last Month</option>
                                            <option value="last_week" @selected($period === 'last_week')>Last Week</option>
                                            <option value="today" @selected($period === 'today')>Today</option>
                                        </select>
                                    </form>
                                    <a
                                        class="ap-btn"
                                        id="adminUrlDownloadBtn"
                                        data-base-url="{{ route('admin.urls.download') }}"
                                        href="{{ route('admin.urls.download', ['period' => $period]) }}"
                                    >
                                        Download
                                    </a>
                                </div>
                            </div>

                            <table class="ap-table">
                                <thead>
                                    <tr>
                                        <th>Short URL</th>
                                        <th>Long URL</th>
                                        <th>Hits</th>
                                        <th>Created On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($shortUrls as $url)
                                        <tr>
                                            <td>{{ url('/s/'.$url->code) }}</td>
                                            <td>{{ $url->original_url }}</td>
                                            <td>{{ $url->hits ?? 0 }}</td>
                                            <td>{{ $url->created_at?->format('d M y') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4">No URLs found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @include('partials.datatable-pager', ['paginator' => $shortUrls, 'pageParam' => 'urls_page'])
                        </div>

                        <div
                            id="generateUrlModal"
                            class="ap-modal-overlay {{ $errors->has('original_url') ? 'open' : '' }}"
                        >
                            <div class="ap-modal">
                                <div class="ap-modal-head">
                                    <strong>Generate URL</strong>
                                    <button type="button" class="ap-btn" id="closeGenerateUrlModal">X</button>
                                </div>
                                <div class="ap-modal-body">
                                    <form action="{{ route('admin.urls.generate') }}" method="POST">
                                        @csrf
                                        <div>
                                            <label>Long URL</label><br>
                                            <input
                                                type="url"
                                                name="original_url"
                                                value="{{ old('original_url') }}"
                                                placeholder="https://example.com/page"
                                                required
                                            >
                                        </div>
                                        <div class="ap-mt-12">
                                            <button type="submit" class="ap-btn">Generate URL</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
            </div>
        </div>
    </div>

    @if ($tab === 'employees')
        <script>
            const inviteModal = document.getElementById('inviteEmployeeModal');
            const openInviteModal = document.getElementById('openInviteModal');
            const closeInviteModal = document.getElementById('closeInviteModal');

            if (openInviteModal && inviteModal) {
                openInviteModal.addEventListener('click', () => inviteModal.classList.add('open'));
            }

            if (closeInviteModal && inviteModal) {
                closeInviteModal.addEventListener('click', () => inviteModal.classList.remove('open'));
            }

            if (inviteModal) {
                inviteModal.addEventListener('click', (event) => {
                    if (event.target === inviteModal) {
                        inviteModal.classList.remove('open');
                    }
                });
            }
        </script>
    @endif

    <!-- @if ($tab === 'roles')
        <script>
            const roleModal = document.getElementById('roleModal');
            const openRoleModal = document.getElementById('openRoleModal');
            const closeRoleModal = document.getElementById('closeRoleModal');
            const roleToggleButtons = document.querySelectorAll('.role-toggle');

            if (openRoleModal && roleModal) {
                openRoleModal.addEventListener('click', () => roleModal.classList.add('open'));
            }

            if (closeRoleModal && roleModal) {
                closeRoleModal.addEventListener('click', () => roleModal.classList.remove('open'));
            }

            if (roleModal) {
                roleModal.addEventListener('click', (event) => {
                    if (event.target === roleModal) {
                        roleModal.classList.remove('open');
                    }
                });
            }

            roleToggleButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.roleId;
                    document.querySelectorAll('.ap-permission-panel').forEach((panel) => {
                        panel.classList.remove('open');
                    });

                    const targetPanel = document.getElementById(`permission-panel-${targetId}`);
                    if (targetPanel) {
                        targetPanel.classList.add('open');
                    }
                });
            });
        </script>
    @endif -->

    @if ($tab === 'urls')
        <script>
            const generateUrlModal = document.getElementById('generateUrlModal');
            const openGenerateUrlModal = document.getElementById('openGenerateUrlModal');
            const closeGenerateUrlModal = document.getElementById('closeGenerateUrlModal');
            const adminUrlFilterForm = document.getElementById('adminUrlFilterForm');
            const adminUrlPeriodFilter = document.getElementById('adminUrlPeriodFilter');
            const adminUrlDownloadBtn = document.getElementById('adminUrlDownloadBtn');

            const syncAdminDownloadLink = () => {
                if (!adminUrlDownloadBtn || !adminUrlPeriodFilter) {
                    return;
                }

                const baseUrl = adminUrlDownloadBtn.dataset.baseUrl;
                const params = new URLSearchParams({
                    period: adminUrlPeriodFilter.value || 'this_month',
                });
                adminUrlDownloadBtn.href = `${baseUrl}?${params.toString()}`;
            };

            if (openGenerateUrlModal && generateUrlModal) {
                openGenerateUrlModal.addEventListener('click', () => generateUrlModal.classList.add('open'));
            }

            if (closeGenerateUrlModal && generateUrlModal) {
                closeGenerateUrlModal.addEventListener('click', () => generateUrlModal.classList.remove('open'));
            }

            if (generateUrlModal) {
                generateUrlModal.addEventListener('click', (event) => {
                    if (event.target === generateUrlModal) {
                        generateUrlModal.classList.remove('open');
                    }
                });
            }

            if (adminUrlPeriodFilter) {
                syncAdminDownloadLink();
                adminUrlPeriodFilter.addEventListener('change', () => {
                    syncAdminDownloadLink();
                    if (adminUrlFilterForm) {
                        adminUrlFilterForm.submit();
                    }
                });
            }
        </script>
    @endif
@endsection
