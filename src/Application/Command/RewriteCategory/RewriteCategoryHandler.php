<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteCategory;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class RewriteCategoryHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private ClockInterface $clock,
    ) {}

    public function __invoke(RewriteCategoryCommand $command): Category
    {
        $category = $this->categories->findById($command->id)
            ?? throw new EntityNotFoundException(Category::class, $command->id);

        $category->rewrite($command->name, $command->description, $this->clock->now());
        $this->categories->save($category);

        return $category;
    }
}
