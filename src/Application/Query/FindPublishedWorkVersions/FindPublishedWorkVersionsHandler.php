<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorkVersions;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindPublishedWorkVersionsHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
    ) {}

    /**
     * @return list<Work>
     */
    public function __invoke(FindPublishedWorkVersionsQuery $query): array
    {
        $work = $this->works->findById($query->id);
        if ($work === null) {
            return [];
        }

        return array_values(array_filter($this->works->versionsOf($work->originalId()), static fn (Work $version): bool => $version->published));
    }
}
