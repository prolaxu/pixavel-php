<?php

namespace Pixavel\Laravel\Commands;

use Illuminate\Console\Command;
use Pixavel\Pixavel;

class WriteTexts extends Command
{
    protected $signature = 'pixavel:texts {language : Such as ne}';

    protected $description = 'Add the texts of all Pixavel pages to lang/{language}.json, for you to translate';

    public function handle(Pixavel $pixavel): int
    {
        $language = $this->argument('language');
        if (! is_string($language) || preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]+)*$/', $language) !== 1) {
            $this->components->error('That is not a language. Write it like ne or pt_BR.');

            return self::FAILURE;
        }
        $file = lang_path("{$language}.json");
        $known = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        if (! is_array($known)) {
            $this->components->error("{$file} is not JSON. Nothing was written.");

            return self::FAILURE;
        }

        // Yours stay as they are, and the new ones come after them.
        $new = array_values(array_filter($pixavel->texts(), fn (string $text) => ! isset($known[$text])));
        if ($new !== []) {
            is_dir(dirname($file)) || mkdir(dirname($file), 0755, true);
            file_put_contents($file, json_encode([...$known, ...array_combine($new, $new)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        }
        $this->components->info(count($new)." new texts in {$file}.");
        $this->components->bulletList($new);

        return self::SUCCESS;
    }
}
