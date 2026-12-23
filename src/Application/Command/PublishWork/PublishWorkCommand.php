<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\PublishWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Puts a work online, in its language.
 *
 * @implements CommandInterface<Work>
 */
final readonly class PublishWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
    ) {}
}
