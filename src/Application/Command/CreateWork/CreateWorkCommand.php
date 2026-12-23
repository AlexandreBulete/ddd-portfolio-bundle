<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\CreateWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * Starts a work, offline and last in the portfolio's order, with its
 * title; its address is derived from the title unless given. Filed under a
 * category when one is given.
 *
 * @implements CommandInterface<Work>
 */
final readonly class CreateWorkCommand implements CommandInterface
{
    public function __construct(
        public string $title,
        public ?Slug $slug = null,
        public ?LocaleVO $locale = null,
        public ?CategoryId $category = null,
    ) {}
}
