<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindWork;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * One work, online or not, for the back office.
 *
 * @implements QueryInterface<Work>
 */
final readonly class FindWorkQuery implements QueryInterface
{
    public function __construct(
        public WorkId $id,
    ) {}
}
