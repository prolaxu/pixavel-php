<?php

namespace Pixavel\Laravel;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Broadcast;
use Pixavel\Pixavel;

class PageController
{
    public function __construct(private readonly Pixavel $pixavel) {}

    public function manifest(Request $request): Response
    {
        return $this->send($request, 'manifest');
    }

    public function page(Request $request, string $name): Response
    {
        return $this->send($request, "pages/{$name}");
    }

    /** Whether this person may hear of a private topic, which is for routes/channels.php to say. */
    public function listen(Request $request): mixed
    {
        $user = $request->user(config('pixavel.guard'));
        $request->setUserResolver(fn () => $user);

        return Broadcast::auth($request);
    }

    private function send(Request $request, string $path): Response
    {
        $reply = $this->pixavel->handle(
            $path,
            $request->headers->get('If-None-Match'),
            $request->user(config('pixavel.guard')),
            $request->bearerToken() !== null,
        );

        return new Response($reply->body, $reply->status, $reply->headers);
    }
}
