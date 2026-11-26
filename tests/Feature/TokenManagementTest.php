<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_developers_can_create_an_expiring_token_for_their_own_assigned_brands(): void
    {
        $this->freezeTime();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach(Brand::factory()->create());

        $response = $this->actingAs($developer)->post('/tokens', [
            'name' => 'Campaign delivery',
            'abilities' => ['assets:read', 'assets:download'],
            'expires_in' => 30,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('tokens.index'))->assertSessionHas('token');
        $token = $developer->tokens()->firstOrFail();
        $this->assertSame(['assets:read', 'assets:download'], $token->abilities);
        $this->assertSame(now()->addDays(30)->timestamp, $token->expires_at->timestamp);
        $this->assertNotSame(session('token'), $token->token);
    }

    public function test_developers_cannot_create_tokens_for_another_account(): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $other = User::factory()->apiDeveloper()->create();
        $other->brands()->attach(Brand::factory()->create());

        $this->actingAs($developer)->post('/tokens', [
            'integration_user_id' => $other->id,
            'name' => 'Unauthorized token',
            'abilities' => ['assets:read'],
            'expires_in' => 30,
        ])->assertForbidden();

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_developers_cannot_revoke_another_accounts_token(): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $other = User::factory()->apiDeveloper()->create();
        $token = $other->createToken('Keep token', ['assets:read'])->accessToken;

        $this->actingAs($developer)->delete('/tokens/'.$token->id)->assertForbidden();

        $this->assertModelExists($token);
    }

    public function test_developers_can_revoke_their_own_token(): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $token = $developer->createToken('Remove token', ['assets:read'])->accessToken;

        $this->actingAs($developer)->delete('/tokens/'.$token->id)->assertRedirect(route('tokens.index'));

        $this->assertModelMissing($token);
    }

    public function test_tokens_cannot_be_issued_before_brand_access_is_assigned(): void
    {
        $developer = User::factory()->apiDeveloper()->create();

        $this->actingAs($developer)->post('/tokens', [
            'name' => 'Unassigned integration',
            'abilities' => ['assets:read'],
            'expires_in' => 30,
        ])->assertSessionHasErrors('integration_user_id');

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_tokens_cannot_request_wildcard_abilities(): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach(Brand::factory()->create());

        $this->actingAs($developer)->post('/tokens', [
            'name' => 'Overprivileged integration',
            'abilities' => ['*'],
            'expires_in' => 30,
        ])->assertSessionHasErrors('abilities.0');

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_token_page_prevents_caching_the_plaintext_token(): void
    {
        $developer = User::factory()->apiDeveloper()->create();

        $response = $this->actingAs($developer)->withSession(['token' => 'once-only-test-token'])
            ->get('/tokens')->assertOk()->assertSee('once-only-test-token');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }
}
