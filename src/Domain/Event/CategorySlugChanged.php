<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A category moved: links to the previous slug no longer reach it.
 */
final readonly class CategorySlugChanged implements DomainEvent
{
    public function __construct(
        public string $categoryId,
        public string $slug,
        public string $previousSlug,
        public string $locale,
    ) {}
}
