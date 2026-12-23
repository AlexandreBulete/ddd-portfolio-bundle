<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteWork;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class RewriteWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private ClockInterface $clock,
    ) {}

    public function __invoke(RewriteWorkCommand $command): Work
    {
        $work = $this->works->findById($command->id)
            ?? throw new EntityNotFoundException(Work::class, $command->id);

        $work->rewrite($command->title, $command->summary, $command->description, $command->year, $command->facts, $command->link, $this->clock->now());
        $this->works->save($work);

        return $work;
    }
}
