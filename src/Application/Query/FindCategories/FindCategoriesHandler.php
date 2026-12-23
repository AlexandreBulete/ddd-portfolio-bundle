<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategories;

use AlexandreBulete\DddFoundation\Application\Handler\QueryCollectionHandler;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;

/**
 * @extends QueryCollectionHandler<Category>
 */
#[AsQueryHandler]
final readonly class FindCategoriesHandler extends QueryCollectionHandler
{
    public function __construct(CategoryRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /**
     * @return RepositoryInterface<Category>
     */
    public function __invoke(FindCategoriesQuery $query): RepositoryInterface
    {
        return $this->build($query);
    }
}
