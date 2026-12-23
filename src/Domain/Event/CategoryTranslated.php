<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A category was started in another language, from its original.
 */
final readonly class CategoryTranslated implements DomainEvent
{
    public function __construct(
        public string $categoryId,
        public string $originalId,
        public string $locale,
    ) {}
}
