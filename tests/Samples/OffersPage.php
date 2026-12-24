<?php

namespace Pixavel\Tests\Samples;

use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

/** A searchable list from an API. */
class OffersPage extends Page
{
    public function name(): string
    {
        return 'offers';
    }

    public function title(): string
    {
        return 'Offers';
    }

    public function state(): array
    {
        return ['search' => '', 'status' => 'all'];
    }

    public function actions(): array
    {
        return [Ui::button('Add', kind: 'text', icon: 'add')->onTap(Action::navigate('offer-form'))];
    }

    public function body(): Node
    {
        return Ui::list(
            url: 'api/offers',
            query: ['search' => '{{state.search}}', 'status' => '{{state.status}}'],
            header: Ui::column([
                Ui::field('state.search', hint: 'Search offers', icon: 'search'),
                Ui::chips('state.status', ['all' => 'All', 'open' => 'Open', 'closed' => 'Closed']),
            ]),
            item: Ui::card([
                Ui::tile(
                    '{{item.name}}',
                    'Ends {{item.ends_at}}',
                    leading: Ui::avatar('{{item.name}}', '{{item.image}}'),
                    trailing: Ui::badge(
                        Expr::path('item.status')->match(['open' => 'Open', 'closed' => 'Closed'], 'Draft'),
                        Expr::path('item.status')->match(['open' => Tone::Success, 'closed' => Tone::Danger], Tone::Muted),
                    ),
                ),
            ], pad: Space::None)->onTap(Action::navigate('offer', ['id' => '{{item.id}}'])),
            empty: Ui::empty('No offers found', 'Try another search.', icon: 'search'),
        );
    }
}
