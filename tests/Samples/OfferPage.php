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

/** One record: loaded when the page opens, with every piece the other samples leave out. */
class OfferPage extends Page
{
    public function name(): string
    {
        return 'offer';
    }

    public function title(): string|Expr
    {
        return Expr::path('state.offer.name')->or('Offer');
    }

    public function state(): array
    {
        return ['offer' => null, 'loading' => false];
    }

    public function onLoad(): array
    {
        return [Action::get('api/offers/{{params.id}}')->loading('state.loading')->into('state.offer')];
    }

    public function body(): Node
    {
        $loaded = Expr::path('state.offer');

        return Ui::column([
            Ui::loader()->when(Expr::all(Expr::path('state.loading'), $loaded->isEmpty())),
            Ui::column([
                Ui::image('{{state.offer.image}}', height: 160, rounded: true)->when(Expr::path('state.offer.image')),
                Ui::text('{{state.offer.name}}', TextStyle::Heading),
                Ui::row([
                    Ui::icon('calendar', Tone::Muted, 16),
                    Ui::text(Expr::path('state.offer.ends_at')->format('date'), TextStyle::Caption, Tone::Muted)->grow(),
                ]),
                Ui::divider(),
                Ui::wrap([Ui::badge('{{state.offer.kind}}'), Ui::badge('VIP', Tone::Warning)->when(Expr::path('state.offer.vip'))]),
                Ui::each(Expr::path('state.offer.products'), Ui::text('{{item.name}} × {{item.qty}}')),
                Ui::spacer(Space::Lg),
                (new Node('confetti'))->fallback(Ui::text('Thank you!')),
                Ui::button('Delete', kind: 'outlined', tone: Tone::Danger)->onTap(
                    Action::confirm('Delete this offer?', danger: true)->then(
                        Action::delete('api/offers/{{params.id}}')->then(Action::back()),
                    ),
                ),
            ])->when($loaded->isNotEmpty()),
        ], pad: Space::Md);
    }
}
