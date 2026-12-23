<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\ValueObject;

use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;

/**
 * A picture of a work, kept by the media library: the portfolio only holds
 * its id.
 */
final readonly class ImageId extends IdentifierVO
{
}
