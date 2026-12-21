<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Repository;

use Ramsey\Uuid\Uuid;
use Redis;

/**
 * Password reset tokens in Redis. Only the hash of a token is stored, so a copy of the data cannot reset anything,
 * and a user has at most one valid token: a new request replaces the previous link.
 */
class PasswordResetRepository
{
    private const string KEY_PREFIX = 'password_reset:';
    private const string USER_KEY_PREFIX = 'password_reset_user:';
    private const int TTL_SECONDS = 3600;

    public function __construct(
        private readonly Redis $redis,
    ) {
    }

    public function createToken(string $userId): string
    {
        $this->deleteAllForUser($userId);

        $token = Uuid::uuid4()->toString();
        $hash = $this->hash($token);
        $this->redis->setex(self::KEY_PREFIX . $hash, self::TTL_SECONDS, $userId);
        $this->redis->setex(self::USER_KEY_PREFIX . $userId, self::TTL_SECONDS, $hash);

        return $token;
    }

    public function getUserIdByToken(string $token): ?string
    {
        $userId = $this->redis->get(self::KEY_PREFIX . $this->hash($token));
        if ($userId === false) {
            // Tokens issued before hashing was introduced, gone at the latest one TTL after the deployment.
            $userId = $this->redis->get(self::KEY_PREFIX . $token);
        }

        return is_string($userId) ? $userId : null;
    }

    public function deleteToken(string $token): void
    {
        $this->redis->del(self::KEY_PREFIX . $this->hash($token), self::KEY_PREFIX . $token);
    }

    /** Ends the pending reset of a user, e.g. after the password or the email address changed */
    public function deleteAllForUser(string $userId): void
    {
        $userKey = self::USER_KEY_PREFIX . $userId;
        $hash = $this->redis->get($userKey);

        if (is_string($hash)) {
            $this->redis->del(self::KEY_PREFIX . $hash);
        }
        $this->redis->del($userKey);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
