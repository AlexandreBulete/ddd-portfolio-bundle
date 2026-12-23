<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work went offline.
 */
final readonly class WorkUnpublished implements DomainEvent
{
    public function __construct(
        public string $workId,
    ) {}
}
