<?php

namespace Pixavel\Tests;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Pixavel\App;
use Pixavel\Laravel\Facade as Pixavel;
use Pixavel\Laravel\PixavelServiceProvider;

class LaravelTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [PixavelServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('pixavel.pages', [Samples\OffersPage::class]);
    }

    #[Test]
    public function it_serves_pages_from_config_and_from_providers(): void
    {
        Pixavel::register(Samples\OfferPage::class, Samples\OfferFormPage::class);

        $hash = $this->getJson('api/pixavel/manifest')->assertOk()->assertJsonCount(2, 'pages')->json('pages.offers');
        $this->getJson('api/pixavel/pages/offers')->assertOk()->assertJsonPath('name', 'offers')->assertHeader('ETag', "\"{$hash}\"");
        $this->get('api/pixavel/pages/offers', ['If-None-Match' => "\"{$hash}\""])->assertStatus(304);
        $this->getJson('api/pixavel/pages/offer-form')->assertNotFound();
    }

    #[Test]
    public function a_named_guard_says_who_asks_and_lets_guests_in(): void
    {
        config(['auth.guards.phone' => ['driver' => 'phone'], 'pixavel.guard' => 'phone']);
        Auth::viaRequest('phone', fn ($request) => $request->bearerToken() === 'good' ? new GenericUser(['id' => 1]) : null);
        Pixavel::app(App::make('Shop', 'offers')->login('login'));
        Pixavel::register(Samples\LoginPage::class);
        Pixavel::shared(['customer' => null]);

        $this->getJson('api/pixavel/manifest')->assertOk()->assertJsonPath('app.home', 'login')->assertJsonCount(1, 'pages');
        $this->getJson('api/pixavel/pages/offers')->assertNotFound();
        Auth::forgetGuards();
        $this->withToken('good')->getJson('api/pixavel/manifest')->assertOk()->assertJsonPath('app.home', 'offers');
        $this->getJson('api/pixavel/pages/offers')->assertOk();

        // A token that ran out is not a guest: the app has to hear about it.
        Auth::forgetGuards();
        $this->withToken('old')->getJson('api/pixavel/manifest')->assertUnauthorized();
        $this->withToken('old')->getJson('api/pixavel/pages/offers')->assertUnauthorized();
    }

    #[Test]
    public function its_routes_survive_route_caching(): void
    {
        $this->artisan('route:list')->assertSuccessful();
        foreach (app('router')->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/pixavel')) {
                $this->assertIsString($route->getAction('uses'));
            }
        }
    }

    #[Test]
    public function check_fails_a_deploy_with_a_broken_page(): void
    {
        $this->artisan('pixavel:check')->assertSuccessful();

        Pixavel::register(Samples\OrderPage::class);
        $this->artisan('pixavel:check')->expectsOutputToContain('shared() has no')->assertFailed();

        Pixavel::shared(['cart' => [], 'customer' => null]);
        $this->artisan('pixavel:check')->assertSuccessful();
    }

    #[Test]
    public function a_generated_page_works(): void
    {
        $file = app_path('Pixavel/BigSalePage.php');
        @unlink($file);
        try {
            $this->artisan('make:pixavel-page', ['name' => 'BigSale'])->assertSuccessful();
            require $file;
            Pixavel::register('App\Pixavel\BigSalePage');

            $this->getJson('api/pixavel/pages/big-sale')->assertOk()->assertJsonPath('title', 'Big Sale');
        } finally {
            @unlink($file);
        }
    }
}
