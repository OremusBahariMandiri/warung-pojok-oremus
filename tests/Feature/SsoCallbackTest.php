<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SsoCallbackTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sso' => [
            'portal_url' => 'https://sso.test',
            'app_code' => 'warungpojok',
            'secret' => 'test-secret',
        ]]);

        $this->user = User::create([
            'nrk' => 'KAS001',
            'employee_name' => 'Staff Kasir',
            'password' => 'kasir123',
            'is_admin' => true,
        ]);
    }

    /** Builds the URL the same way the portal's AppLaunchController does. */
    private function callbackUrl(array $overrides = [], string $secret = 'test-secret'): string
    {
        $data = base64_encode(json_encode(array_merge([
            'nrk' => 'KAS001',
            'name' => 'Staff Kasir',
            'email' => null,
            'jabatan' => null,
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(2)->timestamp,
            'jti' => (string) Str::uuid(),
        ], $overrides)));

        return '/sso/callback?data=' . urlencode($data) . '&sig=' . hash_hmac('sha256', $data, $secret);
    }

    public function test_valid_payload_logs_user_in_and_records_activity(): void
    {
        $this->get($this->callbackUrl())->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->user);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'LOGIN',
            'module' => 'AUTH',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_user_returns_to_originally_requested_page(): void
    {
        $this->get(route('products.index'));

        $this->get($this->callbackUrl())->assertRedirect(route('products.index'));
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->get($this->callbackUrl([], 'wrong-secret'))->assertStatus(403);
        $this->assertGuest();
    }

    public function test_empty_secret_is_rejected(): void
    {
        config(['services.sso.secret' => null]);

        $this->get($this->callbackUrl([], ''))->assertStatus(500);
        $this->assertGuest();
    }

    public function test_missing_or_malformed_parameters_are_rejected(): void
    {
        $this->get('/sso/callback')->assertStatus(400);
        $this->get('/sso/callback?data[]=a&sig[]=b')->assertStatus(400);
        $this->get($this->callbackUrl(['jti' => null]))->assertStatus(400);
        $this->assertGuest();
    }

    public function test_expired_link_is_rejected(): void
    {
        $this->get($this->callbackUrl(['exp' => now()->subSecond()->timestamp]))->assertStatus(419);
        $this->assertGuest();
    }

    public function test_link_can_only_be_used_once(): void
    {
        $url = $this->callbackUrl();

        $this->get($url)->assertRedirect();
        auth()->logout();

        $this->get($url)->assertStatus(409);
        $this->assertGuest();
    }

    public function test_unregistered_nrk_is_rejected_with_visible_message(): void
    {
        $this->get($this->callbackUrl(['nrk' => 'XXX999']))
            ->assertStatus(403)
            ->assertSee('NRK Anda belum terdaftar');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'FAILED_LOGIN', 'user_id' => null]);
    }
}
