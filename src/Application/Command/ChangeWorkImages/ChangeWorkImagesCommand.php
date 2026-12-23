<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeWorkImages;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Gives a work its pictures, in order: the first one is the cover. The
 * pictures themselves live in the media library.
 *
 * @implements CommandInterface<Work>
 */
final readonly class ChangeWorkImagesCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        /** @var list<ImageId> */
        public array $images,
    ) {}
}
