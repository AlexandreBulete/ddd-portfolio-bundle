<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWork;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\WorkNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPublishedWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private LocalesInterface $locales,
    ) {}

    public function __invoke(FindPublishedWorkQuery $query): Work
    {
        $work = $this->works->findBySlug($query->slug, $query->locale ?? $this->locales->default());
        if ($work === null || !$work->published) {
            throw new WorkNotFoundException($query->slug);
        }

        return $work;
    }
}
