<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work took another place in the portfolio's order.
 */
final readonly class WorkMoved implements DomainEvent
{
    public function __construct(
        public string $workId,
        public int $position,
        public int $previousPosition,
    ) {}
}
