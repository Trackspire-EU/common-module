<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\User;

use Fig\Http\Message\StatusCodeInterface;
use Trackspire\CommonModule\Exception\ValidationException;

/** Name the account holder wants to be shown with, instead of the email address */
final class UserName
{
    /** Matches the `users.name` column */
    private const int MAX_LENGTH = 100;

    private function __construct(
        private readonly string $name,
    ) {
    }

    /** @return self|null Null for an empty name, which means "no name" */
    public static function fromInput(string $name): ?self
    {
        // Control characters would break the layout of mails and lists.
        $name = trim((string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $name));
        if ($name === '') {
            return null;
        }

        if (mb_strlen($name) > self::MAX_LENGTH) {
            throw new ValidationException(
                'Name must be at most ' . self::MAX_LENGTH . ' characters long',
                StatusCodeInterface::STATUS_BAD_REQUEST,
            );
        }

        return new self($name);
    }

    public static function fromDatabase(string $name): self
    {
        return new self($name);
    }

    public function asString(): string
    {
        return $this->name;
    }
}
