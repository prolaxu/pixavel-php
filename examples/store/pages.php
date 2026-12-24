<?php

use Pixavel\Enums\Tone;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

class LoginPage extends Page
{
    public string $title = 'Tea Store';

    public bool $guest = true;

    public function body(): array
    {
        return [
            Ui::title('Welcome back'),
            Ui::email()->required(),
            Ui::password()->required(),
            Ui::submit('Sign in', 'api/login')->signIn(['me' => '{{event.user}}'], refreshUrl: 'api/refresh'),
        ];
    }
}

class HomePage extends Page
{
    public string $title = 'Tea Store';

    public string $load = 'api/home';

    public function body(): array
    {
        return [
            Ui::title('Hello {{shared.me.name}}'),
            Ui::carousel('data.news', Ui::cover('', [Ui::title('{{item.title}}'), Ui::text('{{item.text}}')]), every: 6),
            Ui::card([Ui::text('Sales this week', 'label'), Ui::chart('column', 'data.days', 'day', 'sales')]),
            Ui::card([Ui::text('What sells', 'label'), Ui::chart('bar', 'data.teas', 'name', 'sold')]),
        ];
    }
}

class OrdersPage extends Page
{
    public const TONES = ['new' => Tone::Primary, 'sent' => Tone::Success, 'back' => Tone::Danger];

    public function body(): Node
    {
        return Ui::table('api/orders')
            ->col('customer')->sortable()
            ->col('status')->badge(self::TONES)
            ->col('total')->number()->sortable()
            ->col('at', 'Day')->date()->sortable()
            ->search('Search customers')
            ->opens('order');
    }
}

class OrderPage extends Page
{
    public string $load = 'api/orders/{{params.id}}';

    public function body(): array
    {
        return [
            Ui::row([Ui::title('{{data.customer}}')->grow(), Ui::badge('{{data.status}}')->tones(OrdersPage::TONES)]),
            Ui::text('{{data.total}}')->number(),
        ];
    }
}

class AccountPage extends Page
{
    public string $title = 'Me';

    public function body(): array
    {
        return [
            Ui::tile('{{shared.me.name}}', '{{shared.me.email}}', leading: Ui::avatar('{{shared.me.name}}')),
            Ui::file('photo', accept: ['image'])->required(),
            Ui::submit('Save', 'api/me', 'PUT')->success('Saved'),
            Ui::button('Get help', 'text', 'phone')->native('open', ['url' => 'tel:+9779800000000']),
            Ui::button('Sign out', 'outlined')->post('api/logout')->signOut(),
        ];
    }
}
