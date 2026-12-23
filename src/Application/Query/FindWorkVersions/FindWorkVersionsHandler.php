<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorkVersions;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsQueryHandler]
final readonly class FindWorkVersionsHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
    ) {}

    /**
     * @return list<Work>
     */
    public function __invoke(FindWorkVersionsQuery $query): array
    {
        $one = $this->works->findById($query->id)
            ?? throw new EntityNotFoundException(Work::class, $query->id);

        return $this->works->versionsOf($one->originalId());
    }
}
