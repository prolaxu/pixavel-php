<?php

namespace Pixavel\Laravel\Commands;

use Illuminate\Console\Command;
use Pixavel\Pixavel;

class TellChanged extends Command
{
    protected $signature = 'pixavel:changed {topics?* : What has changed. Without any, the pages themselves}';

    protected $description = 'Tell open apps to load again, as the last step of a deploy';

    public function handle(Pixavel $pixavel): int
    {
        $pixavel->changed(...array_values((array) $this->argument('topics')));
        $this->components->info('Open apps have been told.');

        return self::SUCCESS;
    }
}
