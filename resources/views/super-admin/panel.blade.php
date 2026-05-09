@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/panel-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('css/super-admin-panel.css') }}">
@endpush

@section('content')
    @php
        $panelCrumb = match ($tab) {
            'clients' => 'Clients',
            'urls' => 'URL Listing',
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
                <div class="panel-sidebar__subtitle">Super admin</div>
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
                <a href="{{ route('super-admin.panel') }}" class="{{ $tab === 'dashboard' ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('super-admin.panel', ['tab' => 'clients']) }}" class="{{ $tab === 'clients' ? 'active' : '' }}">Clients</a>
                <a href="{{ route('super-admin.panel', ['tab' => 'urls']) }}" class="{{ $tab === 'urls' ? 'active' : '' }}">URL Listing</a>
            </nav>
            <div class="panel-sidebar__footer">URL Shortener Assignment</div>
        </aside>

        <div class="panel-main">
            <header class="panel-topbar">
                <div class="panel-breadcrumb">
                    <span class="panel-breadcrumb__root">Super Admin</span>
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
                        <div class="sap-card">
                            <h3>Dashboard</h3>
                            <p><strong>Name:</strong> {{ auth()->user()->name ?? 'N/A' }}</p>
                            <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
                        </div>
                    @endif

                    @if ($tab === 'clients')
                        <div class="sap-card">
                            <div class="sap-section-head">
                                <h3>Clients</h3>
                                <button class="sap-btn sap-btn-invite" type="button" id="openInviteModal">Invite</button>
                            </div>
                        </div>

                        <div class="sap-card">
                            <table class="sap-table">
                                <thead>
                                    <tr>
                                        <th>Client Name</th>
                                        <th>Users</th>
                                        <th>Total Generated URLs</th>
                                        <th>Total URL Hits</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($clients as $client)
                                        <tr>
                                            <td>
                                                <div>{{ $client->name }}</div>
                                                <div class="sap-muted">{{ $client->users->first()?->email ?? '—' }}</div>
                                            </td>
                                            <td>{{ $client->users_count }}</td>
                                            <td>{{ $client->short_urls_count }}</td>
                                            <td>{{ $client->total_url_hits ?? 0 }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">No clients found with admin role.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @include('partials.datatable-pager', ['paginator' => $clients, 'pageParam' => 'clients_page'])
                        </div>
                    @endif

                    @if ($tab === 'urls')
                        <div class="sap-card">
                            <div class="sap-section-head">
                                <h3>Generated Short URLs</h3>
                                <form method="GET" action="{{ route('super-admin.panel') }}" class="sap-inline-controls" style="margin:0;">
                                    <input type="hidden" name="tab" value="urls">
                                    <select name="period" onchange="this.form.submit()">
                                        <option value="this_month" @selected($period === 'this_month')>This Month</option>
                                        <option value="last_month" @selected($period === 'last_month')>Last Month</option>
                                        <option value="last_week" @selected($period === 'last_week')>Last Week</option>
                                        <option value="today" @selected($period === 'today')>Today</option>
                                    </select>
                                    <a class="sap-btn" href="{{ route('super-admin.urls.download', ['period' => $period]) }}">Download</a>
                                </form>
                            </div>
                        </div>
                        <div class="sap-card">
                            <table class="sap-table">
                                <thead>
                                    <tr>
                                        <th>Short URL</th>
                                        <th>Long URL</th>
                                        <th>Hits</th>
                                        <th>Client</th>
                                        <th>Created On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($shortUrls as $url)
                                        <tr>
                                            <td>{{ url('/s/'.$url->code) }}</td>
                                            <td>{{ $url->original_url }}</td>
                                            <td>{{ $url->hits ?? 0 }}</td>
                                            <td>{{ $url->company?->name }}</td>
                                            <td>{{ $url->created_at?->format('d M y') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5">No URLs found for this filter.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @include('partials.datatable-pager', ['paginator' => $shortUrls, 'pageParam' => 'urls_page'])
                        </div>
                    @endif
            </div>
        </div>
    </div>

    @if ($tab === 'clients')
        <div id="inviteClientModal" class="sap-modal-overlay {{ $errors->has('client_name') || $errors->has('email') ? 'open' : '' }}">
            <div class="sap-modal">
                <div class="sap-modal-head">
                    <strong>Invite New Client</strong>
                    <button type="button" class="sap-close" id="closeInviteModal">X</button>
                </div>
                <div class="sap-body">
                    <form action="{{ route('super-admin.clients.invite') }}" method="POST">
                        @csrf
                        <div class="sap-row">
                            <div>
                                <label>Client Name</label><br>
                                <input type="text" name="client_name" placeholder="Client Name...." value="{{ old('client_name') }}" required>
                            </div>
                            <div>
                                <label>Email</label><br>
                                <input type="email" name="email" placeholder="ex. sample@example.com" value="{{ old('email') }}" required>
                            </div>
                        </div>
                        <button class="sap-btn" type="submit">Send Invitation</button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            const inviteModal = document.getElementById('inviteClientModal');
            const openInviteBtn = document.getElementById('openInviteModal');
            const closeInviteBtn = document.getElementById('closeInviteModal');

            if (openInviteBtn && inviteModal) {
                openInviteBtn.addEventListener('click', () => inviteModal.classList.add('open'));
            }

            if (closeInviteBtn && inviteModal) {
                closeInviteBtn.addEventListener('click', () => inviteModal.classList.remove('open'));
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
@endsection
