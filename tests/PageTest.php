<?php

namespace Pixavel\Tests;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pixavel\Action;
use Pixavel\App;
use Pixavel\Exceptions\PixavelException;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Pixavel;
use Pixavel\Texts;
use Pixavel\Ui;

class PageTest extends TestCase
{
    private const SPEC = __DIR__.'/spec';

    private const SHARED = ['cart', 'customer'];

    /** What Ui makes of other pieces. */
    private const SHORTCUTS = ['piece', 'stack', 'title', 'heading', 'submit', 'email', 'password', 'phone', 'number', 'textarea'];

    public static function samples(): array
    {
        return [
            'offers' => [Samples\OffersPage::class, 'offers'],
            'offer' => [Samples\OfferPage::class, 'offer'],
            'offer-form' => [Samples\OfferFormPage::class, 'offer-form'],
            'order' => [Samples\OrderPage::class, 'order'],
            'account' => [Samples\AccountPage::class, 'account'],
            'dashboard' => [Samples\DashboardPage::class, 'dashboard'],
            'login' => [Samples\LoginPage::class, 'login'],
            'contact' => [Samples\ContactPage::class, 'contact'],
        ];
    }

    /** The samples are what every SDK must write and every renderer must draw. */
    #[Test]
    #[DataProvider('samples')]
    public function it_writes_the_shared_samples_exactly(string $class, string $name): void
    {
        $page = (new $class)->toArray(self::SHARED);
        $file = self::SPEC."/samples/{$name}.json";
        if (getenv('PIXAVEL_WRITE_SAMPLES')) {
            file_put_contents($file, json_encode($page, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        }

        $this->assertJsonStringEqualsJsonFile($file, json_encode($page));
    }

    #[Test]
    #[DataProvider('samples')]
    public function its_pages_follow_the_schema(string $class): void
    {
        $this->assertFollowsSchema(json_encode((new $class)->toArray(self::SHARED)), 'page.schema.json');
    }

    #[Test]
    public function its_manifest_follows_the_schema(): void
    {
        $pixavel = (new Pixavel)->register(Samples\OffersPage::class, Samples\OfferPage::class)
            ->app(App::make('Shop', 'offers')->tab('offers', 'Offers', 'tag')->tab('offer-form', 'New', 'add')->theme('#0F766E'))
            ->register(Samples\OfferFormPage::class)
            ->shared(['cart' => [], 'customer' => null], keep: ['cart']);

        $this->assertFollowsSchema($pixavel->manifest(), 'manifest.schema.json');
        $this->assertFollowsSchema((new Pixavel)->manifest(), 'manifest.schema.json');
    }

    #[Test]
    public function the_schema_knows_every_piece_ui_can_make(): void
    {
        $defs = json_decode(file_get_contents(self::SPEC.'/page.schema.json'), true)['$defs'];
        $types = [...$defs['pieces']['enum'], ...$defs['addons']['enum']];
        $made = array_filter(array_map(
            fn (\ReflectionMethod $m) => is_a((string) $m->getReturnType(), Node::class, true) && ! in_array($m->getName(), self::SHORTCUTS, true) ? $m->getName() : null,
            (new \ReflectionClass(Ui::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
        ));

        $this->assertEqualsCanonicalizing($types, array_values($made));
    }

    #[Test]
    public function text_with_values_is_split_here_and_not_on_the_phone(): void
    {
        $this->assertSame('Plain', Expr::compile('Plain'));
        $this->assertSame(['$' => 'item.id'], Expr::compile('{{ item.id }}'));
        $this->assertSame(['$t' => ['Ends ', ['$' => 'item.day'], '!']], Expr::compile('Ends {{item.day}}!'));
    }

    #[Test]
    public function numeric_match_cases_stay_an_object(): void
    {
        $this->assertSame('{"$op":"match","args":[{"$":"item.on"},{"0":"Off","1":"On"},null]}', json_encode(Expr::compile(Expr::path('item.on')->match([0 => 'Off', 1 => 'On']))));
    }

    public static function mistakes(): array
    {
        return [
            'misspelt state' => [fn () => Ui::text('{{state.nmae}}'), 'no `nmae`'],
            'misspelt state in an action' => [fn () => Ui::button('x')->onTap(Action::set('state.nmae', 1)), 'no `nmae`'],
            'misspelt root' => [fn () => Ui::text('{{itme.name}}'), 'starts with `itme`'],
            'script in a path' => [fn () => Ui::text('{{state.name + 1}}'), 'is not a path'],
            'token sent elsewhere' => [fn () => Ui::button('x')->onTap(Action::post('https://evil.test/a')), 'our own API'],
            'token sent elsewhere, short form' => [fn () => Ui::list('//evil.test/a', Ui::text('x')), 'our own API'],
            'list without a height' => [fn () => Ui::card([Ui::list('api/a', Ui::text('x'))]), 'a list from an endpoint can only be'],
            'list in a card in a sheet' => [fn () => Ui::button('x')->onTap(Action::sheet(Ui::card([Ui::list('api/a', Ui::text('x'))]))), 'a list from an endpoint can only be'],
            'list in a header' => [fn () => Ui::list('api/a', Ui::text('x'), header: Ui::list('api/b', Ui::text('x'))), 'a list from an endpoint can only be'],
            'misspelt state where a row is edited' => [fn () => Ui::each(Expr::path('state.name'), Ui::field('state.nmae.{{index}}.qty')), 'no `nmae`'],
            'shared state nobody declared' => [fn () => Ui::text('{{shared.cart}}'), 'shared() has no `cart`'],
            'a name each() did not give' => [fn () => Ui::each(Expr::path('state.name'), Ui::text('{{row.id}}'), as: 'line'), 'starts with `row`'],
            'a name each() cannot give' => [fn () => Ui::each(Expr::path('state.name'), Ui::text('x'), as: 'state'), 'cannot call its entry'],
            'unknown rule' => [fn () => Ui::field('state.name', rules: ['unique:users']), 'does not know the rule'],
            'table without a height' => [fn () => Ui::card([Ui::table('api/a', [Ui::col('A', 'x')])]), 'a table from an endpoint can only be'],
            'table without a column' => [fn () => Ui::table('api/a', []), 'needs a column'],
            'table with a misspelt choice' => [fn () => Ui::table('api/a', [Ui::col('A', 'x')], select: 'state.pikced'), 'no `pikced`'],
            'slides without a template' => [fn () => Ui::carousel(Expr::path('state.name')), 'and a template'],
            'slides nobody can read' => [fn () => Ui::carousel([Ui::text('x')], every: 1), 'at least 3 seconds'],
            'chart nobody knows' => [fn () => Ui::chart('pie', Expr::path('state.name')), 'and not a `pie`'],
            'chart of too much' => [fn () => Ui::chart('line', Expr::path('state.name'), value: array_fill_keys(range('a', 'g'), 'x')), 'one to six'],
            'ring of two amounts' => [fn () => Ui::chart('donut', Expr::path('state.name'), value: ['a' => 'A', 'b' => 'B']), 'one amount'],
            'write outside state' => [fn () => Ui::field('item.name'), 'cannot be written to'],
        ];
    }

    #[Test]
    #[DataProvider('mistakes')]
    public function a_mistake_fails_here_and_not_on_a_phone(callable $body, string $message): void
    {
        $this->expectException(PixavelException::class);
        $this->expectExceptionMessage($message);

        self::pageWith($body)->toArray();
    }

    #[Test]
    public function an_unchanged_page_is_answered_with_304(): void
    {
        $pixavel = (new Pixavel)->register(Samples\OffersPage::class);
        $first = $pixavel->handle('pages/offers');
        $etag = $first->headers['ETag'];

        $this->assertSame(200, $first->status);
        $this->assertSame(json_decode($pixavel->manifest(), true)['pages']['offers'], trim($etag, '"'));
        $this->assertSame([304, ''], [$pixavel->handle('pages/offers', "W/{$etag}")->status, $pixavel->handle('pages/offers', $etag)->body]);
        $this->assertSame(200, $pixavel->handle('pages/offers', '"old"')->status);
        $this->assertSame(404, $pixavel->handle('pages/nope')->status);
    }

    #[Test]
    public function a_page_without_permission_is_neither_listed_nor_served(): void
    {
        $pixavel = (new Pixavel)->register(Samples\OffersPage::class, Samples\OfferFormPage::class);
        $clerk = new class
        {
            public function can(string $ability): bool
            {
                return false;
            }
        };
        $owner = new class
        {
            public function can(string $ability): bool
            {
                return $ability === 'offers.create';
            }
        };

        foreach ([null, $clerk] as $user) {
            $this->assertSame(['offers'], array_keys(json_decode($pixavel->manifest($user), true)['pages']));
            $this->assertEquals($pixavel->handle('pages/nope'), $pixavel->handle('pages/offer-form', null, $user));
        }
        $this->assertSame(200, $pixavel->handle('pages/offer-form', null, $owner)->status);
    }

    #[Test]
    public function one_broken_page_does_not_close_the_app(): void
    {
        $broken = new class extends Page
        {
            public function name(): string
            {
                return 'broken';
            }

            public function title(): string
            {
                return '{{state.gone}}';
            }

            public function body(): Node
            {
                return Ui::loader();
            }
        };
        $reported = [];
        $pixavel = (new Pixavel(report: function (\Throwable $e) use (&$reported) {
            $reported[] = $e->getMessage();
        }))->register($broken::class, Samples\OffersPage::class);

        $this->assertSame(['offers'], array_keys(json_decode($pixavel->manifest(), true)['pages']));
        $this->assertCount(1, $reported);
        $this->assertSame(['broken'], array_keys($pixavel->check()));

        $this->expectException(PixavelException::class);
        (new Pixavel)->register($broken::class)->manifest();
    }

    #[Test]
    public function an_app_cannot_open_on_a_page_its_tabs_do_not_have(): void
    {
        $this->expectException(PixavelException::class);

        App::make('Shop', 'home')->tab('a', 'A', 'home')->tab('b', 'B', 'list')->toArray();
    }

    #[Test]
    public function an_app_adds_its_own_without_a_new_class(): void
    {
        Ui::macro('price', fn (string $amount) => Ui::piece('price', ['amount' => $amount]));
        Node::macro('danger', fn () => $this->prop('tone', 'danger'));
        Expr::macro('total', fn (string $list, string $key) => Expr::op('total', Expr::path($list), $key));
        Action::macro('vibrate', fn (int $ms) => Action::make('vibrate', ['ms' => $ms]));
        Ui::rule('phone');

        $this->assertSame(
            ['type' => 'price', 'props' => ['amount' => ['$' => 'item.price'], 'tone' => 'danger'], 'on' => ['tap' => [['do' => 'vibrate', 'ms' => 50]]]],
            Ui::price('{{item.price}}')->danger()->onTap(Action::vibrate(50))->toArray(),
        );
        $this->assertSame(['$op' => 'total', 'args' => [['$' => 'shared.cart'], 'price']], Expr::compile(Expr::total('shared.cart', 'price')));
        $this->assertSame(['phone'], Ui::field('state.a', rules: ['phone'])->toArray()['props']['rules']);

        $this->expectException(\BadMethodCallException::class);
        Ui::macro('text', fn () => null);
    }

    #[Test]
    public function a_list_may_be_in_a_sheet_and_in_tabs(): void
    {
        $list = Ui::list('api/a', Ui::text('x'));
        $page = new class(Ui::tabs(['All' => $list, 'New' => Ui::column([Ui::button('Pick')->onTap(Action::sheet($list))])])) extends Page
        {
            public function __construct(private readonly Node $node) {}

            public function name(): string
            {
                return 'x';
            }

            public function title(): string
            {
                return 'x';
            }

            public function body(): Node
            {
                return $this->node;
            }
        };

        $this->assertSame(['All', 'New'], $page->toArray()['body']['props']['labels']);
    }

    #[Test]
    public function emptying_something_is_not_left_out(): void
    {
        $this->assertSame([], Action::set('state.cart', [])->toArray()['value']);
        $this->assertArrayHasKey('value', Action::set('state.cart', null)->toArray());
        $this->assertArrayNotHasKey('body', Action::post('api/a')->toArray());
    }

    #[Test]
    public function a_tab_is_only_there_for_who_may_open_it(): void
    {
        $app = App::make('Shop', 'home')->tab('home', 'Home', 'home')->tab('team', 'Team', 'users')->tab('me', 'Me', 'user');

        $this->assertCount(3, $app->toArray()['tabs']);
        $this->assertSame(['home', 'me'], array_column($app->toArray(['home', 'me'])['tabs'], 'page'));
        $this->assertSame('team', $app->toArray(['team', 'me'])['home']);
        $this->assertArrayNotHasKey('tabs', $app->toArray(['me']));
        $this->assertSame('me', $app->toArray(['me'])['home']);
    }

    #[Test]
    public function a_refresh_token_needs_its_address(): void
    {
        $action = Action::signIn('{{event.token}}', '{{event.id}}', refresh: '{{event.refresh_token}}', refreshUrl: 'api/refresh');
        $this->assertSame('api/refresh', $action->toArray()['refresh_url']);
        $this->assertArrayNotHasKey('refresh', Action::signIn('t', 'u')->toArray());

        $this->expectException(PixavelException::class);
        Action::signIn('t', 'u', refresh: 'r');
    }

    #[Test]
    public function a_guest_gets_the_login_page_and_nothing_else(): void
    {
        $pixavel = (new Pixavel)
            ->app(App::make('Shop', 'offers')->tab('offers', 'Offers', 'home')->tab('dashboard', 'Numbers', 'chart')->login('login')->theme('#336699'))
            ->register(Samples\LoginPage::class, Samples\DashboardPage::class, Samples\OffersPage::class)
            ->shared(['customer' => null]);

        $guest = json_decode($pixavel->manifest(null), true);
        $this->assertSame(['login'], array_keys($guest['pages']));
        $this->assertSame('login', $guest['app']['home']);
        $this->assertArrayNotHasKey('tabs', $guest['app']);
        $this->assertSame('#336699', $guest['app']['theme']['color']);
        $this->assertSame(200, $pixavel->handle('pages/login')->status);
        $this->assertSame(404, $pixavel->handle('pages/offers')->status);
        $this->assertFollowsSchema($pixavel->manifest(null), 'manifest.schema.json');

        $person = json_decode($pixavel->manifest(new \stdClass), true);
        $this->assertCount(3, $person['pages']);
        $this->assertSame('offers', $person['app']['home']);
        $this->assertSame(200, $pixavel->handle('pages/offers', null, new \stdClass)->status);
    }

    #[Test]
    public function a_login_page_that_guests_cannot_open_fails_the_check(): void
    {
        $pixavel = (new Pixavel)->app(App::make('Shop', 'offers')->login('offer'))->register(Samples\OffersPage::class, Samples\OfferPage::class);

        $this->assertStringContainsString('Nobody could sign in', $pixavel->check()['(app)']);
        $this->expectException(PixavelException::class);
        $pixavel->manifest(null);
    }

    #[Test]
    public function fifty_pages_are_listed_in_a_few_milliseconds(): void
    {
        $page = new Samples\OffersPage;
        $start = hrtime(true);
        for ($i = 0; $i < 50; $i++) {
            json_encode($page->toArray());
        }
        $ms = (hrtime(true) - $start) / 1e6;
        fwrite(STDERR, sprintf("\n50 pages built in %.1f ms\n", $ms));

        $this->assertLessThan(100, $ms, 'Pages are built on every request; if that is slow, it needs a cache.');
    }

    private function assertFollowsSchema(string $json, string $schema): void
    {
        $result = (new Validator)->validate(json_decode($json), file_get_contents(self::SPEC."/{$schema}"));

        $this->assertTrue($result->isValid(), $result->hasError() ? json_encode((new ErrorFormatter)->format($result->error()), JSON_PRETTY_PRINT) : '');
    }

    private static function pageWith(callable $body): Page
    {
        return new class($body) extends Page
        {
            public function __construct(private $body) {}

            public function name(): string
            {
                return 'test';
            }

            public function title(): string
            {
                return 'Test';
            }

            public function state(): array
            {
                return ['name' => ''];
            }

            public function body(): Node
            {
                return ($this->body)();
            }
        };
    }

    #[Test]
    public function it_can_say_all_that_the_app_says(): void
    {
        $this->assertSame(json_decode(file_get_contents(self::SPEC.'/words.json'), true), Texts::OF_APP);
    }

    #[Test]
    public function words_an_expression_gives_are_translated_and_those_it_compares_are_not(): void
    {
        $wire = Texts::with(strtoupper(...), fn () => Ui::text(Expr::path('item.kind')->is('open')->then('Open', Expr::path('item.kind')->match(['late' => 'Late'], 'None')))->toArray());

        $this->assertSame('{"$op":"if","args":[{"$op":"eq","args":[{"$":"item.kind"},"open"]},"OPEN",{"$op":"match","args":[{"$":"item.kind"},{"late":"LATE"},"NONE"]}]}', json_encode($wire['props']['text']));
        $this->assertSame(['$' => 'item.name'], Texts::with(strtoupper(...), fn () => Ui::text('{{item.name}}')->toArray())['props']['text']);
    }
}
