<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\User;

use DateTimeImmutable;
use Trackspire\CommonModule\Value\UtcDate;

class User
{
    private function __construct(
        private readonly UserId $userId,
        private UserEmail $email,
        private ?UserPassword $password,
        private bool $isActive,
        private ?DateTimeImmutable $lastActive,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?DateTimeImmutable $updatedAt,
        private ?DateTimeImmutable $emailVerifiedAt,
        private ?UserName $name = null,
    ) {
    }

    public static function create(
        string $email,
        string $password,
        bool $isActive = true,
    ): self {
        return new self(
            UserId::fromRandom(),
            UserEmail::from($email),
            UserPassword::fromPlain($password),
            $isActive,
            null,
            UtcDate::now(),
            null,
            null,
        );
    }

    /**
     * @param bool $isEmailVerified True when the provider confirmed that the address belongs to the account holder
     */
    public static function createForOAuth(string $email, bool $isEmailVerified): self
    {
        $now = UtcDate::now();

        return new self(
            UserId::fromRandom(),
            UserEmail::from($email),
            null,
            true,
            null,
            $now,
            null,
            $isEmailVerified ? $now : null,
        );
    }

    public static function fromDatabase(array $row): self
    {
        $updatedAt = $row['updated_at'] === null ? null : new DateTimeImmutable($row['updated_at']);
        $lastActive = $row['last_active'] === null ? null : new DateTimeImmutable($row['last_active']);
        $password = $row['password'] !== null ? UserPassword::fromHash($row['password']) : null;
        $emailVerifiedAt = isset($row['email_verified_at']) ? new DateTimeImmutable($row['email_verified_at']) : null;
        $name = isset($row['name']) && $row['name'] !== '' ? UserName::fromDatabase($row['name']) : null;

        return new self(
            UserId::from($row['user_id']),
            UserEmail::from($row['email']),
            $password,
            (bool) $row['is_active'],
            $lastActive,
            new DateTimeImmutable($row['created_at']),
            $updatedAt,
            $emailVerifiedAt,
            $name,
        );
    }

    public function toArray(): array
    {
        return  [
            'userId' => $this->userId->asString(),
            'email' => $this->email->asString(),
            'name' => $this->name?->asString(),
            'isActive' => $this->isActive,
            'emailVerified' => $this->isEmailVerified(),
            'lastActive' => $this->lastActive?->format('Y-m-d H:i:s'),
            'createdAt' => $this->createdAt->format('Y-m-d H:i:s'),
            'updatedAt' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getEmail(): UserEmail
    {
        return $this->email;
    }

    public function getPassword(): ?UserPassword
    {
        return $this->password;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getLastActive(): ?DateTimeImmutable
    {
        return $this->lastActive;
    }

    public function getUserId(): ?UserId
    {
        return $this->userId;
    }

    public function setEmail(UserEmail $email): void
    {
        $this->email = $email;
    }

    public function setPassword(UserPassword $password): void
    {
        $this->password = $password;
    }

    public function getName(): ?UserName
    {
        return $this->name;
    }

    public function setName(?UserName $name): void
    {
        $this->name = $name;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function getEmailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function markEmailVerified(): void
    {
        $this->emailVerifiedAt ??= UtcDate::now();
    }

    /** Leaves the account without a password, it can then only be entered through a linked provider */
    public function removePassword(): void
    {
        $this->password = null;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function setLastActive(?DateTimeImmutable $lastActive): void
    {
        $this->lastActive = $lastActive;
    }
}
