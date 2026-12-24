<?php

/*
 * A whole app with people who sign in, without any framework. Start it with
 *
 *   php -S 0.0.0.0:8000 examples/store/index.php
 *
 * and open it with the example app in pixavel-dart/kit. Sign in with asha@example.com and
 * the password "mountains".
 */

require __DIR__.'/../../vendor/autoload.php';
require __DIR__.'/pages.php';

use Pixavel\App;
use Pixavel\Pixavel;

$path = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$user = person($_SERVER['HTTP_AUTHORIZATION'] ?? '');

if (str_starts_with($path, 'api/pixavel/')) {
    $pixavel = (new Pixavel)
        ->register(LoginPage::class, HomePage::class, OrdersPage::class, OrderPage::class, AccountPage::class)
        ->shared(['me' => null], keep: ['me'])
        ->app(App::make('Tea Store', home: 'home')
            ->tab('home', 'Home', 'home')
            ->tab('orders', 'Orders', 'list')
            ->tab('account', 'Me', 'user')
            ->login('login')
            ->theme('#0F766E'));

    $reply = $pixavel->handle(substr($path, 12), $_SERVER['HTTP_IF_NONE_MATCH'] ?? null, $user, isset($_SERVER['HTTP_AUTHORIZATION']));
    http_response_code($reply->status);
    foreach ($reply->headers as $name => $value) {
        header("{$name}: {$value}");
    }
    echo $reply->body;

    return;
}

$body = (array) json_decode((string) file_get_contents('php://input'), true);
[$status, $answer] = match (true) {
    $path === 'api/login' => login($body),
    $path === 'api/refresh' => refreshed((string) ($body['refresh_token'] ?? '')),
    $user === null => [401, ['message' => 'Please sign in.']],
    $path === 'api/logout' => [200, ['data' => true]],
    $path === 'api/home' => [200, ['data' => home()]],
    $path === 'api/orders' => found($_GET),
    (bool) preg_match('#^api/orders/(\d+)$#', $path, $m) && isset(orders()[$m[1] - 1]) => [200, ['data' => orders()[$m[1] - 1]]],
    $path === 'api/files' => stored($_FILES['file'] ?? null),
    $path === 'api/me' => [200, ['data' => [...$user, 'photo' => $body['photo'] ?? null]]],
    default => [404, ['message' => 'Not found.']],
};
http_response_code($status);
header('Content-Type: application/json');
echo json_encode($answer);

/* A real app keeps hashed passwords and random tokens in its database. */

function people(): array
{
    return ['asha@example.com' => ['id' => 1, 'name' => 'Asha', 'email' => 'asha@example.com']];
}

/** `kind.email.until.signature`, so that this example needs no database. */
function token(string $kind, string $email, int $seconds): string
{
    $text = $kind.'.'.bin2hex($email).'.'.(time() + $seconds);

    return $text.'.'.hash_hmac('sha256', $text, getenv('STORE_KEY') ?: 'only for this example');
}

function holder(string $kind, string $token): ?array
{
    [$is, $email, $until, $signature] = array_pad(explode('.', $token), 4, '');
    $expected = hash_hmac('sha256', "{$is}.{$email}.{$until}", getenv('STORE_KEY') ?: 'only for this example');
    if ($is !== $kind || ! hash_equals($expected, $signature) || (int) $until < time()) {
        return null;
    }

    return people()[(string) hex2bin($email)] ?? null;
}

function person(string $header): ?array
{
    return str_starts_with($header, 'Bearer ') ? holder('access', substr($header, 7)) : null;
}

/** A short life for the token that every request carries, and a long one for the other. */
function tokens(array $person): array
{
    return [
        'token' => token('access', $person['email'], (int) (getenv('STORE_SECONDS') ?: 900)),
        'refresh_token' => token('refresh', $person['email'], 30 * 86400),
    ];
}

function refreshed(string $token): array
{
    $person = holder('refresh', $token);

    return $person === null ? [401, ['message' => 'Please sign in.']] : [200, tokens($person)];
}

function login(array $body): array
{
    $person = people()[$body['email'] ?? ''] ?? null;
    if ($person === null || ($body['password'] ?? '') !== 'mountains') {
        return [422, ['message' => 'Check the form.', 'errors' => ['password' => ['The email or the password is wrong.']]]];
    }

    return [200, [...tokens($person), 'user' => $person]];
}

function orders(): array
{
    return array_map(fn (int $i) => [
        'id' => $i,
        'customer' => ['Bina', 'Chandra', 'Dolma', 'Eshan', 'Farida'][$i % 5]." {$i}",
        'total' => 300 + $i * 137 % 4000,
        'status' => ['new', 'packed', 'sent', 'back'][$i * 7 % 4],
        'at' => '2026-12-'.str_pad((string) (1 + $i % 24), 2, '0', STR_PAD_LEFT),
    ], range(1, 120));
}

function found(array $query): array
{
    $rows = array_values(array_filter(orders(), fn ($o) => stripos($o['customer'], $query['search'] ?? '') !== false));
    $field = ltrim($query['sort'] ?? '-id', '-');
    if (isset($rows[0][$field])) {
        usort($rows, fn ($a, $b) => ($a[$field] <=> $b[$field]) * (str_starts_with($query['sort'] ?? '-id', '-') ? -1 : 1));
    }
    [$page, $size] = [max(1, (int) ($query['page'] ?? 1)), max(1, (int) ($query['per_page'] ?? 20))];

    return [200, ['data' => array_slice($rows, ($page - 1) * $size, $size), 'meta' => ['last_page' => max(1, (int) ceil(count($rows) / $size))]]];
}

function home(): array
{
    return [
        'news' => [['title' => 'First flush is here', 'text' => 'Picked in Ilam last week'], ['title' => 'New boxes', 'text' => 'Half the plastic of the old ones']],
        'days' => array_map(fn ($day, $i) => ['day' => $day, 'sales' => [12, 18, 9, 22, 31, 40, 27][$i] * 1000], ['Fri', 'Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu'], range(0, 6)),
        'teas' => [['name' => 'Ilam Gold', 'sold' => 410], ['name' => 'Masala', 'sold' => 280], ['name' => 'Green Leaf', 'sold' => 130]],
    ];
}

function stored(?array $file): array
{
    if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
        return [422, ['message' => 'Send a file.', 'errors' => ['file' => ['The file did not arrive.']]]];
    }
    if ($file['size'] > 2_000_000) {
        return [422, ['message' => 'Too big.', 'errors' => ['file' => ['A photo may have 2 MB.']]]];
    }

    // A real app moves it to its storage here.
    return [201, ['data' => ['id' => substr(md5($file['name']), 0, 8), 'size' => $file['size']]]];
}
