@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>Short URLs</h1>
        <form action="{{ route('short-urls.store') }}" method="POST">
            @csrf
            <label>Original URL</label><br>
            <input type="url" name="original_url" value="{{ old('original_url') }}" required>
            <button type="submit">Create Short URL</button>
        </form>
    </div>

    <div class="card">
        <h2>Short URL List</h2>
        <table>
            <thead>
                <tr>
                    <th>Short Code</th>
                    <th>Original URL</th>
                    <th>Company</th>
                    <th>Creator</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shortUrls as $shortUrl)
                    <tr>
                        <td>{{ $shortUrl->code }}</td>
                        <td>{{ $shortUrl->original_url }}</td>
                        <td>{{ $shortUrl->company?->name }}</td>
                        <td>{{ $shortUrl->creator?->email }}</td>
                        <td><a href="{{ route('short-urls.resolve', $shortUrl->code) }}">Resolve</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No short URLs available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
