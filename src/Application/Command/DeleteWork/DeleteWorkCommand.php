<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Deletes a work. An original goes after its translations. Its pictures
 * stay in the media library: letting them go is the caller's business.
 *
 * @implements CommandInterface<Work>
 */
final readonly class DeleteWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
    ) {}
}
