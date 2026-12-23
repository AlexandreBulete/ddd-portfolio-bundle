<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A category was renamed, or described anew.
 */
final readonly class CategoryRewritten implements DomainEvent
{
    public function __construct(
        public string $categoryId,
    ) {}
}
