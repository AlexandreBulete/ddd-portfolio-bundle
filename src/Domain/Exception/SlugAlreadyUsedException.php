<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Exception;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * Another work, or another category, holds the address in that language.
 */
final class SlugAlreadyUsedException extends \DomainException
{
    public function __construct(
        public readonly Slug $slug,
    ) {
        parent::__construct(sprintf('The address "%s" is already used in that language.', $slug->value()));
    }
}
