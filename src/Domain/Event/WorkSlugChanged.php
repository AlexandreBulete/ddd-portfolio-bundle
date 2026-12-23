<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work moved: links to the previous slug no longer reach it.
 */
final readonly class WorkSlugChanged implements DomainEvent
{
    public function __construct(
        public string $workId,
        public string $slug,
        public string $previousSlug,
        public string $locale,
    ) {}
}
