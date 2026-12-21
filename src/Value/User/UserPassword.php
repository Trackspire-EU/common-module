<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\User;

use Fig\Http\Message\StatusCodeInterface;
use Trackspire\CommonModule\Exception\ValidationException;

class UserPassword
{
    private function __construct(
        private readonly string $password,
    ) {
    }

    public static function fromPlain(string $plainPassword): self
    {
        if (strlen($plainPassword) < 8) {
            throw new ValidationException(
                'Password must be at least 8 characters long',
                StatusCodeInterface::STATUS_BAD_REQUEST,
            );
        }

        if (strlen($plainPassword) > 64) {
            throw new ValidationException(
                'Password must be less than 64 characters long',
                StatusCodeInterface::STATUS_BAD_REQUEST,
            );
        }

        $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

        return new self($hashedPassword);
    }

    public static function fromHash(string $hashedPassword): self
    {
        return new self($hashedPassword);
    }

    public function verify(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->password);
    }

    /** True when the hash was made with older settings (e.g. a lower bcrypt cost) than new hashes get */
    public function needsRehash(): bool
    {
        return password_needs_rehash($this->password, PASSWORD_DEFAULT);
    }

    public function asString(): string
    {
        return $this->password;
    }
}
