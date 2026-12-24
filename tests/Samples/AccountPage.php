<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** Every control there is, in a form with steps, tabs, rows and popups. */
class AccountPage extends Page
{
    public function name(): string
    {
        return 'account';
    }

    public function title(): string
    {
        return 'Open an account';
    }

    public function confirmLeave(): bool
    {
        return true;
    }

    public function state(): array
    {
        return ['step' => 1, 'saving' => false, 'owner' => null, 'form' => [
            'name' => '', 'password' => '', 'again' => '', 'born' => null, 'call_at' => null, 'kind' => 'person',
            'branch' => null, 'owners' => [['name' => 'Asha', 'share' => 100]], 'limit' => 50, 'cards' => 1, 'alerts' => true, 'papers' => [], 'sure' => false,
        ]];
    }

    public function body(): Node
    {
        $shares = Expr::path('state.form.owners')->sum('share');
        $edit = fn (Action $keep) => Action::dialog(Ui::column([
            Ui::field('state.owner.name', 'Name', rules: ['required']),
            Ui::field('state.owner.share', 'Share', keyboard: 'number', rules: ['required', 'integer', 'min:1', 'max:100'], suffix: '%'),
            Ui::button('Keep')->onTap($keep->validate()->then(Action::back())),
        ], Space::Md), title: 'Owner', confirmLeave: true);

        return Ui::steps([
            'You' => Ui::column([
                Ui::field('state.form.name', 'Name', rules: ['required'], limit: 60, autofill: 'name')->helper('As in your passport'),
                Ui::field('state.form.password', 'Password', rules: ['required', 'min:8'], secret: true),
                Ui::field('state.form.again', 'Again', rules: ['same:{{state.form.password}}'], secret: true)->messages(['same' => 'These differ.']),
                Ui::row([Ui::date('state.form.born', 'Born', ['required']), Ui::time('state.form.call_at', 'Call at')->clearable()]),
                Ui::radio('state.form.kind', ['person' => 'For me', 'company' => 'For a company'], 'Kind', ['required']),
                Ui::lookup('state.form.branch', 'api/branches', 'Branch', ['required'], subtitle: 'town'),
            ], Space::Md),
            'Owners' => Ui::column([
                Ui::each(Expr::path('state.form.owners'), Ui::tile('{{item.name}}', '{{item.share}}%', trailing: Ui::row([
                    Ui::button('', 'text', 'edit')->onTap(Action::set('state.owner', '{{item}}'), $edit(Action::set('state.form.owners.{{index}}', '{{state.owner}}'))),
                    Ui::button('Down', 'text')->onTap(Action::move('state.form.owners', 1)),
                ]))),
                Ui::button('Add', 'text', 'add')->onTap(Action::set('state.owner', ['name' => '', 'share' => Expr::path('state.form.limit')]), $edit(Action::append('state.form.owners', '{{state.owner}}'))),
                Ui::text('{{state.form.owners.0.name}} first', tone: $shares->is(100)->then('success', 'danger')),
                Ui::text($shares->minus(100)->times(-1)->dividedBy(100)->round(2)),
            ], Space::Md)->when(Expr::path('state.form.kind')->is('company')),
            'Limits' => Ui::tabs([
                'Cards' => Ui::column([
                    Ui::counter('state.form.cards', 'Cards', min: 1, max: 5),
                    Ui::slider('state.form.limit', 'A day', min: 10, max: 500, step: 10, suffix: 'k'),
                ], Space::Md),
                'More' => Ui::column([
                    Ui::toggle('state.form.alerts', 'Tell me about payments'),
                    Ui::file('state.form.papers', 'Papers', multiple: true)->disabled(Expr::path('state.saving')),
                    Ui::check('state.form.sure', 'All of this is true', ['accepted']),
                ], Space::Md),
            ]),
        ], 'state.step', done: 'Send', loading: Expr::path('state.saving'))->onSubmit(
            Action::post('api/accounts', Expr::path('state.form'))->validate()->loading('state.saving')
                ->then(Action::toast('Sent', Tone::Success), Action::back()),
        );
    }
}
