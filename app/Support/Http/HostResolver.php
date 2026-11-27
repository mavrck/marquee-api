<?php

declare(strict_types=1);

namespace App\Support\Http;

/**
 * Looks up the IP addresses for a host name. An interface so tests can stand in for DNS.
 */
interface HostResolver
{
    /**
     * @return list<string> IPv4 and IPv6 addresses; empty if the name doesn't resolve.
     */
    public function resolve(string $host): array;
}
