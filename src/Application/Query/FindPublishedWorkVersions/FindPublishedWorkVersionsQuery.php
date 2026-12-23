<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorkVersions;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * The versions of a work a visitor may read, the original first: to link a
 * work to itself in the site's other languages. None for an unknown work.
 *
 * @implements QueryInterface<list<Work>>
 */
#[PublicAccess]
final readonly class FindPublishedWorkVersionsQuery implements QueryInterface
{
    public function __construct(
        public WorkId $id,
    ) {}
}
