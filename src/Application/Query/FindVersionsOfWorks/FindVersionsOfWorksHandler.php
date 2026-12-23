<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindVersionsOfWorks;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindVersionsOfWorksHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
    ) {}

    /**
     * @return array<string, list<Work>>
     */
    public function __invoke(FindVersionsOfWorksQuery $query): array
    {
        return $this->works->versionsOfEach($query->originals);
    }
}
