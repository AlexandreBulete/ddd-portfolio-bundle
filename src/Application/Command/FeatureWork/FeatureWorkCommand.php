<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\FeatureWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Puts a work forward, or no longer.
 *
 * @implements CommandInterface<Work>
 */
final readonly class FeatureWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        public bool $featured = true,
    ) {}
}
