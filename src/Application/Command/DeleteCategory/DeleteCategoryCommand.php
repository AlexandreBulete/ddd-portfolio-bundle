<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteCategory;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * Deletes a category. An original goes after its translations, and only
 * once no work is filed under it.
 *
 * @implements CommandInterface<Category>
 */
final readonly class DeleteCategoryCommand implements CommandInterface
{
    public function __construct(
        public CategoryId $id,
    ) {}
}
