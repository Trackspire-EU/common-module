<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Value\Site;

use Fig\Http\Message\StatusCodeInterface;
use Trackspire\CommonModule\Exception\ValueException;

/** A website is identified by its domain, a mobile app by the bundle ID / package name of each store build. */
enum SiteType: string
{
    case WEB = 'web';
    case MOBILE = 'mobile';

    public static function fromString(string $type): self
    {
        $case = self::tryFrom($type);
        if ($case === null) {
            throw new ValueException(
                sprintf('Unknown site type "%s"', $type),
                StatusCodeInterface::STATUS_BAD_REQUEST,
            );
        }

        return $case;
    }
}
