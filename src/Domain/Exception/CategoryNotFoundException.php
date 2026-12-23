<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Exception;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * No category online at that address, in that language: for the public, one
 * offline does not exist.
 */
final class CategoryNotFoundException extends \DomainException
{
    public function __construct(
        public readonly Slug $slug,
    ) {
        parent::__construct(sprintf('No category online at "%s".', $slug->value()));
    }
}
