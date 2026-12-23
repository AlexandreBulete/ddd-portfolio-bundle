<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\CreateCategory;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * Creates a category, last among the others; its address is derived from
 * its name unless given.
 *
 * @implements CommandInterface<Category>
 */
final readonly class CreateCategoryCommand implements CommandInterface
{
    public function __construct(
        public string $name,
        public ?Slug $slug = null,
        public ?string $description = null,
        public ?LocaleVO $locale = null,
    ) {}
}
