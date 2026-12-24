<?php

namespace Pixavel;

/** An HTTP answer, for whatever framework is in use to send. */
class Reply
{
    /** @param array<string, string> $headers */
    public function __construct(public readonly int $status, public readonly string $body = '', public readonly array $headers = []) {}
}
