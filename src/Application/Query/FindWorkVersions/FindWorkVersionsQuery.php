<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorkVersions;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Every version of a work, the original first, from any of them.
 *
 * @implements QueryInterface<list<Work>>
 */
final readonly class FindWorkVersionsQuery implements QueryInterface
{
    public function __construct(
        public WorkId $id,
    ) {}
}
