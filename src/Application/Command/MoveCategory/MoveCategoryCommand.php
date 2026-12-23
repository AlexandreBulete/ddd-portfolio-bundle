<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\MoveCategory;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * Gives a category its place among the others: the smallest first.
 *
 * @implements CommandInterface<Category>
 */
final readonly class MoveCategoryCommand implements CommandInterface
{
    public function __construct(
        public CategoryId $id,
        public int $position,
    ) {}
}
