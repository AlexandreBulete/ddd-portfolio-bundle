<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWork\FindWorkQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoContentInterface;

/**
 * Works as a kind of content whose SEO the MCP tools edit: live once online.
 */
final readonly class WorkSeoContent implements SeoContentInterface
{
    public const string KIND = 'portfolio_work';

    public function __construct(
        private QueryBusInterface $queryBus,
    ) {}

    public function seoKind(): string
    {
        return self::KIND;
    }

    public function reference(string $id): string
    {
        return WorkId::fromString($id)->toRfc4122();
    }

    public function isLive(string $reference): bool
    {
        /** @var Work $work */
        $work = $this->queryBus->ask(new FindWorkQuery(WorkId::fromString($reference)));

        return $work->published;
    }

    public function publishPermission(): string
    {
        return 'portfolio.publish_work';
    }
}
