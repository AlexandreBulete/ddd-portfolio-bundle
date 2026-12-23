<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Exception;

/**
 * A category still holds works: deleting it would leave them unfiled.
 */
final class CategoryInUseException extends \DomainException
{
    public function __construct(
        public readonly int $works,
    ) {
        parent::__construct(sprintf('%d work(s) are filed under this category: move them first.', $works));
    }
}
