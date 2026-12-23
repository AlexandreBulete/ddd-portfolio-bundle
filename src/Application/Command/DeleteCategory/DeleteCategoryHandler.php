<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteCategory;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\HasTranslationsException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\CategoryInUseException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;

#[AsCommandHandler]
final readonly class DeleteCategoryHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private WorkRepositoryInterface $works,
    ) {}

    public function __invoke(DeleteCategoryCommand $command): Category
    {
        $category = $this->categories->findById($command->id)
            ?? throw new EntityNotFoundException(Category::class, $command->id);

        if (!$category->isTranslation()) {
            $translations = array_filter($this->categories->versionsOf($category->id), static fn (Category $version): bool => $version->isTranslation());
            if ($translations !== []) {
                throw new HasTranslationsException(array_values(array_map(static fn (Category $version): string => $version->locale->value(), $translations)));
            }
            $works = $this->works->countInCategory($category->id);
            if ($works > 0) {
                throw new CategoryInUseException($works);
            }
        }

        $category->delete();
        $this->categories->remove($category);

        return $category;
    }
}
