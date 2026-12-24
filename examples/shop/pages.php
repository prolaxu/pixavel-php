<?php

use Pixavel\Action;
use Pixavel\Enums\Space;
use Pixavel\Enums\TextStyle;
use Pixavel\Enums\Tone;
use Pixavel\Expr;
use Pixavel\Node;
use Pixavel\Page;
use Pixavel\Ui;

class ProductsPage extends Page
{
    public function name(): string
    {
        return 'products';
    }

    public function title(): string
    {
        return 'Tea Shop';
    }

    public function state(): array
    {
        return ['search' => ''];
    }

    public function body(): Node
    {
        return Ui::list(
            'api/products',
            query: ['search' => '{{state.search}}'],
            header: Ui::field('state.search', hint: 'Search tea', icon: 'search'),
            item: Ui::card([
                Ui::tile('{{item.name}}', 'Rs. {{item.price}}',
                    leading: Ui::avatar('{{item.name}}'),
                    trailing: Ui::badge(
                        Expr::path('item.stock')->match(['0' => 'Sold out'], 'In stock'),
                        Expr::path('item.stock')->match(['0' => 'danger'], 'success'),
                    ),
                ),
            ], pad: Space::None)->onTap(Action::navigate('product', ['id' => '{{item.id}}'])),
        );
    }
}

class ProductPage extends Page
{
    public function name(): string
    {
        return 'product';
    }

    public function title(): string
    {
        return '{{state.product.name}}';
    }

    public function state(): array
    {
        return ['product' => null];
    }

    public function onLoad(): array
    {
        return [Action::get('api/products/{{params.id}}')->into('state.product')];
    }

    public function body(): Node
    {
        return Ui::column([
            Ui::text('Rs. {{state.product.price}}', TextStyle::Heading),
            Ui::row([Ui::icon('calendar', Tone::Muted, 18), Ui::text(Expr::path('state.product.packed_at')->format('date'), tone: Tone::Muted)]),
            Ui::text('Picked by hand and packed the same day.'),
        ], gap: Space::Md, pad: Space::Md);
    }

    public function footer(): ?Node
    {
        return Ui::button('Add to cart', icon: 'cart', disabled: Expr::path('state.product.stock')->isEmpty())->onTap(
            Action::append('shared.cart', ['name' => '{{state.product.name}}', 'price' => '{{state.product.price}}', 'qty' => 1]),
            Action::toast('Added', Tone::Success),
            Action::back(),
        );
    }
}

class CartPage extends Page
{
    public function name(): string
    {
        return 'cart';
    }

    public function title(): string
    {
        return 'Cart';
    }

    public function state(): array
    {
        return ['customer' => ['name' => '', 'phone' => '', 'day' => null], 'sending' => false, 'order' => null];
    }

    public function body(): Node
    {
        $hasItems = Expr::path('shared.cart')->isNotEmpty();

        return Ui::column([
            Ui::empty('Your cart is empty', 'Add some tea first.', 'cart')->when(Expr::path('shared.cart')->isEmpty()),
            Ui::each(Expr::path('shared.cart'), Ui::row([
                Ui::text('{{item.name}}')->grow(),
                Ui::field('shared.cart.{{index}}.qty', 'Qty', keyboard: 'number', rules: ['required', 'number', 'min:1']),
                Ui::button('Remove', kind: 'text', tone: Tone::Danger)->onTap(Action::remove('shared.cart')),
            ])),
            Ui::column([
                Ui::text('Delivery', TextStyle::Title),
                Ui::field('state.customer.name', 'Name', rules: ['required']),
                Ui::field('state.customer.phone', 'Mobile', keyboard: 'phone', rules: ['required']),
                Ui::date('state.customer.day', 'Day', ['required'], min: '2026-01-01'),
                Ui::button('Place order', loading: Expr::path('state.sending'))->onTap(
                    Action::post('api/orders', ['customer' => '{{state.customer}}', 'lines' => '{{shared.cart}}'])
                        ->validate()->loading('state.sending')
                        ->then(Action::set('shared.cart', []), Action::toast('Order {{event.data.number}} is on its way', Tone::Success)),
                ),
            ], gap: Space::Md)->when($hasItems),
        ], gap: Space::Md, pad: Space::Md);
    }
}
