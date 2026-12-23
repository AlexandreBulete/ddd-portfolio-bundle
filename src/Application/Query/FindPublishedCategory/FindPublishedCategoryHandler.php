<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategory;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\CategoryNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPublishedCategoryHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
    ) {}

    public function __invoke(FindPublishedCategoryQuery $query): PublishedCategory
    {
        $locale = $query->locale ?? $this->locales->default();
        $category = $this->categories->findBySlug($query->slug, $locale);
        $works = $category === null ? 0 : ($this->works->countPublishedByCategory($locale)[(string) $category->originalId()] ?? 0);
        if ($category === null || $works === 0) {
            throw new CategoryNotFoundException($query->slug);
        }

        return new PublishedCategory($category, $works);
    }
}
