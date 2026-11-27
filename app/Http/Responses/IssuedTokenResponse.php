<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Models\Device;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

/**
 * A device and its newly issued API token, as JSON for the web UI's token dialog. The
 * token is only ever in this response; it's never put in the session.
 */
final readonly class IssuedTokenResponse implements Responsable
{
    public function __construct(
        private Device $device,
        private string $token,
        private int $status = 200,
    ) {}

    public function toResponse($request): JsonResponse
    {
        return new JsonResponse([
            'device' => ['id' => $this->device->sqid, 'name' => $this->device->name],
            'token' => $this->token,
        ], $this->status);
    }
}
