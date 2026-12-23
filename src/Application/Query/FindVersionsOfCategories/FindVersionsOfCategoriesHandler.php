<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindVersionsOfCategories;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;

#[AsQueryHandler]
final readonly class FindVersionsOfCategoriesHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    /**
     * @return array<string, list<Category>>
     */
    public function __invoke(FindVersionsOfCategoriesQuery $query): array
    {
        return $this->categories->versionsOfEach($query->originals);
    }
}
