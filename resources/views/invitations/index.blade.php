@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>Invitations</h1>
        <form action="{{ route('invitations.store') }}" method="POST">
            @csrf
            <label>Email</label><br>
            <input type="email" name="email" value="{{ old('email') }}" required>

            <label>Role</label><br>
            <select name="role" required>
                <option value="">Select role</option>
                @foreach (['super_admin', 'admin', 'member', 'sales', 'manager'] as $roleOption)
                    <option value="{{ $roleOption }}" @selected(old('role') === $roleOption)>{{ $roleOption }}</option>
                @endforeach
            </select>

            <label>Company ID (optional)</label><br>
            <input type="number" name="company_id" value="{{ old('company_id') }}">

            <button type="submit">Create Invitation</button>
        </form>
    </div>

    <div class="card">
        <h2>Created Invitations</h2>
        <table>
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Company ID</th>
                    <th>Token</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invitations as $invitation)
                    <tr>
                        <td>{{ $invitation->email }}</td>
                        <td>{{ $invitation->role }}</td>
                        <td>{{ $invitation->company_id ?? 'N/A' }}</td>
                        <td>{{ $invitation->token }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No invitations yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
