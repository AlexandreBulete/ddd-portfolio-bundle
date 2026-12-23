<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work was filed under another category, or none.
 */
final readonly class WorkCategorized implements DomainEvent
{
    public function __construct(
        public string $workId,
        public ?string $categoryId,
        public ?string $previousCategoryId,
    ) {}
}
