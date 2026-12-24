<?php

/**
 * Makes the documentation in docs/site from docs/pages. Every example with a `picture` is
 * run and checked, so one that no longer works stops the build.
 *
 *   php docs/build.php
 *
 * The pictures are drawn by tool/pictures in pixavel-dart, from docs/site/examples.json.
 */

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Node as Block;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use Pixavel\Page;
use Pixavel\Pixavel;

require __DIR__.'/../vendor/autoload.php';

const USES = 'use Pixavel\{Action, App, Expr, Node, Page, Pixavel, Ui}; use Pixavel\Enums\{Space, TextStyle, Tone};';

/** What a block runs to: a page of the class in it, or one with the pieces in it. */
function run(string $code, int $n, array $given): array
{
    $space = "Docs\\Example{$n}";
    if (preg_match('/^class (\w+) extends Page/m', $code, $class)) {
        eval("namespace {$space}; ".USES." {$code}");
        $page = "{$space}\\{$class[1]}";
    } else {
        $load = isset($given['data']) ? "public string \$load = 'api/example';" : '';
        $state = var_export($given['state'] ?? [], true);
        eval("namespace {$space}; ".USES." class Example extends Page { {$load} public function state(): array { return {$state}; } public function body(): array { return [{$code}]; } }");
        $page = "{$space}\\Example";
    }
    $pixavel = (new Pixavel)->register($page)->shared($given['shared'] ?? []);
    $wrong = $pixavel->check();
    if ($wrong !== []) {
        throw new RuntimeException(implode("\n", array_map(fn ($w) => is_string($w) ? $w : json_encode($w), $wrong)));
    }

    return ['isPage' => isset($class[1]), 'page' => (new $page)->toArray(array_keys($given['shared'] ?? []))];
}

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE);
}

/** Colours for PHP come from PHP itself; the others get by with comments and strings. */
function colour(string $code, string $language): string
{
    if ($language !== 'php') {
        $comment = $language === 'dart' ? '//[^\n]*' : ($language === 'sh' ? '(?<=^|\s)#[^\n]*' : '(?!)');

        return preg_replace_callback("~({$comment})|(\"(?:\\\\.|[^\"\\\\\n])*\"|'(?:\\\\.|[^'\\\\\n])*')|([^\"'/#]+|.)~sm", fn ($m) => match (true) {
            ($m[1] ?? '') !== '' => '<i>'.escape($m[1]).'</i>',
            ($m[2] ?? '') !== '' => '<q>'.escape($m[2]).'</q>',
            default => escape($m[3]),
        }, $code);
    }
    $html = '';
    foreach (array_slice(PhpToken::tokenize("<?php\n".$code), 1) as $token) {
        $text = escape($token->text);
        $html .= match (true) {
            $token->is([T_COMMENT, T_DOC_COMMENT]) => "<i>{$text}</i>",
            $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]) => "<q>{$text}</q>",
            $token->is([T_CLASS, T_EXTENDS, T_PUBLIC, T_FUNCTION, T_FN, T_RETURN, T_NEW, T_USE, T_THROW, T_IF, T_ARRAY, T_STATIC]) => "<b>{$text}</b>",
            default => $text,
        };
    }

    return $html;
}

set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

$site = __DIR__.'/site';
is_dir($site) || mkdir($site);
$examples = $pages = $found = [];
$n = 0;

foreach (glob(__DIR__.'/pages/*.md') as $file) {
    $markdown = file_get_contents($file);
    $slug = preg_replace('/^\d+-/', '', basename($file, '.md'));
    $slug = $slug === 'start' ? 'index' : $slug;
    preg_match('/^# (.+)$/m', $markdown, $title);

    // What an example is given, which readers do not need to see.
    $given = [];
    $markdown = preg_replace_callback('/^```json for=(\S+)\n(.*?)^```\n/sm', function ($m) use (&$given) {
        $given[$m[1]] = json_decode($m[2], true, flags: JSON_THROW_ON_ERROR);

        return '';
    }, $markdown);

    $environment = new Environment;
    $environment->addExtension(new CommonMarkCoreExtension);
    $environment->addExtension(new TableExtension);
    $environment->addRenderer(FencedCode::class, new class($given, $examples, $n, basename($file)) implements NodeRendererInterface
    {
        public function __construct(private array $given, private array &$examples, private int &$n, private string $file) {}

        public function render(Block $node, ChildNodeRendererInterface $childRenderer): string
        {
            $words = $node->getInfoWords();
            $code = rtrim($node->getLiteral());
            $html = '<pre tabindex="0"><code>'.colour($code, $words[0]).'</code></pre>';
            parse_str(implode('&', array_slice($words, 1)), $said);
            if (! isset($said['picture'])) {
                return $html;
            }
            $name = $said['picture'];
            $given = $this->given[$name] ?? [];
            if (isset($this->examples[$name])) {
                throw new RuntimeException("{$this->file}: there are two examples called {$name}.");
            }
            try {
                $this->examples[$name] = [...array_diff_key($given, ['state' => 1, 'data' => 1]), ...isset($given['data']) ? ['api' => ['api/example' => $given['data']]] : [], ...array_intersect_key($said, ['tap' => 1]), ...run($code, ++$this->n, $given)];
            } catch (Throwable $e) {
                throw new RuntimeException("{$this->file}, {$name}: {$e->getMessage()}", previous: $e);
            }
            [$width, $height] = @getimagesize(__DIR__."/pictures/{$name}.png") ?: [0, 0];
            $picture = $width === 0 ? '' : '<img src="pictures/'.$name.'.png" width="'.intdiv($width, 2).'" height="'.intdiv($height, 2).'" loading="lazy" alt="What this looks like in the app">';

            return '<div class="'.($width > 800 ? 'example wide' : 'example').'">'.$html.$picture.'</div>';
        }
    });
    $environment->addRenderer(Heading::class, new class($slug, $title[1], $found) implements NodeRendererInterface
    {
        public function __construct(private string $slug, private string $page, private array &$found) {}

        public function render(Block $node, ChildNodeRendererInterface $childRenderer): string
        {
            $text = '';
            foreach ($node->iterator() as $part) {
                $text .= $part instanceof StringContainerInterface ? $part->getLiteral() : '';
            }
            $level = $node->getLevel();
            $id = $level === 1 ? '' : trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $text)), '-');
            $this->found[] = [$level === 1 ? $text : "{$this->page}: {$text}", $this->slug.'.html'.($id === '' ? '' : "#{$id}")];
            $inner = $childRenderer->renderNodes($node->children());

            return $level === 1 ? "<h1>{$inner}</h1>" : "<h{$level} id=\"{$id}\"><a href=\"#{$id}\">{$inner}</a></h{$level}>";
        }
    });
    $html = (string) (new MarkdownConverter($environment))->convert($markdown);
    // A wide table scrolls by itself, and not the page.
    $html = str_replace(['<table>', '</table>'], ['<div class="table"><table>', '</table></div>'], $html);
    $pages[$slug] = [$title[1], $html];
}

// A link to a page or heading that is not there.
$ids = array_column($found, 1);
foreach ($pages as $slug => [, $html]) {
    preg_match_all('/href="([a-z]+\.html(?:#[\w-]+)?)"/', $html, $links);
    foreach (array_diff($links[1], $ids) as $missing) {
        throw new RuntimeException("{$slug}: there is no {$missing}.");
    }
}

$slugs = array_keys($pages);
foreach ($slugs as $i => $slug) {
    [$title, $html] = $pages[$slug];
    $menu = implode('', array_map(fn ($s) => '<a href="'.$s.'.html"'.($s === $slug ? ' aria-current="page"' : '').'>'.escape($pages[$s][0]).'</a>', $slugs));
    $next = isset($slugs[$i + 1]) ? '<a class="next" href="'.$slugs[$i + 1].'.html">Next: '.escape($pages[$slugs[$i + 1]][0]).'</a>' : '';
    $page = strtr(file_get_contents(__DIR__.'/layout.html'), [
        '{title}' => $slug === 'index' ? 'Pixavel: Flutter pages from PHP' : escape($title).' · Pixavel',
        '{menu}' => $menu, '{body}' => $html, '{next}' => $next,
        '{found}' => json_encode($found, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    file_put_contents("{$site}/{$slug}.html", $page);
}
file_put_contents("{$site}/examples.json", json_encode($examples, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
copy(__DIR__.'/style.css', "{$site}/style.css");
is_dir("{$site}/pictures") || mkdir("{$site}/pictures");
foreach (glob(__DIR__.'/pictures/*.png') as $picture) {
    copy($picture, "{$site}/pictures/".basename($picture));
}
$without = array_filter(array_keys($examples), fn ($name) => ! is_file(__DIR__."/pictures/{$name}.png"));
echo count($pages).' pages, '.count($examples).' examples. '.($without === [] ? '' : 'Without a picture: '.implode(', ', $without)).PHP_EOL;
