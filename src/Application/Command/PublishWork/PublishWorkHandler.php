<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\PublishWork;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsCommandHandler]
final readonly class PublishWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
    ) {}

    public function __invoke(PublishWorkCommand $command): Work
    {
        $work = $this->works->findById($command->id)
            ?? throw new EntityNotFoundException(Work::class, $command->id);

        $work->publish();
        $this->works->save($work);

        return $work;
    }
}
