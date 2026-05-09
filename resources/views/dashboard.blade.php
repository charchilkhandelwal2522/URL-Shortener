@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>URL Shortener Dashboard</h1>
        <p>This assignment uses role-based permissions for invitations and short URLs.</p>
    </div>

    <div class="card">
        <h2>Your Access</h2>
        <ul>
            <li>Can see short URL list: {{ $canSeeShortUrlList ? 'Yes' : 'No' }}</li>
            <li>Can create short URL: {{ $canCreateShortUrl ? 'Yes' : 'No' }}</li>
            <li>Can open invitations page: Yes</li>
        </ul>
    </div>

    <div class="card">
        <h2>Quick Navigation</h2>
        <p><a href="{{ route('invitations.index') }}">Go to Invitations</a></p>
        @if ($canSeeShortUrlList)
            <p><a href="{{ route('short-urls.index') }}">Go to Short URLs</a></p>
        @else
            <p>Short URLs page is restricted for your role by assignment policy.</p>
        @endif
    </div>
@endsection
