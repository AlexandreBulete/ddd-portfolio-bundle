<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteWork;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Writes a work's card: title, summary, description (Markdown), year,
 * facts in order, external link. What is not given is emptied: send the
 * whole card.
 *
 * @implements CommandInterface<Work>
 */
final readonly class RewriteWorkCommand implements CommandInterface
{
    public function __construct(
        public WorkId $id,
        public string $title,
        public ?string $summary,
        public string $description,
        public ?int $year,
        /** @var list<Fact> */
        public array $facts,
        public ?string $link,
    ) {}
}
