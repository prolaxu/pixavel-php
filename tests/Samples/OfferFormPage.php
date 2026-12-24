<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** A form with checks, a field that depends on another, and a save button. */
class OfferFormPage extends Page
{
    public function name(): string
    {
        return 'offer-form';
    }

    public function title(): string
    {
        return 'New offer';
    }

    public function permission(): ?string
    {
        return 'offers.create';
    }

    public function state(): array
    {
        return ['form' => ['name' => '', 'kind' => 'percent', 'amount' => '', 'notify' => false, 'message' => ''], 'saving' => false];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::field('state.form.name', 'Name', rules: ['required', 'max:60']),
            Ui::select('state.form.kind', ['percent' => 'Percent off', 'fixed' => 'Fixed amount'], 'Kind'),
            Ui::field('state.form.amount', 'Amount', keyboard: 'number', rules: ['required', 'number', 'min:1']),
            Ui::toggle('state.form.notify', 'Tell customers'),
            Ui::field('state.form.message', 'Message', keyboard: 'multiline')->when(Expr::path('state.form.notify')),
        ], gap: Space::Md, pad: Space::Md);
    }

    public function footer(): ?Node
    {
        return Ui::button('Save', loading: Expr::path('state.saving'))->onTap(
            Action::post('api/offers', [
                'name' => '{{state.form.name}}',
                'kind' => '{{state.form.kind}}',
                'amount' => '{{state.form.amount}}',
                'message' => Expr::path('state.form.notify')->then('{{state.form.message}}'),
            ])->validate()->loading('state.saving')->then(Action::toast('Saved {{event.data.name}}', Tone::Success), Action::back()),
        );
    }
}
