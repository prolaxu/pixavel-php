<?php

namespace Pixavel\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Broadcast;
use Pixavel\Pixavel;

/**
 * Tells open apps what has changed, through the broadcasting that Laravel has already.
 *
 * @internal
 */
final class Live
{
    /** @param array<string, mixed> $forApp */
    private function __construct(private readonly array $forApp, private readonly bool $isPrivate) {}

    /** Null when the app cannot listen to what this Laravel broadcasts with. */
    public static function fromConfig(Repository $config): ?self
    {
        $to = $config->get('broadcasting.connections.'.$config->get('broadcasting.default'));
        if (! $config->get('pixavel.live.enabled') || ! in_array($to['driver'] ?? null, ['reverb', 'pusher'], true) || empty($to['key'])) {
            return null;
        }
        $own = array_filter((array) $config->get('pixavel.live'), fn ($v) => $v !== null && $v !== '');
        $options = $to['options'] ?? [];
        // With Pusher, `host` is where Laravel sends to, and apps listen somewhere else.
        $isPusher = $to['driver'] === 'pusher' && str_ends_with($options['host'] ?? '.pusher.com', '.pusher.com');
        $isSafe = ($own['scheme'] ?? $options['scheme'] ?? 'https') === 'https';
        $isPrivate = (bool) ($own['private'] ?? false);

        return new self([
            'key' => $to['key'],
            'host' => $own['host'] ?? ($isPusher ? 'ws-'.($options['cluster'] ?? 'mt1').'.pusher.com' : $options['host'] ?? ''),
            'port' => (int) ($own['port'] ?? ($isPusher ? null : $options['port'] ?? null) ?? ($isSafe ? 443 : 80)),
            'secure' => $isSafe,
            ...$isPrivate ? ['auth' => trim((string) $config->get('pixavel.prefix'), '/').'/listen'] : [],
        ], $isPrivate);
    }

    /** @return array<string, mixed> */
    public function forApp(): array
    {
        return $this->forApp;
    }

    /** @param list<string> $topics */
    public function tell(array $topics): void
    {
        $channels = array_map(fn (string $topic) => $this->channel($topic), $topics);
        // An order is saved, whether or not everybody hears of it.
        $send = fn () => rescue(function () use ($channels) {
            // As many as Pusher takes at once.
            foreach (array_chunk($channels, 100) as $some) {
                Broadcast::connection()->broadcast($some, 'changed');
            }
        });

        // Before the transaction is through, an app that asks would get the old data.
        app()->bound('db.transactions') ? app('db.transactions')->addCallback($send) : $send();
    }

    /** That there are new pages is known to all. */
    private function channel(string $topic): string
    {
        return ($this->isPrivate && $topic !== Pixavel::PAGES ? 'private-' : '')."pixavel.{$topic}";
    }
}
