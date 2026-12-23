<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategories;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;

/**
 * Every category, online or not, in every language, for the back office.
 *
 * @implements QueryInterface<CategoryRepositoryInterface>
 */
final readonly class FindCategoriesQuery implements QueryInterface
{
    /**
     * @param array<string, mixed>  $criteria
     * @param array<string, string> $withSorting
     */
    public function __construct(
        public ?int $page = null,
        public ?int $itemsPerPage = null,
        public array $criteria = [],
        public array $withSorting = [],
    ) {}
}
