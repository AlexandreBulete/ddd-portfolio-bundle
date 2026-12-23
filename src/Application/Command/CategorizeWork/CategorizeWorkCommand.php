<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\CategorizeWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Files a work under a category (any of its versions: the work keeps the
 * original), or none.
 *
 * @implements CommandInterface<Work>
 */
final readonly class CategorizeWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        public ?CategoryId $category,
    ) {}
}
