<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks\FindPublishedWorksQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapSourceInterface;

/**
 * The works online, in every language, each pointing to its other versions.
 * None until the application gives the route of a work.
 */
final readonly class WorkSitemapSource implements SitemapSourceInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
        private PublicPages $publicPages,
    ) {}

    public function kind(): string
    {
        return WorkSeoSubject::KIND;
    }

    public function entries(): iterable
    {
        $versions = new SitemapVersions();
        foreach ($this->locales->enabled() as $locale) {
            /** @var list<Work> $works */
            $works = $this->queryBus->ask(new FindPublishedWorksQuery($locale));
            foreach ($works as $work) {
                $url = $this->publicPages->url(PublicPages::WORK, $work->slug->value(), $locale->value(), category: $work->category);
                if ($url !== null) {
                    $versions->add((string) $work->originalId(), $locale->value(), $work->id->toRfc4122(), $url, $work->updatedAt);
                }
            }
        }

        return $versions->entries();
    }
}
