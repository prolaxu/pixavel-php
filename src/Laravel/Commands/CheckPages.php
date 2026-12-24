<?php

namespace Pixavel\Laravel\Commands;

use Illuminate\Console\Command;
use Pixavel\Pixavel;

/** Run it in CI or before a deploy: a mistake in a page then never reaches a phone. */
class CheckPages extends Command
{
    protected $signature = 'pixavel:check';

    protected $description = 'Build every Pixavel page and report the ones that are wrong';

    public function handle(Pixavel $pixavel): int
    {
        $wrong = $pixavel->check();
        foreach ($wrong as $message) {
            $this->components->error($message);
        }
        if ($wrong === []) {
            $this->components->info(count($pixavel->pages()).' pages are fine.');
        }

        return $wrong === [] ? self::SUCCESS : self::FAILURE;
    }
}
