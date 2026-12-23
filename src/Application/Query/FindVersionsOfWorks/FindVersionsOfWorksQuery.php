<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Query\FindVersionsOfWorks;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * The versions of several works at once, by original: for a list.
 *
 * @implements QueryInterface<array<string, list<Work>>>
 */
final readonly class FindVersionsOfWorksQuery implements QueryInterface
{
    public function __construct(
        /** @var list<WorkId> */
        public array $originals,
    ) {}
}
