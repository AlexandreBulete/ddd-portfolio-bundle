<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * The categories a visitor can browse in a language (the default one unless
 * told): those holding at least one work online in it, by position. A
 * category holding only drafts stays hidden, so that no link leads to an
 * empty page.
 *
 * @implements QueryInterface<list<PublishedCategory>>
 */
#[PublicAccess]
final readonly class FindPublishedCategoriesQuery implements QueryInterface
{
    public function __construct(
        public ?LocaleVO $locale = null,
    ) {}
}
