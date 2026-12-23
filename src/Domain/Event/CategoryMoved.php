<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A category took another place among the others.
 */
final readonly class CategoryMoved implements DomainEvent
{
    public function __construct(
        public string $categoryId,
        public int $position,
        public int $previousPosition,
    ) {}
}
