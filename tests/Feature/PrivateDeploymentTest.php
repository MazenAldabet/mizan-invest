<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrivateDeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_registration_rejects_get_and_post_and_hides_signup(): void
    {
        config(['security.allow_registration' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertDatabaseCount('users', 0);
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('canRegister', false));
    }

    public function test_only_configured_proxy_can_forward_https_scheme(): void
    {
        config(['trustedproxy.proxies' => ['172.16.0.1']]);
        Route::get('/test-proxy', fn (Request $request) => response()->json(['secure' => $request->isSecure()]));

        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.1'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://localhost/test-proxy')
            ->assertJson(['secure' => true])
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.2'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://localhost/test-proxy')
            ->assertJson(['secure' => false])
            ->assertHeaderMissing('Strict-Transport-Security')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_https_signed_verification_link_is_valid_through_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => ['172.16.0.1']]);
        $user = User::factory()->unverified()->create();

        URL::forceRootUrl('https://mizan-test.example');
        URL::forceScheme('https');
        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        URL::forceRootUrl(null);
        URL::forceScheme(null);

        $proxyRequest = str_replace('https://', 'http://', $link);
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '172.16.0.2'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get($proxyRequest)
            ->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.1'])
            ->get($proxyRequest)
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
