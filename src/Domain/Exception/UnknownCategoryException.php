<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Exception;

/**
 * Filing a work under a category that does not exist.
 */
final class UnknownCategoryException extends \DomainException
{
    public function __construct(
        public readonly string $category,
    ) {
        parent::__construct(sprintf('There is no category "%s".', $category));
    }
}
