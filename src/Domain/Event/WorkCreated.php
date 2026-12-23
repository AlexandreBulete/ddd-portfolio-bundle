<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work was started, offline.
 */
final readonly class WorkCreated implements DomainEvent
{
    public function __construct(
        public string $workId,
        public string $slug,
    ) {}
}
