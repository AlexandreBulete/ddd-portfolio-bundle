<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work was started in another language, from its original.
 */
final readonly class WorkTranslated implements DomainEvent
{
    public function __construct(
        public string $workId,
        public string $originalId,
        public string $locale,
    ) {}
}
