<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\Site;

/**
 * Who can see a site and which traffic it drops. An event matching any exclusion is dropped before anything else
 * happens to it: IP addresses (single, CIDR or range), networks (ASN), countries, paths and hostnames (globs with
 * `*`), query parameters (`name` or `name=glob`) and user agents (substrings).
 */
class SiteFilters
{
    /**
     * @param list<string> $excludedIps
     * @param list<string> $excludedCountries
     * @param list<string> $excludedAsns
     * @param list<string> $excludedPaths
     * @param list<string> $excludedQueryParams
     * @param list<string> $excludedHostnames
     * @param list<string> $excludedUserAgents
     */
    private function __construct(
        public readonly bool $public,
        public readonly array $excludedIps,
        public readonly array $excludedCountries,
        public readonly array $excludedAsns,
        public readonly array $excludedPaths,
        public readonly array $excludedQueryParams,
        public readonly array $excludedHostnames,
        public readonly array $excludedUserAgents,
    ) {
    }

    public static function defaults(): self
    {
        return new self(
            public:              false,
            excludedIps:         [],
            excludedCountries:   [],
            excludedAsns:        [],
            excludedPaths:       [],
            excludedQueryParams: [],
            excludedHostnames:   [],
            excludedUserAgents:  [],
        );
    }

    /** Columns a query did not select count as empty lists, so older readers of `sites` keep working. */
    public static function fromDatabase(array $row): self
    {
        return new self(
            public:              (bool) $row['public'],
            excludedIps:         self::decodeList($row['excluded_ips'] ?? null),
            excludedCountries:   self::decodeList($row['excluded_countries'] ?? null),
            excludedAsns:        self::decodeList($row['excluded_asns'] ?? null),
            excludedPaths:       self::decodeList($row['excluded_paths'] ?? null),
            excludedQueryParams: self::decodeList($row['excluded_query_params'] ?? null),
            excludedHostnames:   self::decodeList($row['excluded_hostnames'] ?? null),
            excludedUserAgents:  self::decodeList($row['excluded_user_agents'] ?? null),
        );
    }

    /** Whether the site excludes anything at all, so the ingest can skip the checks */
    public function hasExclusions(): bool
    {
        return $this->excludedIps !== []
            || $this->excludedCountries !== []
            || $this->excludedAsns !== []
            || $this->excludedPaths !== []
            || $this->excludedQueryParams !== []
            || $this->excludedHostnames !== []
            || $this->excludedUserAgents !== [];
    }

    public function toArray(): array
    {
        return [
            'public'              => $this->public,
            'excludedIps'         => $this->excludedIps,
            'excludedCountries'   => $this->excludedCountries,
            'excludedAsns'        => $this->excludedAsns,
            'excludedPaths'       => $this->excludedPaths,
            'excludedQueryParams' => $this->excludedQueryParams,
            'excludedHostnames'   => $this->excludedHostnames,
            'excludedUserAgents'  => $this->excludedUserAgents,
        ];
    }

    public function toDatabaseArray(): array
    {
        return [
            'public'                => (int) $this->public,
            'excluded_ips'          => json_encode($this->excludedIps, JSON_THROW_ON_ERROR),
            'excluded_countries'    => json_encode($this->excludedCountries, JSON_THROW_ON_ERROR),
            'excluded_asns'         => json_encode($this->excludedAsns, JSON_THROW_ON_ERROR),
            'excluded_paths'        => json_encode($this->excludedPaths, JSON_THROW_ON_ERROR),
            'excluded_query_params' => json_encode($this->excludedQueryParams, JSON_THROW_ON_ERROR),
            'excluded_hostnames'    => json_encode($this->excludedHostnames, JSON_THROW_ON_ERROR),
            'excluded_user_agents'  => json_encode($this->excludedUserAgents, JSON_THROW_ON_ERROR),
        ];
    }

    /** @return list<string> */
    private static function decodeList(?string $json): array
    {
        if ($json === null) {
            return [];
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
    }
}
