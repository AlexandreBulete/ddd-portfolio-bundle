<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\MoveWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Gives a work its place in the portfolio's order: the smallest first.
 *
 * @implements CommandInterface<Work>
 */
final readonly class MoveWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        public int $position,
    ) {}
}
