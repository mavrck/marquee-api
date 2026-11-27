<?php

declare(strict_types=1);

namespace App\Services\Feeds;

use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * The URL couldn't be used as a news feed. The message is safe to show to the user.
 */
final class FeedLookupException extends RuntimeException
{
    /**
     * The same message as a validation error on a form field.
     */
    public function toValidationException(string $field): ValidationException
    {
        return ValidationException::withMessages([$field => $this->getMessage()]);
    }
}
