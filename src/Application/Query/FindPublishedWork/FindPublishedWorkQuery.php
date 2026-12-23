<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWork;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * One work online, by its address in a language (the default one unless
 * told). A work offline is not found: the public must not learn it exists.
 *
 * @implements QueryInterface<Work>
 */
#[PublicAccess]
final readonly class FindPublishedWorkQuery implements QueryInterface
{
    public function __construct(
        public Slug $slug,
        public ?LocaleVO $locale = null,
    ) {}
}
