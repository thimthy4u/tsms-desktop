<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    public function test_set_locale_middleware_defaults_to_configured_locale(): void
    {
        config(['app.locale' => 'km']);

        $request = Request::create('/login', 'GET');
        $request->setLaravelSession(new Store('test', new ArraySessionHandler(10)));

        $middleware = new SetLocale;
        $middleware->handle($request, fn () => response('ok'));

        $this->assertSame('km', app()->getLocale());
    }

    public function test_set_locale_middleware_falls_back_to_khmer_for_invalid_session_locale(): void
    {
        $request = Request::create('/login', 'GET');
        $session = new Store('test', new ArraySessionHandler(10));
        $session->put('locale', 'fr');
        $request->setLaravelSession($session);

        $middleware = new SetLocale;
        $middleware->handle($request, fn () => response('ok'));

        $this->assertSame('km', app()->getLocale());
    }

    public function test_user_can_switch_locale_to_english_and_khmer(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'en');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('locale', 'en')
            );

        $this->from('/login')
            ->post('/locale', ['locale' => 'km'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'km');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('locale', 'km')
            );
    }

    public function test_locale_update_rejects_unsupported_values(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'fr'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['locale']);
    }
}
