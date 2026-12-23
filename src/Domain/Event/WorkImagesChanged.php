<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A work shows other pictures, or the same in another order.
 */
final readonly class WorkImagesChanged implements DomainEvent
{
    public function __construct(
        public string $workId,
        /** @var list<string> */
        public array $imageIds,
        /** @var list<string> */
        public array $previousImageIds,
    ) {}
}
