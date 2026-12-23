<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeWorkSlug;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class ChangeWorkSlugHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private ClockInterface $clock,
    ) {}

    public function __invoke(ChangeWorkSlugCommand $command): Work
    {
        $work = $this->works->findById($command->id)
            ?? throw new EntityNotFoundException(Work::class, $command->id);

        $holder = $this->works->findBySlug($command->slug, $work->locale);
        if ($holder !== null && !$holder->id->equals($work->id)) {
            throw new SlugAlreadyUsedException($command->slug);
        }

        $work->changeSlug($command->slug, $this->clock->now());
        $this->works->save($work);

        return $work;
    }
}
