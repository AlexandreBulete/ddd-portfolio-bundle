<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work's card changed: title, summary, description, year, facts or link.
 */
final readonly class WorkRewritten implements DomainEvent
{
    public function __construct(
        public string $workId,
    ) {}
}
