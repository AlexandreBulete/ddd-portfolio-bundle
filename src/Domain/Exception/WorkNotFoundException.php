<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Exception;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * No work online at that address, in that language: for the public, one
 * offline does not exist.
 */
final class WorkNotFoundException extends \DomainException
{
    public function __construct(
        public readonly Slug $slug,
    ) {
        parent::__construct(sprintf('No work online at "%s".', $slug->value()));
    }
}
