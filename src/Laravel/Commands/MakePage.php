<?php

namespace Pixavel\Laravel\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;

/** `php artisan make:pixavel-page Offers` writes app/Pixavel/OffersPage.php. */
class MakePage extends GeneratorCommand
{
    protected $name = 'make:pixavel-page';

    protected $description = 'Create a Pixavel page';

    protected $type = 'Page';

    protected function getStub(): string
    {
        return __DIR__.'/page.stub';
    }

    protected function getNameInput(): string
    {
        return Str::finish(parent::getNameInput(), 'Page');
    }

    /** @param string $rootNamespace */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Pixavel';
    }

    /** @param string $name */
    protected function buildClass($name): string
    {
        $words = Str::headline(Str::beforeLast(class_basename($name), 'Page'));

        return str_replace(['{{ page }}', '{{ title }}'], [Str::slug($words), $words], parent::buildClass($name));
    }
}
