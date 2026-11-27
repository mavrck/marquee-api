<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Http\HostResolver;

/**
 * DNS for tests: every host resolves to a public address unless a test says otherwise.
 */
final class FakeHostResolver implements HostResolver
{
    public const string PUBLIC_IP = '93.184.215.14';

    /**
     * @param  array<string, list<string>>  $hosts
     */
    public function __construct(
        public array $hosts = [],
    ) {}

    public function resolve(string $host): array
    {
        return $this->hosts[$host] ?? [self::PUBLIC_IP];
    }
}
