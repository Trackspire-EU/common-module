<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\Site;

use DateTimeImmutable;
use Trackspire\CommonModule\Value\Organization\OrganizationId;
use Trackspire\CommonModule\Value\User\UserId;
use Trackspire\CommonModule\Value\UtcDate;

class Site
{
    /**
     * @param SiteDomain|null $domain Set for websites only; mobile apps are identified by $appIdentifiers
     * @param AppIdentifiers $appIdentifiers Empty for websites
     */
    private function __construct(
        private readonly ?SiteId $siteId,
        private readonly OrganizationId $organizationId,
        private readonly string $name,
        private readonly SiteType $type,
        private readonly ?SiteDomain $domain,
        private readonly AppIdentifiers $appIdentifiers,
        private readonly UserId $createdBy,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?DateTimeImmutable $updatedAt,
        private readonly SiteTrackingConfig $trackingConfig,
        private readonly SiteFilters $filters,
    ) {
    }

    public static function create(
        OrganizationId $organizationId,
        UserId $createdBy,
        string $name,
        SiteDomain $domain,
    ): self {
        return new self(
            siteId:         null,
            organizationId: $organizationId,
            name:           $name,
            type:           SiteType::WEB,
            domain:         $domain,
            appIdentifiers: AppIdentifiers::empty(),
            createdBy:      $createdBy,
            createdAt:      UtcDate::now(),
            updatedAt:      null,
            trackingConfig: SiteTrackingConfig::defaults(),
            filters:        SiteFilters::defaults(),
        );
    }

    public static function createMobile(
        OrganizationId $organizationId,
        UserId $createdBy,
        string $name,
        AppIdentifiers $appIdentifiers,
    ): self {
        return new self(
            siteId:         null,
            organizationId: $organizationId,
            name:           $name,
            type:           SiteType::MOBILE,
            domain:         null,
            appIdentifiers: $appIdentifiers,
            createdBy:      $createdBy,
            createdAt:      UtcDate::now(),
            updatedAt:      null,
            trackingConfig: SiteTrackingConfig::defaults()->withoutWebOnlyFeatures(),
            filters:        SiteFilters::defaults(),
        );
    }

    /**
     * For a mobile site the `domain` column only holds the first app identifier as a display name, it is not
     * parsed as a domain: Android package names may contain underscores.
     */
    public static function fromDatabase(array $row, AppIdentifiers $appIdentifiers): self
    {
        $type = SiteType::from($row['type'] ?? SiteType::WEB->value);

        return new self(
            siteId:         SiteId::from((int) $row['site_id']),
            organizationId: OrganizationId::from($row['organization_id']),
            name:           $row['name'],
            type:           $type,
            domain:         $type === SiteType::WEB ? SiteDomain::from($row['domain']) : null,
            appIdentifiers: $type === SiteType::MOBILE ? $appIdentifiers : AppIdentifiers::empty(),
            createdBy:      UserId::from($row['created_by']),
            createdAt:      UtcDate::from('Y-m-d H:i:s', $row['created_at']),
            updatedAt:      isset($row['updated_at']) ? UtcDate::from('Y-m-d H:i:s', $row['updated_at']) : null,
            trackingConfig: SiteTrackingConfig::fromDatabase($row),
            filters:        SiteFilters::fromDatabase($row),
        );
    }

    public function toArray(): array
    {
        return [
            'siteId'         => $this->siteId?->asInt(),
            'organizationId' => $this->organizationId->asString(),
            'name'           => $this->name,
            'type'           => $this->type->value,
            'domain'    => $this->getDisplayDomain(),
            'appIdentifiers' => $this->isMobile() ? $this->appIdentifiers->toArray() : null,
            'createdBy' => $this->createdBy->asString(),
            'createdAt' => $this->createdAt->format(DATE_ATOM),
            'updatedAt' => $this->updatedAt?->format(DATE_ATOM),
            ...$this->trackingConfig->toArray(),
            ...$this->filters->toArray(),
        ];
    }

    public function getSiteId(): ?SiteId
    {
        return $this->siteId;
    }

    public function getOrganizationId(): OrganizationId
    {
        return $this->organizationId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): SiteType
    {
        return $this->type;
    }

    public function isMobile(): bool
    {
        return $this->type === SiteType::MOBILE;
    }

    /** Null for mobile sites */
    public function getDomain(): ?SiteDomain
    {
        return $this->domain;
    }

    public function getAppIdentifiers(): AppIdentifiers
    {
        return $this->appIdentifiers;
    }

    /** The domain of a website, the first app identifier of a mobile site */
    public function getDisplayDomain(): string
    {
        return $this->domain?->asString() ?? $this->appIdentifiers->getFirst()?->asString() ?? '';
    }

    public function getCreatedBy(): UserId
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getTrackingConfig(): SiteTrackingConfig
    {
        return $this->trackingConfig;
    }

    public function getFilters(): SiteFilters
    {
        return $this->filters;
    }
}
