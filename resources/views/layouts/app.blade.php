<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>URL Shortener Assignment</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    @stack('styles')
</head>
<body>
    @auth
        <!-- <div class="topbar">
            <div class="container">
                Logged in as: {{ auth()->user()->email }} ({{ auth()->user()->role }})
                <div>
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <a href="{{ route('short-urls.index') }}">Short URLs</a>
                    <a href="{{ route('invitations.index') }}">Invitations</a>
                    <form class="inline" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit">Logout</button>
                    </form>
                </div>
            </div>
        </div> -->
    @endauth

    <div class="container">
        <!-- <div class="app-alerts">
            @if (session('status'))
                <p class="status">{{ session('status') }}</p>
            @endif

            @if ($errors->any())
                <div class="errors">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div> -->

        @yield('content')
    </div>
</body>
</html>
