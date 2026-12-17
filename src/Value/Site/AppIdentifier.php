<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\Site;

use Fig\Http\Message\StatusCodeInterface;
use Stringable;
use Trackspire\CommonModule\Exception\ValueException;

/**
 * iOS bundle ID or Android package name of an app, e.g. `com.example.app`. Android allows underscores, which is
 * why it is not a domain.
 */
class AppIdentifier implements Stringable
{
    /** Letters, digits, dots, underscores and hyphens, starting with a letter or digit, at most 253 characters */
    private const string PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,252}$/';

    private function __construct(
        private readonly string $identifier,
    ) {
    }

    public static function from(string $identifier): self
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            throw new ValueException('App identifier cannot be empty', StatusCodeInterface::STATUS_BAD_REQUEST);
        }

        if (preg_match(self::PATTERN, $identifier) !== 1) {
            throw new ValueException(
                sprintf("'%s' is not a valid app identifier", $identifier),
                StatusCodeInterface::STATUS_BAD_REQUEST,
            );
        }

        return new self($identifier);
    }

    public function asString(): string
    {
        return $this->identifier;
    }

    /** Store IDs are compared without regard to case, like the unique index in the database. */
    public function equals(string $identifier): bool
    {
        return strcasecmp($this->identifier, $identifier) === 0;
    }

    public function __toString(): string
    {
        return $this->identifier;
    }
}
