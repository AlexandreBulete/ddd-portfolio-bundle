<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories;

use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;

/**
 * A category a visitor can browse, and how many works it holds online in
 * its language.
 */
final readonly class PublishedCategory
{
    public function __construct(
        public Category $category,
        public int $works,
    ) {}
}
