<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortUrlAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_member_cannot_create_short_urls(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->create(['company_id' => $company->id, 'role' => Role::Admin->value]);
        $member = User::factory()->create(['company_id' => $company->id, 'role' => Role::Member->value]);

        $this->actingAs($admin)
            ->post(route('short-urls.store'), ['original_url' => 'https://example.com/admin'])
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('short-urls.store'), ['original_url' => 'https://example.com/member'])
            ->assertForbidden();
    }

    public function test_super_admin_cannot_create_short_urls(): void
    {
        $superAdmin = User::factory()->create([
            'company_id' => null,
            'role' => Role::SuperAdmin->value,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('short-urls.store'), ['original_url' => 'https://example.com/super'])
            ->assertForbidden();
    }

    public function test_admin_can_only_see_short_urls_not_created_in_own_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $admin = User::factory()->create(['company_id' => $companyA->id, 'role' => Role::Admin->value]);
        $creatorA = User::factory()->create(['company_id' => $companyA->id, 'role' => Role::Sales->value]);
        $creatorB = User::factory()->create(['company_id' => $companyB->id, 'role' => Role::Sales->value]);

        $ownCompanyUrl = ShortUrl::factory()->create([
            'company_id' => $companyA->id,
            'created_by' => $creatorA->id,
            'code' => 'owncom01',
        ]);
        $otherCompanyUrl = ShortUrl::factory()->create([
            'company_id' => $companyB->id,
            'created_by' => $creatorB->id,
            'code' => 'otherc01',
        ]);

        $response = $this->actingAs($admin)->get(route('short-urls.index'));

        $response->assertOk();
        $response->assertDontSee($ownCompanyUrl->code);
        $response->assertSee($otherCompanyUrl->code);
    }

    public function test_member_can_only_see_short_urls_not_created_by_themselves(): void
    {
        $company = Company::factory()->create();
        $member = User::factory()->create(['company_id' => $company->id, 'role' => Role::Member->value]);
        $otherUser = User::factory()->create(['company_id' => $company->id, 'role' => Role::Manager->value]);

        $ownUrl = ShortUrl::factory()->create([
            'company_id' => $company->id,
            'created_by' => $member->id,
            'code' => 'self0001',
        ]);
        $otherUrl = ShortUrl::factory()->create([
            'company_id' => $company->id,
            'created_by' => $otherUser->id,
            'code' => 'othr0001',
        ]);

        $response = $this->actingAs($member)->get(route('short-urls.index'));

        $response->assertOk();
        $response->assertDontSee($ownUrl->code);
        $response->assertSee($otherUrl->code);
    }

    public function test_short_urls_are_not_publicly_resolvable_but_redirect_for_authenticated_user(): void
    {
        $company = Company::factory()->create();
        $creator = User::factory()->create(['company_id' => $company->id, 'role' => Role::Sales->value]);
        $shortUrl = ShortUrl::factory()->create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'code' => 'redir001',
            'original_url' => 'https://example.com/redirect-me',
        ]);

        $this->get(route('short-urls.resolve', $shortUrl->code))
            ->assertRedirect(route('login.form'));

        $this->actingAs($creator)
            ->get(route('short-urls.resolve', $shortUrl->code))
            ->assertRedirect('https://example.com/redirect-me');
    }
}
