<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeWorkSlug;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Gives a work another address in its language.
 *
 * @implements CommandInterface<Work>
 */
final readonly class ChangeWorkSlugCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        public Slug $slug,
    ) {}
}
