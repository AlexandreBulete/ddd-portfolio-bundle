<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategoryVersions;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;

#[AsQueryHandler]
final readonly class FindCategoryVersionsHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    /**
     * @return list<Category>
     */
    public function __invoke(FindCategoryVersionsQuery $query): array
    {
        $one = $this->categories->findById($query->id)
            ?? throw new EntityNotFoundException(Category::class, $query->id);

        return $this->categories->versionsOf($one->originalId());
    }
}
