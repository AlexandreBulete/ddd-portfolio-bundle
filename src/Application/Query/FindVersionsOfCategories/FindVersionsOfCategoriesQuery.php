<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindVersionsOfCategories;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * The versions of several categories at once, by original: for a list.
 *
 * @implements QueryInterface<array<string, list<Category>>>
 */
final readonly class FindVersionsOfCategoriesQuery implements QueryInterface
{
    public function __construct(
        /** @var list<CategoryId> */
        public array $originals,
    ) {}
}
