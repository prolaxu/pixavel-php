<?php

namespace Pixavel;

use Pixavel\Exceptions\PixavelException;

/**
 * What a whole app needs around its pages. An existing Flutter app that shows a page or
 * two has all of this already and leaves it out.
 */
class App
{
    /** @var list<array{page: string, label: string, icon: string}> */
    private array $tabs = [];

    private ?string $color = null;

    private string $mode = 'system';

    private ?string $login = null;

    final protected function __construct(private readonly string $title, private readonly string $home) {}

    /** @param string $home The page that opens first. */
    public static function make(string $title, string $home): static
    {
        return new static($title, $home);
    }

    public function tab(string $page, string $label, string $icon): static
    {
        $this->tabs[] = compact('page', 'label', 'icon');

        return $this;
    }

    /**
     * The page a person without an account sees, and the start of every other one with
     * `guest()`: registering, a forgotten password. No other page is given to them.
     *
     * The address of the pages must then be open to guests and still know who asks; for
     * Laravel, see `guard` in config/pixavel.php.
     */
    public function login(string $page): static
    {
        $this->login = $page;

        return $this;
    }

    public function loginPage(): ?string
    {
        return $this->login;
    }

    /** One brand colour; the rest of the palette follows from it. @param string $mode system, light or dark */
    public function theme(string $color, string $mode = 'system'): static
    {
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $color) || ! in_array($mode, ['system', 'light', 'dark'], true)) {
            throw new PixavelException("theme() takes a colour like `#0F766E` and system, light or dark; got `{$color}`, `{$mode}`.");
        }
        [$this->color, $this->mode] = [$color, $mode];

        return $this;
    }

    /**
     * @param  bool  $isGuest  Nobody has signed in, and this app wants that.
     * @param  list<string>|null  $open  The pages this user may open; a tab for any other is left out.
     * @return array<string, mixed>
     */
    public function toArray(?array $open = null, bool $isGuest = false): array
    {
        if (count($this->tabs) === 1 || ($this->tabs && ! in_array($this->home, array_column($this->tabs, 'page'), true))) {
            throw new PixavelException("Tabs come in twos or more, and the home page `{$this->home}` has to be one of them.");
        }

        $theme = $this->color === null ? null : ['color' => $this->color, 'mode' => $this->mode];
        if ($isGuest) {
            return array_filter(['title' => Texts::one($this->title), 'home' => $this->login, 'theme' => $theme]);
        }

        $tabs = array_values(array_filter($this->tabs, fn ($tab) => $open === null || in_array($tab['page'], $open, true)));
        $home = $tabs === [] || in_array($this->home, array_column($tabs, 'page'), true) ? $this->home : $tabs[0]['page'];

        return array_filter([
            'title' => Texts::one($this->title),
            'home' => $home,
            'tabs' => count($tabs) > 1 ? array_map(Texts::in(...), $tabs) : null,
            'theme' => $theme,
        ]);
    }

    /** @return list<string> */
    public function pages(): array
    {
        return [$this->home, ...array_column($this->tabs, 'page'), ...array_filter([$this->login])];
    }
}
