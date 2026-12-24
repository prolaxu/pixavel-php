<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Action;
use Pixavel\Enums\TextStyle;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** What a home page is made of: slides, charts and a table. */
class DashboardPage extends Page
{
    public function name(): string
    {
        return 'dashboard';
    }

    public function title(): string
    {
        return 'Numbers';
    }

    public function state(): array
    {
        return ['numbers' => ['offers' => [], 'months' => [], 'parts' => [], 'stock' => []], 'picked' => []];
    }

    public function onLoad(): array
    {
        return [Action::get('api/numbers')->into('state.numbers')];
    }

    public function actions(): array
    {
        return [Ui::button('Sign out', kind: 'text')->onTap(Action::post('api/logout')->then(Action::signOut()))];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::carousel(
                Expr::path('state.numbers.offers'),
                Ui::cover('{{item.image}}', [Ui::text('{{item.title}}', TextStyle::Title), Ui::text('{{item.text}}')])
                    ->onTap(Action::navigate('offer', ['id' => '{{item.id}}'])),
                every: 5,
            ),
            Ui::chart('line', Expr::path('state.numbers.months'), 'month', ['sales' => 'Sales', 'costs' => 'Costs']),
            Ui::chart('column', Expr::path('state.numbers.months'), 'month', 'sales'),
            Ui::chart('bar', Expr::path('state.numbers.parts'), 'name', 'share'),
            Ui::chart('donut', Expr::path('state.numbers.parts'), 'name', 'share'),
            Ui::table(Expr::path('state.numbers.stock'), [
                Ui::col('Name', '{{item.name}}', sort: 'name'),
                Ui::col('Left', '{{item.left}}', sort: 'left', width: 90, align: 'end'),
                Ui::col('', Ui::badge('{{item.status}}')),
            ], select: 'state.picked', sort: '-left'),
        ]);
    }
}
