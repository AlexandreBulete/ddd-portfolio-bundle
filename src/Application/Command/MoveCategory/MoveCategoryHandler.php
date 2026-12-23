<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\MoveCategory;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;

#[AsCommandHandler]
final readonly class MoveCategoryHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    public function __invoke(MoveCategoryCommand $command): Category
    {
        $category = $this->categories->findById($command->id)
            ?? throw new EntityNotFoundException(Category::class, $command->id);

        $category->moveTo($command->position);
        $this->categories->save($category);

        return $category;
    }
}
