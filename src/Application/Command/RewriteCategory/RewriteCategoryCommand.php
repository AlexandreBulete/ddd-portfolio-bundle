<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteCategory;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * Renames a category, and describes it anew (none emptied).
 *
 * @implements CommandInterface<Category>
 */
final readonly class RewriteCategoryCommand implements CommandInterface
{
    public function __construct(
        public CategoryId $id,
        public string $name,
        public ?string $description,
    ) {}
}
