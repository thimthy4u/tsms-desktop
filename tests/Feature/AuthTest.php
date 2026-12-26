<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    #[DataProvider('protectedRoutesProvider')]
    public function test_guest_is_redirected_to_login_for_protected_routes(string $uri): void
    {
        $this->get($uri)->assertRedirect('/login');
    }

    public static function protectedRoutesProvider(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'students' => ['/students'],
            'classes' => ['/classes'],
            'attendance' => ['/attendance'],
            'assessments' => ['/assessments'],
            'lesson plans' => ['/lesson-plans'],
            'reports' => ['/reports'],
            'settings' => ['/settings'],
            'profile' => ['/profile'],
        ];
    }

    public function test_login_requires_valid_email_and_password(): void
    {
        $this->from('/login')
            ->post('/login', [
                'email' => '',
                'password' => '',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->from('/login')
            ->post('/login', [
                'email' => 'not-an-email',
                'password' => 'secret',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email']);
    }
}
