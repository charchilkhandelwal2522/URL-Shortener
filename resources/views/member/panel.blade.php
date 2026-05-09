@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/panel-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush

@section('content')
    @php
        $panelCrumb = match ($tab) {
            'urls' => 'Generated URLs',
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
                <div class="panel-sidebar__subtitle">Member panel</div>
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
                <a href="{{ route('member.panel', ['tab' => 'dashboard']) }}" class="{{ $tab === 'dashboard' ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('member.panel', ['tab' => 'urls']) }}" class="{{ $tab === 'urls' ? 'active' : '' }}">Generated URLs</a>
            </nav>
            <div class="panel-sidebar__footer">URL Shortener Assignment</div>
        </aside>

        <div class="panel-main">
            <header class="panel-topbar">
                <div class="panel-breadcrumb">
                    <span class="panel-breadcrumb__root">Member</span>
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

                    @if ($tab === 'urls')
                        <div class="ap-card">
                            <div class="ap-section-head">
                                <h3>Generated URLs</h3>
                                <div class="ap-inline-actions">
                                    <button type="button" class="ap-btn" id="openGenerateUrlModal">Generate</button>
                                    <form method="GET" action="{{ route('member.panel') }}" class="ap-inline-form">
                                        <input type="hidden" name="tab" value="urls">
                                        <select name="period" onchange="this.form.submit()">
                                            <option value="this_month" @selected($period === 'this_month')>This Month</option>
                                            <option value="last_month" @selected($period === 'last_month')>Last Month</option>
                                            <option value="last_week" @selected($period === 'last_week')>Last Week</option>
                                            <option value="today" @selected($period === 'today')>Today</option>
                                        </select>
                                    </form>
                                    <a class="ap-btn" href="{{ route('member.urls.download', ['period' => $period]) }}">Download</a>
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

                        <div id="generateUrlModal" class="ap-modal-overlay {{ $errors->has('original_url') ? 'open' : '' }}">
                            <div class="ap-modal">
                                <div class="ap-modal-head">
                                    <strong>Generate URL</strong>
                                    <button type="button" class="ap-btn" id="closeGenerateUrlModal">X</button>
                                </div>
                                <div class="ap-modal-body">
                                    <form action="{{ route('member.urls.generate') }}" method="POST">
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

    @if ($tab === 'urls')
        <script>
            const generateUrlModal = document.getElementById('generateUrlModal');
            const openGenerateUrlModal = document.getElementById('openGenerateUrlModal');
            const closeGenerateUrlModal = document.getElementById('closeGenerateUrlModal');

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
        </script>
    @endif
@endsection

