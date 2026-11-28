<?php

declare(strict_types=1);

namespace App\Support\Http;

/**
 * The server answered, but with more than the size limit. For a reachability check that
 * still means it's up.
 */
final class ResponseTooLargeException extends FetchFailedException
{
    public function __construct()
    {
        parent::__construct('The response is too large.');
    }
}
