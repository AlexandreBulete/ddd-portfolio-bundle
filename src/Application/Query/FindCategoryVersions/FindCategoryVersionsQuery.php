<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategoryVersions;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * Every version of a category, the original first, from any of them.
 *
 * @implements QueryInterface<list<Category>>
 */
final readonly class FindCategoryVersionsQuery implements QueryInterface
{
    public function __construct(
        public CategoryId $id,
    ) {}
}
