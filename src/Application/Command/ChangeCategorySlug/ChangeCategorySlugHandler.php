<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeCategorySlug;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class ChangeCategorySlugHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private ClockInterface $clock,
    ) {}

    public function __invoke(ChangeCategorySlugCommand $command): Category
    {
        $category = $this->categories->findById($command->id)
            ?? throw new EntityNotFoundException(Category::class, $command->id);

        $holder = $this->categories->findBySlug($command->slug, $category->locale);
        if ($holder !== null && !$holder->id->equals($category->id)) {
            throw new SlugAlreadyUsedException($command->slug);
        }

        $category->changeSlug($command->slug, $this->clock->now());
        $this->categories->save($category);

        return $category;
    }
}
