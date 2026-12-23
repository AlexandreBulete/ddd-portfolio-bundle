<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteWork;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\HasTranslationsException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsCommandHandler]
final readonly class DeleteWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
    ) {}

    public function __invoke(DeleteWorkCommand $command): Work
    {
        $work = $this->works->findById($command->id)
            ?? throw new EntityNotFoundException(Work::class, $command->id);

        if (!$work->isTranslation()) {
            $translations = array_filter($this->works->versionsOf($work->id), static fn (Work $version): bool => $version->isTranslation());
            if ($translations !== []) {
                throw new HasTranslationsException(array_values(array_map(static fn (Work $version): string => $version->locale->value(), $translations)));
            }
        }

        $work->delete();
        $this->works->remove($work);

        return $work;
    }
}
