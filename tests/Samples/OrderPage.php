<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\TextStyle;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** Rows that can be added, edited and removed, a sheet, a grid, and state shared with other pages. */
class OrderPage extends Page
{
    public function name(): string
    {
        return 'order';
    }

    public function title(): string
    {
        return 'Order for {{shared.customer.name}}';
    }

    public function state(): array
    {
        return ['lines' => [['name' => 'Tea', 'qty' => 1, 'tags' => ['hot']]], 'due' => null, 'draft' => ['name' => ''], 'photo' => null];
    }

    public function body(): Node
    {
        $line = Ui::column([
            Ui::row([
                Ui::text('{{line.name}}'),
                Ui::field('state.lines.{{line_index}}.qty', 'Qty', keyboard: 'number', rules: ['required']),
                Ui::button('Remove', kind: 'text', tone: Tone::Danger)->onTap(Action::remove('state.lines', '{{line_index}}')),
            ]),
            Ui::each(Expr::path('line.tags'), Ui::text('{{line.name}}: {{item}}', TextStyle::Caption)),
        ]);

        return Ui::column([
            Ui::each(Expr::path('state.lines'), $line, as: 'line'),
            Ui::row([
                Ui::date('state.due', 'Due', ['required'], min: '2026-01-01'),
                Ui::button('Photo', icon: 'camera')->onTap(Action::native('take-photo', ['quality' => 80])->into('state.photo')),
            ]),
            Ui::button('Add line', kind: 'outlined')->onTap(Action::sheet(Ui::column([
                Ui::field('state.draft.name', 'Product', rules: ['required']),
                Ui::button('Add')->onTap(
                    Action::append('state.lines', ['name' => '{{state.draft.name}}', 'qty' => 1])->validate(),
                    Action::set('state.draft.name', ''),
                    Action::back(),
                ),
            ]))),
            Ui::list('api/products', id: 'products', columns: 2, item: Ui::card([Ui::text('{{item.name}}')])->onTap(
                Action::append('shared.cart', '{{item}}'),
            )),
        ], pad: Space::Md);
    }

    public function footer(): ?Node
    {
        return Ui::text(Expr::path('shared.cart')->count()->is(0)->then('Cart is empty', 'Cart has something'));
    }
}
