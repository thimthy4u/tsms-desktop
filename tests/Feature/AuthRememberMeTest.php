<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Throwable;

class AuthRememberMeTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    protected function refreshDatabase(): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped(
                'Database connection unavailable for remember-me integration tests: '.$e->getMessage()
            );
        }

        $this->baseRefreshDatabase();
    }

    public function test_login_with_remember_sets_recaller_cookie_and_token(): void
    {
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $recallerName = Auth::guard('web')->getRecallerName();

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
            'remember' => true,
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertCookie($recallerName);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->getRememberToken());
    }

    public function test_login_without_remember_does_not_set_recaller_cookie(): void
    {
        User::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $recallerName = Auth::guard('web')->getRecallerName();

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
            'remember' => false,
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertCookieMissing($recallerName);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::create([
            'name' => 'Disabled Teacher',
            'email' => 'disabled@example.com',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'is_active' => false,
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'disabled@example.com',
                'password' => 'password123',
                'remember' => true,
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_logout_clears_recaller_cookie_and_rotates_token(): void
    {
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $recallerName = Auth::guard('web')->getRecallerName();

        $loginResponse = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
            'remember' => true,
        ]);

        $recallerValue = $loginResponse->getCookie($recallerName)->getValue();

        $tokenBeforeLogout = $user->fresh()->getRememberToken();

        $this->withCookie($recallerName, $recallerValue)
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertCookieExpired($recallerName);

        $this->assertGuest();
        $this->assertNotSame($tokenBeforeLogout, $user->fresh()->getRememberToken());
    }
}
