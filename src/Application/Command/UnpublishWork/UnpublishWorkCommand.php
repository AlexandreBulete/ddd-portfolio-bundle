<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\UnpublishWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Takes a work offline.
 *
 * @implements CommandInterface<Work>
 */
final readonly class UnpublishWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
    ) {}
}
