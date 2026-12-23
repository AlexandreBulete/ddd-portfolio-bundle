<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Starts the version of a work in another language of the site: offline,
 * a copy to rewrite. One version per language.
 *
 * @implements CommandInterface<Work>
 */
final readonly class TranslateWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        public LocaleVO $locale,
    ) {}
}
