<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work went online in its language.
 */
final readonly class WorkPublished implements DomainEvent
{
    public function __construct(
        public string $workId,
        public string $slug,
    ) {}
}
