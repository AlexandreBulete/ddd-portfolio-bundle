<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work was put forward, or no longer.
 */
final readonly class WorkFeatured implements DomainEvent
{
    public function __construct(
        public string $workId,
        public bool $featured,
    ) {}
}
