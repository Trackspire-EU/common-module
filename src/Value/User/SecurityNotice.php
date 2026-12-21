<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\User;

/**
 * Wording of a security notice mail. Each change to the account that its owner must hear about, even when someone
 * else made it, has its own named constructor, so the texts stay in one place.
 */
final class SecurityNotice
{
    private function __construct(
        private readonly string $subject,
        private readonly string $headline,
        private readonly string $message,
    ) {
    }

    public static function passwordChanged(): self
    {
        return new self(
            'Your Trackspire password was changed',
            'Your password was changed',
            'The password of your Trackspire account was changed. All other sessions were signed out.',
        );
    }

    public static function passwordSet(): self
    {
        return new self(
            'A password was added to your Trackspire account',
            'A password was added',
            'Your Trackspire account can now also be signed in to with a password.',
        );
    }

    public static function emailChangeRequested(UserEmail $newEmail): self
    {
        return new self(
            'Email change requested for your Trackspire account',
            'Email change requested',
            'Someone signed in to your Trackspire account asked to change its email address to '
            . $newEmail->asString() . '. The change only happens once the new address is confirmed.',
        );
    }

    public static function emailChanged(UserEmail $newEmail): self
    {
        return new self(
            'The email address of your Trackspire account was changed',
            'Your email address was changed',
            'Your Trackspire account now uses ' . $newEmail->asString()
            . '. Mails about the account, including password resets, go there from now on.',
        );
    }

    public static function twoFactorEnabled(): self
    {
        return new self(
            'Two-factor authentication enabled',
            'Two-factor authentication enabled',
            'Signing in to your Trackspire account now requires a code from your authenticator app.',
        );
    }

    public static function twoFactorDisabled(): self
    {
        return new self(
            'Two-factor authentication disabled',
            'Two-factor authentication disabled',
            'Signing in to your Trackspire account no longer requires a code from your authenticator app.',
        );
    }

    public static function recoveryCodesRegenerated(): self
    {
        return new self(
            'New recovery codes for your Trackspire account',
            'New recovery codes were created',
            'New two-factor recovery codes were created for your Trackspire account. The old ones no longer work.',
        );
    }

    public static function passkeyAdded(string $passkeyName): self
    {
        return new self(
            'New passkey for your Trackspire account',
            'A passkey was added',
            'A passkey named "' . $passkeyName . '" was added. It signs in to your account without password.',
        );
    }

    public static function apiTokenCreated(string $tokenName): self
    {
        return new self(
            'New API token for your Trackspire account',
            'A new API token was created',
            'An API token named "' . $tokenName . '" was created. It can read your data without signing in.',
        );
    }

    public static function newDeviceLogin(string $device): self
    {
        return new self(
            'New sign-in to your Trackspire account',
            'New sign-in from an unknown device',
            'Your Trackspire account was signed in to from a device not seen before: ' . $device . '.',
        );
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getHeadline(): string
    {
        return $this->headline;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
