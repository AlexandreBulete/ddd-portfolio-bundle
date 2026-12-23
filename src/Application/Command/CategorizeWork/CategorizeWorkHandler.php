<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\CategorizeWork;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\UnknownCategoryException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class CategorizeWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
        private ClockInterface $clock,
    ) {}

    public function __invoke(CategorizeWorkCommand $command): Work
    {
        $work = $this->works->findById($command->id)
            ?? throw new EntityNotFoundException(Work::class, $command->id);

        $original = null;
        if ($command->category !== null) {
            $category = $this->categories->findById($command->category)
                ?? throw new UnknownCategoryException((string) $command->category);
            $original = $category->originalId();
        }

        $work->categorize($original, $this->clock->now());
        $this->works->save($work);

        return $work;
    }
}
