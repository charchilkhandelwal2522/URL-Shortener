<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreInvitationRequest;
use App\Models\Invitation;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $invitations = Invitation::query()
            ->where('invited_by', $user->id)
            ->latest()
            ->get();

        return view('invitations.index', compact('invitations'));
    }

    public function store(StoreInvitationRequest $request)
    {
        $user = auth()->user();
        $data = $request->validated();
        $targetRole = $data['role'];
        $targetCompanyId = $data['company_id'] ?? $user->company_id;

        if ($user->hasRole(Role::SuperAdmin) && $targetRole === Role::Admin->value) {
            abort(403, 'SuperAdmin cannot invite Admin.');
        }

        if (
            $user->hasRole(Role::Admin)
            && $targetCompanyId === $user->company_id
            && in_array($targetRole, [Role::Admin->value, Role::Member->value], true)
        ) {
            abort(403, 'Admin cannot invite Admin or Member in own company.');
        }

        Invitation::create([
            'invited_by' => $user->id,
            'company_id' => $targetCompanyId,
            'email' => $data['email'],
            'role' => $targetRole,
            'token' => Str::uuid()->toString(),
        ]);

        return back()->with('status', 'Invitation created.');
    }
}
