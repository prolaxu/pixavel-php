<?php

namespace Pixavel\Tests;

use Illuminate\Auth\GenericUser;
use Illuminate\Broadcasting\Broadcasters\NullBroadcaster;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Pixavel\App;
use Pixavel\Laravel\Facade as Pixavel;
use Pixavel\Laravel\Live;
use Pixavel\Laravel\PixavelServiceProvider;
use RuntimeException;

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

    /** @param array<string, mixed> $own */
    private function liveWith(string $driver, array $options, array $own = []): ?array
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'broadcasting.default' => 'x', 'broadcasting.connections.x' => ['driver' => $driver, 'key' => 'k', 'secret' => 'no', 'app_id' => '1', 'options' => $options]]);
        config(['pixavel.live' => [...config('pixavel.live'), ...$own]]);

        return Live::fromConfig(config())?->forApp();
    }

    #[Test]
    public function the_app_learns_where_to_listen(): void
    {
        $this->assertSame(['key' => 'k', 'host' => 'ws.shop.test', 'port' => 8080, 'secure' => false], $this->liveWith('reverb', ['host' => 'ws.shop.test', 'port' => '8080', 'scheme' => 'http']));
        $this->assertSame(['key' => 'k', 'host' => 'ws-ap2.pusher.com', 'port' => 443, 'secure' => true], $this->liveWith('pusher', ['cluster' => 'ap2', 'host' => 'api-ap2.pusher.com', 'port' => 443, 'scheme' => 'https']));
        $this->assertNull($this->liveWith('log', []));
        $this->assertNull($this->liveWith('reverb', ['host' => 'a'], ['enabled' => false]));
        $live = $this->liveWith('reverb', ['host' => '10.0.0.4', 'port' => 8080, 'scheme' => 'http'], ['enabled' => true, 'host' => 'live.shop.test', 'port' => 443, 'scheme' => 'https', 'private' => true]);
        $this->assertSame(['key' => 'k', 'host' => 'live.shop.test', 'port' => 443, 'secure' => true, 'auth' => 'api/pixavel/listen'], $live);
        $this->assertStringNotContainsString('no', json_encode($live));
    }

    #[Test]
    public function a_change_is_told_when_it_is_stored_and_never_in_the_way(): void
    {
        $told = [];
        Broadcast::extend('reverb', function () use (&$told) {
            return new class($told) extends NullBroadcaster
            {
                public function __construct(public array &$told) {}

                public function broadcast(array $channels, $event, array $payload = []): void
                {
                    $this->told[] = [...$channels, $event, ...$payload];
                    if (count($this->told) > 2) {
                        throw new RuntimeException('Reverb is down.');
                    }
                }
            };
        });
        $this->liveWith('reverb', ['host' => 'a']);
        $this->app->forgetInstance(\Pixavel\Pixavel::class);
        Pixavel::clearResolvedInstances();

        DB::transaction(function () use (&$told) {
            Pixavel::changed('orders', 'orders.7', 'orders');
            $this->assertSame([], $told, 'somebody who asks now gets the old order');
        });
        $this->assertSame([['pixavel.orders', 'pixavel.orders.7', 'changed']], $told);

        $this->artisan('pixavel:changed')->assertSuccessful();
        $this->assertSame(['pixavel._pages', 'changed'], $told[1]);
        Pixavel::changed('orders');
        $this->assertCount(3, $told, 'and nobody hears about the exception here');
    }

    #[Test]
    public function pages_come_in_the_language_of_the_phone(): void
    {
        config(['pixavel.languages' => ['en', 'ne'], 'pixavel.pages' => [Samples\ContactPage::class, Samples\OfferPage::class]]);
        $this->app->forgetInstance(\Pixavel\Pixavel::class);
        Pixavel::clearResolvedInstances();
        Pixavel::app(App::make('Shop', 'contact')->tab('contact', 'Contact', 'person')->tab('offer', 'Offers', 'tag'));
        app('translator')->addLines(['*.Name' => 'नाम', '*.Company' => 'कम्पनी', '*.Save' => 'सुरक्षित', '*.Delete this contact?' => 'मेटाउने?', '*.Shop' => 'पसल', '*.Offers' => 'अफर', '*.Try again' => 'फेरि'], 'ne');
        $this->actingAs(new class(['id' => 1]) extends GenericUser
        {
            public function can(string $permission): bool
            {
                return $permission === 'contacts.edit';
            }
        });

        $english = $this->getJson('api/pixavel/manifest?lang=en')->assertOk()->assertJsonMissingPath('words')->json('pages.contact');
        $this->getJson('api/pixavel/manifest?lang=ne-NP')->assertJsonPath('app.title', 'पसल')->assertJsonPath('app.tabs.1.label', 'अफर')->assertJsonPath('words', ['Try again' => 'फेरि']);
        $this->getJson('api/pixavel/manifest', ['Accept-Language' => 'fr'])->assertJsonPath('app.title', 'Shop');

        $page = $this->getJson('api/pixavel/pages/contact?lang=ne')->assertOk();
        $this->assertNotSame("\"{$english}\"", $page->headers->get('ETag'));
        $page->assertJsonPath('body.children.0.props.label', 'नाम')
            ->assertJsonPath('body.children.2.props.options.1', ['value' => 'company', 'label' => 'कम्पनी'])
            ->assertJsonPath('footer.props.label', 'सुरक्षित')
            ->assertJsonPath('actions.0.on.tap.0.title', 'मेटाउने?')
            ->assertJsonPath('body.children.1.props.label', 'Email');
    }

    #[Test]
    public function the_texts_are_written_for_whoever_translates_them(): void
    {
        config(['pixavel.pages' => [Samples\ContactPage::class]]);
        $this->app->forgetInstance(\Pixavel\Pixavel::class);
        $this->app->useLangPath($dir = sys_get_temp_dir().'/pixavel-lang-'.getmypid());
        @mkdir($dir);
        file_put_contents("{$dir}/ne.json", '{"Name":"नाम"}');
        try {
            $this->artisan('pixavel:texts', ['language' => 'ne'])->assertSuccessful();
            $texts = json_decode(file_get_contents("{$dir}/ne.json"), true);
            $this->assertSame('नाम', $texts['Name'], 'what is there already stays');
            foreach (['Company', 'Delete this contact?', 'You' => 'Try again', 'At least :n characters.'] as $text) {
                $this->assertSame($text, $texts[$text]);
            }
            $this->assertArrayNotHasKey('api/contacts', $texts);
            $this->assertArrayNotHasKey('company', $texts);

            file_put_contents("{$dir}/ne.json", '{"Name":');
            $this->artisan('pixavel:texts', ['language' => 'ne'])->assertFailed();
            $this->assertSame('{"Name":', file_get_contents("{$dir}/ne.json"));
            $this->artisan('pixavel:texts', ['language' => '../ne'])->assertFailed();
        } finally {
            unlink("{$dir}/ne.json");
            rmdir($dir);
        }
    }

    #[Test]
    public function a_preview_is_not_opened_to_the_network_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('pixavel:preview')->expectsOutputToContain('only for APP_ENV=local')->assertFailed();
    }
}
