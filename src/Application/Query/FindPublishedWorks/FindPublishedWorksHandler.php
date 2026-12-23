<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPublishedWorksHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return list<Work>
     */
    public function __invoke(FindPublishedWorksQuery $query): array
    {
        $category = null;
        if ($query->category !== null) {
            // Works point to the original; an unknown category holds nothing.
            $category = $this->categories->findById($query->category)?->originalId();
            if ($category === null) {
                return [];
            }
        }

        return $this->works->published($query->locale ?? $this->locales->default(), $category, $query->featuredOnly, $query->limit);
    }
}
