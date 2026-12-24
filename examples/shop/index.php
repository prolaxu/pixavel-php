<?php

/*
 * A small shop without any framework. Start it with
 *
 *   php -S 0.0.0.0:8000 examples/shop/index.php
 *
 * and open it with the example app in pixavel-dart. Its data lasts for one request.
 */

require __DIR__.'/../../vendor/autoload.php';
require __DIR__.'/pages.php';

use Pixavel\App;
use Pixavel\Pixavel;

$path = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

if (str_starts_with($path, 'api/pixavel/')) {
    $pixavel = (new Pixavel)
        ->register(ProductsPage::class, ProductPage::class, CartPage::class)
        ->shared(['cart' => []], keep: ['cart'])
        ->app(App::make('Tea Shop', home: 'products')
            ->tab('products', 'Shop', 'home')
            ->tab('cart', 'Cart', 'cart')
            ->theme('#0F766E'));

    $reply = $pixavel->handle(substr($path, 12), $_SERVER['HTTP_IF_NONE_MATCH'] ?? null);
    http_response_code($reply->status);
    foreach ($reply->headers as $name => $value) {
        header("{$name}: {$value}");
    }
    echo $reply->body;

    return;
}

$products = array_map(fn (int $i) => [
    'id' => $i,
    'name' => ['Ilam Gold', 'Masala', 'Green Leaf', 'White Peony', 'Silver Tips'][$i % 5]." No. {$i}",
    'price' => 250 + $i * 15,
    'stock' => $i % 4,
    'packed_at' => '2026-12-'.str_pad((string) (1 + $i % 24), 2, '0', STR_PAD_LEFT),
], range(1, 45));

[$status, $answer] = match (true) {
    $path === 'api/products' => products($products),
    (bool) preg_match('#^api/products/(\d+)$#', $path, $m) => isset($products[$m[1] - 1]) ? [200, ['data' => $products[$m[1] - 1]]] : [404, ['message' => 'No such tea.']],
    $path === 'api/orders' => order((array) json_decode((string) file_get_contents('php://input'), true)),
    default => [404, ['message' => 'Not found.']],
};
http_response_code($status);
header('Content-Type: application/json');
echo json_encode($answer);

function products(array $all): array
{
    $found = array_values(array_filter($all, fn ($p) => stripos($p['name'], $_GET['search'] ?? '') !== false));
    [$page, $size] = [max(1, (int) ($_GET['page'] ?? 1)), max(1, (int) ($_GET['per_page'] ?? 20))];

    return [200, ['data' => array_slice($found, ($page - 1) * $size, $size), 'meta' => ['last_page' => (int) ceil(count($found) / $size)]]];
}

function order(array $order): array
{
    if (! preg_match('/^9\d{9}$/', (string) ($order['customer']['phone'] ?? ''))) {
        return [422, ['message' => 'Check the form.', 'errors' => ['customer.phone' => ['Enter a 10 digit mobile number.']]]];
    }

    return [201, ['data' => ['number' => 'T-'.random_int(1000, 9999)]]];
}
