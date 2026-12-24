<?php

use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\TextStyle;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

class LoginPage extends Page
{
    public function name(): string
    {
        return 'login';
    }

    public function title(): string
    {
        return 'Tea Store';
    }

    public function guest(): bool
    {
        return true;
    }

    public function state(): array
    {
        return ['email' => '', 'password' => '', 'busy' => false];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::text('Welcome back', TextStyle::Title),
            Ui::field('state.email', 'Email', keyboard: 'email', rules: ['required', 'email'], autofill: 'email'),
            Ui::field('state.password', 'Password', rules: ['required'], secret: true, autofill: 'password'),
            Ui::button('Sign in', loading: Expr::path('state.busy'))->onTap(
                Action::post('api/login', ['email' => '{{state.email}}', 'password' => '{{state.password}}'])
                    ->validate()
                    ->loading('state.busy')
                    ->then(Action::signIn('{{event.token}}', '{{event.user.id}}', ['me' => '{{event.user}}'], '{{event.refresh_token}}', 'api/refresh')),
            ),
        ], Space::Md, pad: Space::Md);
    }
}

class HomePage extends Page
{
    public function name(): string
    {
        return 'home';
    }

    public function title(): string|Expr
    {
        return 'Tea Store';
    }

    public function state(): array
    {
        return ['home' => ['news' => [], 'days' => [], 'teas' => []]];
    }

    public function onLoad(): array
    {
        return [Action::get('api/home')->into('state.home')];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::text('Hello {{shared.me.name}}', TextStyle::Title),
            Ui::carousel(
                Expr::path('state.home.news'),
                Ui::cover('', [Ui::text('{{item.title}}', TextStyle::Title), Ui::text('{{item.text}}')]),
                every: 6,
            ),
            Ui::card([Ui::text('Sales this week', TextStyle::Label), Ui::chart('column', Expr::path('state.home.days'), 'day', 'sales')], Space::Md),
            Ui::card([Ui::text('What sells', TextStyle::Label), Ui::chart('bar', Expr::path('state.home.teas'), 'name', 'sold')], Space::Md),
        ], Space::Md, pad: Space::Md);
    }
}

class OrdersPage extends Page
{
    public function name(): string
    {
        return 'orders';
    }

    public function title(): string
    {
        return 'Orders';
    }

    public function state(): array
    {
        return ['search' => ''];
    }

    public static function status(string $path): Node
    {
        return Ui::badge("{{{$path}}}", Expr::path($path)->match(['new' => Tone::Primary, 'sent' => Tone::Success, 'back' => Tone::Danger], Tone::Muted));
    }

    public function body(): Node
    {
        return Ui::table('api/orders', [
            Ui::col('Customer', '{{item.customer}}', sort: 'customer'),
            Ui::col('Status', self::status('item.status')),
            Ui::col('Total', Expr::path('item.total')->format('number'), sort: 'total', align: 'end'),
            Ui::col('Day', Expr::path('item.at')->format('date'), sort: 'at'),
        ],
            query: ['search' => '{{state.search}}'],
            header: Ui::field('state.search', hint: 'Search customers', icon: 'search'),
        )->onTap(Action::navigate('order', ['id' => '{{item.id}}']));
    }
}

class OrderPage extends Page
{
    public function name(): string
    {
        return 'order';
    }

    public function title(): string|Expr
    {
        return 'Order';
    }

    public function state(): array
    {
        return ['order' => null];
    }

    public function onLoad(): array
    {
        return [Action::get('api/orders/{{params.id}}')->into('state.order')];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::row([Ui::text('{{state.order.customer}}', TextStyle::Title)->grow(), OrdersPage::status('state.order.status')]),
            Ui::text(Expr::path('state.order.total')->format('number')),
        ], Space::Md, pad: Space::Md)->when(Expr::path('state.order')->isNotEmpty());
    }
}

class AccountPage extends Page
{
    public function name(): string
    {
        return 'account';
    }

    public function title(): string
    {
        return 'Me';
    }

    public function state(): array
    {
        return ['photo' => null, 'saving' => false];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::tile('{{shared.me.name}}', '{{shared.me.email}}', leading: Ui::avatar('{{shared.me.name}}')),
            Ui::file('state.photo', 'Photo', rules: ['required'], accept: ['image']),
            Ui::button('Save', loading: Expr::path('state.saving'))->onTap(
                Action::put('api/me', ['photo' => '{{state.photo.id}}'])->validate()->loading('state.saving')
                    ->then(Action::toast('Saved', Tone::Success)),
            ),
            Ui::button('Get help', 'text', 'phone')->onTap(Action::native('open', ['url' => 'tel:+9779800000000'])),
            Ui::button('Sign out', 'outlined')->onTap(Action::post('api/logout')->then(Action::signOut())),
        ], Space::Md, pad: Space::Md);
    }
}
