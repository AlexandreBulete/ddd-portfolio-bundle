<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPublishedCategoriesHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return list<PublishedCategory>
     */
    public function __invoke(FindPublishedCategoriesQuery $query): array
    {
        $locale = $query->locale ?? $this->locales->default();
        $counts = $this->works->countPublishedByCategory($locale);
        if ($counts === []) {
            return [];
        }

        $published = [];
        foreach ($this->categories->inLocale($locale) as $category) {
            $works = $counts[(string) $category->originalId()] ?? 0;
            if ($works > 0) {
                $published[] = new PublishedCategory($category, $works);
            }
        }

        return $published;
    }
}
