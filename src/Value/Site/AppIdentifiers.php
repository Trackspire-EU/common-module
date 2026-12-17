<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\Site;

use Countable;
use Fig\Http\Message\StatusCodeInterface;
use Generator;
use IteratorAggregate;
use JsonSerializable;
use Trackspire\CommonModule\Exception\ValueException;

/**
 * The app identifiers of a mobile site, at most one per platform. iOS bundle ID and Android package name often
 * differ, both builds still report into the same site.
 *
 * @implements IteratorAggregate<string, AppIdentifier> Keyed by the platform value
 */
class AppIdentifiers implements IteratorAggregate, Countable, JsonSerializable
{
    /** @param array<string, AppIdentifier> $identifiers Keyed by the platform value */
    private function __construct(
        private readonly array $identifiers,
    ) {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Parses `{ios?: string, android?: string}` from a request. Empty values are left out, at least one platform
     * has to remain.
     */
    public static function fromRequest(mixed $value): self
    {
        if (!is_array($value)) {
            throw new ValueException('App identifiers must be an object', StatusCodeInterface::STATUS_BAD_REQUEST);
        }

        $identifiers = [];
        foreach (AppPlatform::cases() as $platform) {
            $raw = $value[$platform->value] ?? null;
            if ($raw === null || $raw === '') {
                continue;
            }
            if (!is_string($raw)) {
                throw new ValueException(
                    sprintf('App identifier for %s must be a string', $platform->value),
                    StatusCodeInterface::STATUS_BAD_REQUEST,
                );
            }
            $identifiers[$platform->value] = AppIdentifier::from($raw);
        }

        if ($identifiers === []) {
            throw new ValueException(
                'At least one app identifier is required',
                StatusCodeInterface::STATUS_BAD_REQUEST,
            );
        }

        return new self($identifiers);
    }

    /** @param iterable<array{platform: string, identifier: string}> $rows */
    public static function fromDatabase(iterable $rows): self
    {
        $identifiers = [];
        foreach ($rows as $row) {
            $platform = AppPlatform::from($row['platform']);
            $identifiers[$platform->value] = AppIdentifier::from($row['identifier']);
        }

        return new self($identifiers);
    }

    public function get(AppPlatform $platform): ?AppIdentifier
    {
        return $this->identifiers[$platform->value] ?? null;
    }

    /** The identifier shown where a site needs a single name, iOS first. */
    public function getFirst(): ?AppIdentifier
    {
        foreach (AppPlatform::cases() as $platform) {
            if (isset($this->identifiers[$platform->value])) {
                return $this->identifiers[$platform->value];
            }
        }

        return null;
    }

    public function matches(string $identifier): bool
    {
        foreach ($this->identifiers as $appIdentifier) {
            if ($appIdentifier->equals($identifier)) {
                return true;
            }
        }

        return false;
    }

    public function getIterator(): Generator
    {
        yield from $this->identifiers;
    }

    public function count(): int
    {
        return count($this->identifiers);
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return array_map(static fn (AppIdentifier $identifier) => $identifier->asString(), $this->identifiers);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
