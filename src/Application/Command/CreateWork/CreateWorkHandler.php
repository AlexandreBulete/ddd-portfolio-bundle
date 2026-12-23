<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\CreateWork;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\UnknownCategoryException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\SlugGeneratorInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class CreateWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
        private SlugGeneratorInterface $slugger,
        private LocalesInterface $locales,
        private ClockInterface $clock,
    ) {}

    public function __invoke(CreateWorkCommand $command): Work
    {
        $locale = $command->locale ?? $this->locales->default();
        if (!$this->locales->isEnabled($locale)) {
            throw new UnknownLocaleException($locale);
        }
        $slug = $command->slug ?? $this->slugger->slugify($command->title);
        if ($this->works->findBySlug($slug, $locale) !== null) {
            throw new SlugAlreadyUsedException($slug);
        }

        $now = $this->clock->now();
        $work = Work::create(WorkId::generate(), $command->title, $slug, $locale, $this->works->nextPosition(), $now);
        if ($command->category !== null) {
            $category = $this->categories->findById($command->category)
                ?? throw new UnknownCategoryException((string) $command->category);
            $work->categorize($category->originalId(), $now);
        }
        $this->works->save($work);

        return $work;
    }
}
