<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Action;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** Signing in, on a page a guest may open. */
class LoginPage extends Page
{
    public function name(): string
    {
        return 'login';
    }

    public function title(): string
    {
        return 'Sign in';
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
            Ui::field('state.email', 'Email', keyboard: 'email', rules: ['required', 'email'], autofill: 'email'),
            Ui::field('state.password', 'Password', rules: ['required'], secret: true, autofill: 'password'),
            Ui::button('Sign in', loading: Expr::path('state.busy'))->onTap(
                Action::post('api/login', ['email' => '{{state.email}}', 'password' => '{{state.password}}'])
                    ->validate()
                    ->loading('state.busy')
                    ->then(Action::signIn('{{event.token}}', '{{event.user.id}}', ['customer' => '{{event.user}}'])),
            ),
        ]);
    }
}
