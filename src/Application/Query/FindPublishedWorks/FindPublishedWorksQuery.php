<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * The works online in a language (the default one unless told), in the
 * portfolio's order: those of a category (any of its versions) when given,
 * the featured ones only when asked, at most $limit when given.
 *
 * @implements QueryInterface<list<Work>>
 */
#[PublicAccess]
final readonly class FindPublishedWorksQuery implements QueryInterface
{
    public function __construct(
        public ?LocaleVO $locale = null,
        public ?CategoryId $category = null,
        public bool $featuredOnly = false,
        public ?int $limit = null,
    ) {}
}
