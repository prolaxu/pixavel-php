<?php

namespace Pixavel\Laravel\Commands;

use Illuminate\Console\Command;

class Preview extends Command
{
    protected $signature = 'pixavel:preview {--port=8000 : Where to listen}';

    protected $description = 'Serve this app to the Pixavel Preview app on a phone in the same network';

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->components->error('This opens the app to everybody in your network, so it is only for APP_ENV=local.');

            return self::FAILURE;
        }
        $port = $this->option('port');
        $port = is_string($port) ? $port : '8000';
        $address = self::address();

        $this->components->info('Open Pixavel Preview on your phone and type');
        $this->line('    <options=bold>'.($address ?? '(the address of this computer)').":{$port}</>");
        $this->newLine();
        $this->line('  Pages change on the phone a second after you save them.');
        $this->line('  The app: https://github.com/prolaxu/pixavel-preview/releases');
        $this->newLine();

        return $this->call('serve', ['--host' => '0.0.0.0', '--port' => $port]);
    }

    /** The one this computer would use to go out. Nothing is sent for that. */
    private static function address(): ?string
    {
        $socket = @stream_socket_client('udp://192.0.2.1:9', timeout: 1);
        $name = $socket === false ? false : stream_socket_get_name($socket, false);

        return $name === false ? null : (string) preg_replace('/:\d+$/', '', $name);
    }
}
