<?php

namespace Pixavel;

use Pixavel\Exceptions\PixavelException;
use Throwable;

/**
 * Your pages, and the two addresses the app reads them from.
 *
 *   $pixavel = new Pixavel();
 *   $pixavel->register(OffersPage::class);
 *   $reply = $pixavel->handle('pages/offers', $_SERVER['HTTP_IF_NONE_MATCH'] ?? null, $user);
 *
 * Nothing is cached here. A page is cheap to build, and a cache would only be a way to
 * serve yesterday's page after a deploy; the app does the caching, by hash.
 */
class Pixavel
{
    /** @var array<class-string<Page>, true> */
    private array $classes = [];

    /** @var array<string, Page>|null */
    private ?array $pages = null;

    private ?App $app = null;

    /** @var array<string, mixed> */
    private array $shared = [];

    /** @var list<string> */
    private array $keep = [];

    /** @var (callable(string): string)|null */
    private $translate = null;

    /** @var array<string, mixed>|null */
    private ?array $live = null;

    /** @var (callable(list<string>): void)|null */
    private $tell = null;

    /** The topic of the pages themselves, as opposed to what they show. */
    public const PAGES = '_pages';

    /** @var callable(class-string): object */
    private $make;

    /** @var callable(Throwable): void */
    private $report;

    /**
     * @param  (callable(class-string): object)|null  $make  How to build a page; a framework passes its container.
     * @param  (callable(Throwable): void)|null  $report  What to do about a page that cannot be built. It is
     *                                                    left out of the manifest, so that one mistake does not close the whole app. By default it is thrown.
     */
    public function __construct(?callable $make = null, ?callable $report = null)
    {
        $this->make = $make ?? fn (string $class) => new $class;
        $this->report = $report ?? fn (Throwable $e) => throw $e;
    }

    /**
     * Only the names are kept, so a request that is not for a page pays nothing.
     *
     * @param  class-string<Page>  ...$pages
     */
    public function register(string ...$pages): static
    {
        foreach ($pages as $class) {
            $this->classes[$class] = true;
        }
        $this->pages = null;

        return $this;
    }

    /** For a full app. Leave it out to show pages inside an app you already have. */
    public function app(App $app): static
    {
        $this->app = $app;

        return $this;
    }

    /**
     * State that every page sees as `shared.…` and that outlives them: a cart, the person
     * signed in. The Flutter side reads and writes it too, through `client.shared`.
     *
     * @param  array<string, mixed>  $state  Each name with its first value.
     * @param  list<string>  $keep  Names also kept on the phone between runs. Never a token or password:
     *                              this storage is not a safe.
     */
    public function shared(array $state, array $keep = []): static
    {
        if ($unknown = array_diff($keep, array_keys($state))) {
            throw new PixavelException('shared() cannot keep what it does not have: '.implode(', ', $unknown).'.');
        }
        [$this->shared, $this->keep] = [$state, $keep];

        return $this;
    }

    /**
     * Puts the words of pages, and the app's own, into the language of whoever asks. It is
     * given each text as it was written, with its `{{…}}`. Laravel does this for you, from
     * `lang/ne.json`.
     *
     * @param  callable(string): string  $translate
     */
    public function translate(callable $translate): static
    {
        $this->translate = $translate;

        return $this;
    }

    /** @return list<string> Every text there is to translate. */
    public function texts(): array
    {
        $found = array_fill_keys(Texts::OF_APP, true);
        Texts::with(function (string $text) use (&$found) {
            $found[$text] = true;

            return $text;
        }, function () {
            $this->app?->toArray();
            array_map($this->build(...), $this->pages());
        });

        return array_map(strval(...), array_keys($found));
    }

    /**
     * Tells open apps right away when something has changed. Laravel does this for you.
     *
     * @param  array<string, mixed>  $live  How the app hears it, as `PixavelHost.listen` in the app expects.
     *                                      Everybody can read this, so it is no place for a secret.
     * @param  callable(list<string>): void  $tell  Sends the topics out.
     */
    public function live(array $live, callable $tell): static
    {
        [$this->live, $this->tell] = [$live, $tell];

        return $this;
    }

    /**
     * Pages that listen to one of these topics load again, on every phone that shows one:
     *
     *   Pixavel::changed('orders', "orders.{$order->id}");
     *
     * Only the names go out. Each app then asks your API, which decides who may see what.
     * Without a topic, it is the pages themselves that have changed, as after a deploy.
     */
    public function changed(string ...$topics): void
    {
        array_walk($topics, self::checkTopic(...));
        if ($this->tell !== null) {
            ($this->tell)(array_values(array_unique($topics)) ?: [self::PAGES]);
        }
    }

    /** @internal */
    public static function checkTopic(string $topic): void
    {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$/', $topic) !== 1) {
            throw new PixavelException("`{$topic}` cannot be a topic: use letters, digits, dots and dashes, like `orders.7`.");
        }
    }

    /** @return array<string, Page> */
    public function pages(): array
    {
        if ($this->pages !== null) {
            return $this->pages;
        }

        $pages = [];
        foreach (array_keys($this->classes) as $class) {
            $page = ($this->make)($class);
            if (! $page instanceof Page) {
                throw new PixavelException("{$class} is not a ".Page::class.'.');
            }
            if (isset($pages[$page->name()])) {
                throw new PixavelException("Two pages are called `{$page->name()}`: ".$pages[$page->name()]::class." and {$class}.");
            }
            $pages[$page->name()] = $page;
        }

        return $this->pages = $pages;
    }

    /**
     * What this user may open, with a hash of each page. The app compares the hashes with
     * what it holds and fetches only what changed.
     */
    public function manifest(mixed $user = null): string
    {
        return Texts::with($this->translate, fn () => $this->describe($user));
    }

    private function describe(mixed $user): string
    {
        $hashes = [];
        foreach ($this->pages() as $name => $page) {
            try {
                if ($this->isOpen($page, $user)) {
                    $hashes[$name] = self::hash($this->build($page));
                }
            } catch (Throwable $e) {
                ($this->report)($e);
            }
        }

        $this->checkApp();

        return self::json(array_filter([
            'schema' => Page::SCHEMA,
            'app' => $this->app?->toArray(array_map(strval(...), array_keys($hashes)), $this->isGuest($user)),
            'shared' => $this->shared ? array_filter(['state' => $this->shared, 'keep' => $this->keep]) : null,
            'live' => $this->live,
            'words' => Texts::ofApp(),
            'pages' => (object) $hashes,
        ]));
    }

    /** The page's JSON, or null when there is none for this user. */
    public function page(string $name, mixed $user = null): ?string
    {
        $page = $this->pages()[$name] ?? null;

        return $page && $this->isOpen($page, $user) ? Texts::with($this->translate, fn () => $this->build($page)) : null;
    }

    /** An app that opens on nothing is of no use to anybody, so this is never let through. */
    private function checkApp(): void
    {
        foreach ($this->app?->pages() ?? [] as $name) {
            if (! isset($this->pages()[$name])) {
                throw new PixavelException("The app opens `{$name}`, but no page has that name.");
            }
        }
        $login = $this->app?->loginPage();
        if ($login !== null && ! $this->pages()[$login]->guest()) {
            throw new PixavelException("Nobody could sign in: the page `{$login}` needs guest() to say true.");
        }
    }

    /** Somebody who has not signed in, in an app that wants that. */
    private function isGuest(mixed $user): bool
    {
        return $user === null && $this->app?->loginPage() !== null;
    }

    private function isOpen(Page $page, mixed $user): bool
    {
        return $this->isGuest($user) ? $page->guest() : $page->authorize($user);
    }

    /**
     * @param  string  $path  `manifest` or `pages/{name}`
     * @param  bool  $sentToken  Whether the request came with a token at all. One that says nothing
     *                           about who asks has run out, and the app only renews it, or asks
     *                           the person to sign in again, when it is told so.
     */
    public function handle(string $path, ?string $ifNoneMatch = null, mixed $user = null, bool $sentToken = false): Reply
    {
        if ($sentToken && $this->isGuest($user)) {
            return new Reply(401, '{"message":"Please sign in again."}', ['Content-Type' => 'application/json']);
        }

        $json = match (true) {
            $path === 'manifest' => $this->manifest($user),
            str_starts_with($path, 'pages/') => $this->page(substr($path, 6), $user),
            default => null,
        };

        // The same answer for a page that is missing and one that is not theirs.
        if ($json === null) {
            return new Reply(404, '{"message":"This page is not available."}', ['Content-Type' => 'application/json']);
        }

        $etag = '"'.self::hash($json).'"';
        $headers = ['Content-Type' => 'application/json', 'ETag' => $etag, 'Cache-Control' => 'private, no-cache'];
        // A proxy that compresses turns "x" into W/"x"; it is still the same page.
        $known = array_map(fn (string $tag) => preg_replace('#^W/#', '', trim($tag)), explode(',', $ifNoneMatch ?? ''));

        return in_array($etag, $known, true) ? new Reply(304, '', $headers) : new Reply(200, $json, $headers);
    }

    /**
     * Builds every page, whoever may see it, and the app. For a test or a deploy step.
     *
     * @return array<string, string> Page name, or `(app)`, to what is wrong with it.
     */
    public function check(): array
    {
        $wrong = [];
        foreach ($this->pages() as $name => $page) {
            try {
                $this->build($page);
            } catch (Throwable $e) {
                $wrong[$name] = $e->getMessage();
            }
        }

        try {
            $this->checkApp();
        } catch (Throwable $e) {
            $wrong['(app)'] = $e->getMessage();
        }

        return $wrong;
    }

    private function build(Page $page): string
    {
        return self::json($page->toArray(array_map(strval(...), array_keys($this->shared))));
    }

    private static function hash(string $json): string
    {
        return hash('xxh128', $json);
    }

    /** @param array<string, mixed> $value */
    private static function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
