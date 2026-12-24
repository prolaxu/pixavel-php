<?php

namespace Pixavel\Tests;

use BadMethodCallException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\TextStyle;
use Pixavel\Enums\Tone;
use Pixavel\Exceptions\PixavelException;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

class OfferFormPage extends Page
{
    public function body(): array
    {
        return [];
    }
}

class CRMLeadPage extends OfferFormPage {}

class MisspeltPage extends OfferFormPage
{
    public string $permision = 'offers.edit';
}

class HiddenPermissionPage extends OfferFormPage
{
    protected string $permission = 'offers.edit';
}

/** The short way to write a page gives the same JSON as the long one. */
class ShortFormTest extends TestCase
{
    private static function page(Node|array $body, array $state = [], array $settings = []): Page
    {
        return new class($body, $state, $settings) extends Page
        {
            public string $name = 'p';

            public ?string $title;

            public ?string $load;

            public ?string $fill;

            public ?int $every;

            public function __construct(private Node|array $content, private array $first, array $settings)
            {
                foreach ($settings as $name => $value) {
                    $this->{$name} = $value;
                }
            }

            public function state(): array
            {
                return $this->first;
            }

            public function body(): Node|array
            {
                return $this->content;
            }
        };
    }

    private static function wire(Node|array $body, array $state = [], array $settings = []): array
    {
        return json_decode(json_encode(self::page($body, $state, $settings)->toArray()), true);
    }

    #[Test]
    public function the_class_names_the_page(): void
    {
        $this->assertSame(['offer-form', 'Offer form'], [(new OfferFormPage)->name(), (new OfferFormPage)->title()]);
        $this->assertSame('crm-lead', (new CRMLeadPage)->name());
        $this->assertSame('First name', Ui::headline('first_name'));
        $this->assertSame('Customer', Ui::headline('order.customer_id'));
        $this->assertSame('Vat number', Ui::headline('vatNumber'));
    }

    #[Test]
    public function a_word_is_enough_for_a_field(): void
    {
        $short = self::wire([Ui::field('name')->required()->max(60), Ui::toggle('is_open')]);
        $long = self::wire(Ui::column([
            Ui::field('state.name', 'Name', rules: ['required', 'max:60']),
            Ui::toggle('state.is_open', 'Is open'),
        ], Space::Md, pad: Space::Md), ['name' => '', 'is_open' => false]);

        $this->assertSame($long, $short);
    }

    #[Test]
    public function each_control_begins_with_a_value_of_its_kind(): void
    {
        $state = self::wire([
            Ui::field('a'), Ui::toggle('b'), Ui::slider('c', min: 5), Ui::counter('d'), Ui::lookup('e', 'api/e'), Ui::file('f', multiple: true),
            Ui::chips('g', ['x' => 'X'], multiple: true), Ui::select('h', ['x' => 'X'])->default('x'), Ui::counter('i', min: Expr::path('state.d')),
        ])['state'];

        $this->assertSame(['a' => '', 'b' => false, 'c' => 5, 'd' => 0, 'e' => null, 'f' => [], 'g' => [], 'h' => 'x', 'i' => 0], $state);
        $this->assertSame('Tea', self::wire([Ui::field('a')], ['a' => 'Tea'])['state']['a'], 'state() has the last word');
    }

    #[Test]
    public function submit_is_the_button_everybody_writes(): void
    {
        $short = self::wire([Ui::field('name'), Ui::submit('Save', 'api/offers', with: ['shop' => 3])->success('Saved')->back()]);
        $busy = array_key_last($short['state']);
        $long = self::wire(Ui::column([
            Ui::field('state.name', 'Name'),
            Ui::button('Save', loading: Expr::path("state.{$busy}"))->onTap(
                Action::post('api/offers', ['name' => '{{state.name}}', 'shop' => 3])->validate()->loading("state.{$busy}")
                    ->then(Action::toast('Saved', Tone::Success), Action::back()),
            ),
        ], Space::Md, pad: Space::Md), ['name' => '', $busy => false]);

        $this->assertEquals($long, $short);
    }

    #[Test]
    public function submit_sends_the_fields_around_it_and_no_others(): void
    {
        $wire = self::wire([
            Ui::field('name'), Ui::field('state.form.note'), Ui::field('hint')->notSent(), Ui::lookup('town', 'api/towns', key: 'code'), Ui::file('photo'),
            Ui::tabs(['More' => Ui::column([Ui::field('deep')])]),
            Ui::button('Add')->sheet([Ui::field('place')->required(), Ui::submit('Keep', 'api/places')]),
            Ui::submit('Save', 'api/people'),
        ], ['form' => ['note' => '']]);

        $save = end($wire['body']['children'])['on']['tap'][0];
        $this->assertSame(['name' => 'state.name', 'town' => 'state.town.code', 'photo' => 'state.photo.id', 'deep' => 'state.deep'], array_map(fn ($v) => $v['$'], $save['body']));
        $sheet = $wire['body']['children'][6]['on']['tap'][0];
        $this->assertSame(['place' => ['$' => 'state.place']], $sheet['node']['children'][1]['on']['tap'][0]['body']);
        $this->assertArrayHasKey('place', $wire['state'], 'a popup shares the state of the page');
        $this->assertCount(2, array_filter(array_keys($wire['state']), fn ($n) => str_starts_with($n, '_busy')), 'each button is busy on its own');
    }

    #[Test]
    public function what_stands_after_a_request_waits_for_it(): void
    {
        $steps = self::wire([Ui::button('Delete')->ask('Sure?')->set('step', 1)->delete('api/a')->post('api/b')->success('{{event.data.name}}')], ['step' => 0])['body']['children'][0]['on']['tap'];

        $this->assertSame(['confirm', 'set', 'request'], array_column($steps, 'do'));
        $this->assertSame('api/b', $steps[2]['then'][0]['url']);
        $this->assertSame('toast', $steps[2]['then'][0]['then'][0]['do']);
        $this->assertArrayHasKey('loading', $steps[2]);
    }

    #[Test]
    public function nobody_is_asked_about_a_form_with_a_mistake(): void
    {
        $steps = self::wire([Ui::field('a')->required(), Ui::button('Save')->ask('Save?')->submit('api/a')])['body']['children'][1]['on']['tap'];

        $this->assertSame([['confirm', true], ['request', true]], array_map(fn ($s) => [$s['do'], $s['validate']], $steps));
    }

    #[Test]
    public function steps_belong_to_what_a_person_does_with_a_piece(): void
    {
        $on = fn (Node $node) => array_keys(self::wire([$node])['body']['children'][0]['on']);

        $this->assertSame(['change'], $on(Ui::toggle('sms')->put('api/settings', ['sms' => '{{event}}'])));
        $this->assertSame(['submit'], $on(Ui::field('text')->submit('api/messages')));
        $this->assertSame(['submit'], $on(Ui::steps(['A' => Ui::field('a')])->submit('api/accounts')->success('Sent')));
        $this->assertSame(['tap'], $on(Ui::tile('x')->opens('other')));

        // A second change must not be dropped while the first is on its way.
        $this->assertArrayNotHasKey('loading', self::wire([Ui::toggle('sms')->put('api/s')])['body']['children'][0]['on']['change'][0]);
        // In a list, all rows would be busy at once.
        $row = self::wire(Ui::list('api/a', Ui::button('Go')->post('api/b/{{item.id}}')));
        $this->assertArrayNotHasKey('state', $row);
        // onTap() comes first, and both run.
        $this->assertCount(2, self::wire([Ui::button('x')->onTap(Action::toast('a'))->back()])['body']['children'][0]['on']['tap']);
    }

    #[Test]
    public function state_is_changed_from_the_piece(): void
    {
        $state = ['step' => 1, 'open' => false, 'lines' => []];
        $short = self::wire([
            Ui::button('a')->set('step', Expr::path('state.step')->plus(1))->toggle('open')->append('lines', ['qty' => 1]),
            Ui::each('lines', Ui::button('b')->move('lines', -1)->remove('lines')),
        ], $state);
        $long = self::wire([
            Ui::button('a')->onTap(Action::set('state.step', Expr::path('state.step')->plus(1)), Action::toggle('state.open'), Action::append('state.lines', ['qty' => 1])),
            Ui::each(Expr::path('state.lines'), Ui::button('b')->onTap(Action::move('state.lines', -1), Action::remove('state.lines'))),
        ], $state);

        $this->assertSame($long, $short);
    }

    #[Test]
    public function load_and_data_are_a_request_and_state(): void
    {
        $short = self::wire([Ui::title('{{data.name}}'), Ui::text('{{data.total}}')->number(), Ui::each('data.lines', Ui::text('{{item.name}}'))->showIf('data.lines')], settings: ['load' => 'api/orders/{{params.id}}', 'title' => 'Order {{data.id}}']);
        $long = self::wire(Ui::column([
            Ui::text('{{state.data.name}}', TextStyle::Title),
            Ui::text(Expr::path('state.data.total')->format('number')),
            Ui::each(Expr::path('state.data.lines'), Ui::text('{{item.name}}'))->when(Expr::path('state.data.lines')->isNotEmpty()),
        ], Space::Md, pad: Space::Md)->when(Expr::path('state.data')->isNotEmpty()), ['data' => null]);

        $this->assertSame($long['body'], $short['body']);
        $this->assertSame(['data' => null], $short['state']);
        $this->assertSame([['do' => 'request', 'method' => 'GET', 'url' => ['$t' => ['api/orders/', ['$' => 'params.id']]], 'into' => 'state.data', 'from' => 'data']], $short['onLoad']);
        $this->assertSame(['$t' => ['Order ', ['$' => 'state.data.id']]], $short['title']);
    }

    #[Test]
    public function fill_asks_only_when_there_is_something_to_change(): void
    {
        $fill = self::wire([Ui::field('name'), Ui::field('note')->notSent()], settings: ['fill' => 'api/offers/{{params.id}}'])['onLoad'][0];

        $this->assertArrayHasKey('if', $fill);
        $this->assertSame([['do' => 'set', 'path' => 'state.name', 'value' => ['$' => 'event.data.name']]], $fill['then']);
        $this->assertArrayNotHasKey('if', self::wire([Ui::field('name')], settings: ['fill' => 'api/me'])['onLoad'][0]);
    }

    #[Test]
    public function a_table_column_by_column_is_the_table_in_one_go(): void
    {
        $short = self::wire(Ui::table('api/orders')->col('customer')->sortable()->col('total')->number()->sortable()->col('at', 'Day')->date()->width(90)
            ->col('status')->badge(['sent' => Tone::Success])->col('id', '')->cell(Ui::icon('edit'))->search()->selectable('picked')->opens('order'));
        $long = self::wire(Ui::table('api/orders', [
            Ui::col('Customer', '{{item.customer}}', sort: 'customer'),
            Ui::col('Total', Expr::path('item.total')->format('number'), sort: 'total', align: 'end'),
            Ui::col('Day', Expr::path('item.at')->format('date'), width: 90),
            Ui::col('Status', Ui::badge('{{item.status}}', Expr::path('item.status')->match(['sent' => Tone::Success], Tone::Muted))),
            Ui::col('', Ui::icon('edit')),
        ], select: 'state.picked', query: ['search' => '{{state.search}}'], header: Ui::field('state.search', hint: 'Search', icon: 'search'))
            ->onTap(Action::navigate('order', ['id' => '{{item.id}}'])), ['search' => '', 'picked' => []]);

        $this->assertEquals($long, $short);
        $this->assertSame('table', $short['body']['type'], 'it fills the page, also as the only one in a list');
        $this->assertSame('table', self::wire([Ui::table('api/a')->col('b')])['body']['type']);
    }

    #[Test]
    public function signing_in_reads_what_most_servers_say(): void
    {
        $step = Action::signIn(refreshUrl: 'api/refresh')->toArray();
        $this->assertSame([['$' => 'event.token'], ['$' => 'event.user.id'], ['$' => 'event.refresh_token']], [$step['token'], $step['user'], $step['refresh']]);
        $this->assertArrayNotHasKey('refresh', Action::signIn()->toArray());
    }

    #[Test]
    public function a_piece_can_be_used_twice(): void
    {
        $name = Ui::field('name');
        $table = Ui::table('api/a')->col('b');
        $name->required();
        $table->col('c');

        $this->assertArrayNotHasKey('rules', self::wire([$name])['body']['children'][0]['props']);
        $this->assertCount(1, self::wire($table)['body']['children']);
        $this->assertSame(self::wire([$name]), self::wire([$name]));
    }

    #[Test]
    public function pieces_from_other_packages_are_controls_like_the_rest(): void
    {
        $wire = self::wire([
            Ui::photo('receipt')->required(), Ui::photo('photos', multiple: true), Ui::signature(), Ui::place('shop')->required(),
            Ui::field('sku'), Ui::button('Scan')->scan('sku'), Ui::map('data.shops')->opens('shop', ['id' => '{{event.id}}']), Ui::video('/a.mp4'),
            Ui::submit('Send', 'api/visits'),
        ], settings: ['load' => 'api/shops']);

        $this->assertSame(['receipt' => null, 'photos' => [], 'signature' => null, 'shop' => null, 'sku' => ''], array_diff_key($wire['state'], ['data' => 1, array_key_last(array_diff_key($wire['state'], ['data' => 1])) => 1]));
        $sent = $wire['body']['children'][8]['on']['tap'][0]['body'];
        $this->assertSame(['state.receipt.id', 'state.photos', 'state.signature.id', 'state.shop', 'state.sku'], array_column(array_values($sent), '$'));
        $photo = $wire['body']['children'][0];
        $this->assertSame(['photo', 'file', $photo['props'], $photo['model']], [$photo['type'], $photo['fallback']['type'], $photo['fallback']['props'], $photo['fallback']['model']], 'an app without the camera package still sends a file');
        $this->assertSame([['do' => 'scan', 'into' => 'state.sku']], $wire['body']['children'][5]['on']['tap']);
    }

    public static function mistakes(): array
    {
        return [
            'one field for all rows' => [fn () => [Ui::each('rows', Ui::field('qty'))], 'every row would share it'],
            'a condition on nothing' => [fn () => [Ui::field('kind'), Ui::field('b')->showIf('knid')], 'no `knid`'],
            'a rule about nothing' => [fn () => [Ui::password('new')->same('od')], 'no `od`'],
            'two beginnings' => [fn () => [Ui::field('a'), Ui::toggle('a')], 'begin with different values'],
            'a first value elsewhere' => [fn () => [Ui::field('state.rows.name')->default('x')], 'one word'],
            'a rule for a text' => [fn () => [Ui::text('x')->required()], 'is for fields'],
            'a rule nobody knows' => [fn () => [Ui::field('a')->rule('unique:users')], 'does not know the rule'],
            'a sentence as a number' => [fn () => [Ui::text('Total {{state.rows}}')->number()], 'one value'],
            'a search in a card' => [fn () => [Ui::card([])->search()], 'is for a list or table'],
            'a column of nothing' => [fn () => Ui::table('api/a')->sortable(), 'Name a column first'],
            'a table of nothing' => [fn () => Ui::table('api/a'), 'needs a column'],
            'sent by GET' => [fn () => [Ui::submit('x', 'api/a', 'GET')], 'POST or PUT'],
            'sent elsewhere' => [fn () => [Ui::submit('x', 'https://evil.test')], 'our own API'],
            'data without $load' => [fn () => [Ui::text('{{data.name}}')], 'starts with `data`'],
        ];
    }

    #[Test]
    #[DataProvider('mistakes')]
    public function a_mistake_fails_here(callable $body, string $message): void
    {
        $this->expectException(PixavelException::class);
        $this->expectExceptionMessage($message);
        self::wire($body(), ['rows' => []]);
    }

    #[Test]
    public function settings_that_cannot_work_are_refused(): void
    {
        foreach ([
            [fn () => self::wire([Ui::field('data')], settings: ['load' => 'api/a']), 'nothing else can be called that'],
            [fn () => self::wire([Ui::text('x')], settings: ['fill' => 'api/a']), 'no field to fill'],
            [fn () => self::wire([Ui::field('a')], settings: ['fill' => 'api/a', 'every' => 10]), 'while somebody types'],
            [fn () => (new MisspeltPage)->toArray(), 'Did you mean $permission'],
            [fn () => (new MisspeltPage)->authorize(null), 'Did you mean $permission'],
            [fn () => (new HiddenPermissionPage)->authorize(null), 'has to be public'],
        ] as [$do, $message]) {
            try {
                $do();
                $this->fail("Nothing was said about: {$message}");
            } catch (PixavelException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    #[Test]
    public function a_macro_cannot_hide_behind_a_method(): void
    {
        $this->expectException(BadMethodCallException::class);
        Ui::macro('title', fn () => Ui::text('mine'));
    }
}
