<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategory;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * One category, online or not, for the back office.
 *
 * @implements QueryInterface<Category>
 */
final readonly class FindCategoryQuery implements QueryInterface
{
    public function __construct(
        public CategoryId $id,
    ) {}
}
