<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A category was deleted.
 */
final readonly class CategoryDeleted implements DomainEvent
{
    public function __construct(
        public string $categoryId,
        public string $slug,
    ) {}
}
