<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategory;

use AlexandreBulete\DddFoundation\Application\Handler\QuerySingleHandler;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;

/**
 * @extends QuerySingleHandler<Category>
 */
#[AsQueryHandler]
final readonly class FindCategoryHandler extends QuerySingleHandler
{
    public function __construct(CategoryRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    public function __invoke(FindCategoryQuery $query): Category
    {
        return $this->build($query);
    }
}
