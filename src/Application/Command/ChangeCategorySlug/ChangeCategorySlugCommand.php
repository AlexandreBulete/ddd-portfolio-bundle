<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeCategorySlug;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * Gives a category another address in its language.
 *
 * @implements CommandInterface<Category>
 */
final readonly class ChangeCategorySlugCommand implements CommandInterface
{
    public function __construct(
        public CategoryId $id,
        public Slug $slug,
    ) {}
}
