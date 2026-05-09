<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_cannot_invite_admin(): void
    {
        $superAdmin = User::factory()->create([
            'company_id' => null,
            'role' => Role::SuperAdmin->value,
        ]);
        $company = Company::factory()->create();

        $this->actingAs($superAdmin)
            ->post(route('invitations.store'), [
                'email' => 'admin@newco.test',
                'role' => Role::Admin->value,
                'company_id' => $company->id,
            ])
            ->assertForbidden();
    }

    public function test_admin_cannot_invite_admin_or_member_in_own_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->create([
            'company_id' => $company->id,
            'role' => Role::Admin->value,
        ]);

        $this->actingAs($admin)
            ->post(route('invitations.store'), [
                'email' => 'admin2@company.test',
                'role' => Role::Admin->value,
                'company_id' => $company->id,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('invitations.store'), [
                'email' => 'member@company.test',
                'role' => Role::Member->value,
                'company_id' => $company->id,
            ])
            ->assertForbidden();
    }

    public function test_admin_panel_invite_creates_employee_in_same_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->create([
            'company_id' => $company->id,
            'role' => Role::Admin->value,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.employees.invite'), [
                'invitee_name' => 'New Team Member',
                'email' => 'new.member@company.test',
                'role' => Role::Member->value,
            ])
            ->assertRedirect(route('admin.panel', ['tab' => 'employees']));

        $this->assertDatabaseHas('users', [
            'company_id' => $company->id,
            'name' => 'New Team Member',
            'email' => 'new.member@company.test',
            'role' => Role::Member->value,
        ]);
    }
}
