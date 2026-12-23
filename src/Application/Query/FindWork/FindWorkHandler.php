<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindWork;

use AlexandreBulete\DddFoundation\Application\Handler\QuerySingleHandler;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

/**
 * @extends QuerySingleHandler<Work>
 */
#[AsQueryHandler]
final readonly class FindWorkHandler extends QuerySingleHandler
{
    public function __construct(WorkRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    public function __invoke(FindWorkQuery $query): Work
    {
        return $this->build($query);
    }
}
