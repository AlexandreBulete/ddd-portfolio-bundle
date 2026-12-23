<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorks;

use AlexandreBulete\DddFoundation\Application\Handler\QueryCollectionHandler;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

/**
 * @extends QueryCollectionHandler<Work>
 */
#[AsQueryHandler]
final readonly class FindWorksHandler extends QueryCollectionHandler
{
    public function __construct(WorkRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /**
     * @return RepositoryInterface<Work>
     */
    public function __invoke(FindWorksQuery $query): RepositoryInterface
    {
        return $this->build($query);
    }
}
