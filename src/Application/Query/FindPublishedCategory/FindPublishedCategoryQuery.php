<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategory;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * One category a visitor can browse, by its address in a language (the
 * default one unless told). One holding no work online in it is not found.
 *
 * @implements QueryInterface<PublishedCategory>
 */
#[PublicAccess]
final readonly class FindPublishedCategoryQuery implements QueryInterface
{
    public function __construct(
        public Slug $slug,
        public ?LocaleVO $locale = null,
    ) {}
}
