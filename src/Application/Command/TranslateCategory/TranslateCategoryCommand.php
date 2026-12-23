<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateCategory;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * Starts the version of a category in another language of the site: a
 * copy to rename. One version per language.
 *
 * @implements CommandInterface<Category>
 */
final readonly class TranslateCategoryCommand implements CommandInterface
{
    public function __construct(
        public CategoryId $id,
        public LocaleVO $locale,
    ) {}
}
