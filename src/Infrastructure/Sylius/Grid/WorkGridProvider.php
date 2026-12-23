<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddFoundation\Application\Check\FindContentChecksQuery;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddMediaBundle\Infrastructure\Imagine\MediaUrls;
use AlexandreBulete\DddMediaBundle\Infrastructure\Sylius\Resource\MediaResourceFactory;
use AlexandreBulete\DddPortfolioBundle\Application\Check\WorkChecker;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindVersionsOfWorks\FindVersionsOfWorksQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorks\FindWorksQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\CategoryChoices;
use AlexandreBulete\DddSyliusBundle\Grid\GridPageResolver;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationCoverage;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Pagerfanta\Adapter\FixedAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;

final readonly class WorkGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
        private MediaUrls $urls,
        private CategoryChoices $categories,
    ) {}

    /**
     * @return PagerfantaInterface<WorkResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var array<string, mixed> $criteria */
        $criteria = $parameters->get('criteria', []);
        /** @var array<string, string> $sorting */
        $sorting = $parameters->get('sorting', $grid->getSorting());

        /** @var WorkRepositoryInterface $models */
        $models = $this->queryBus->ask(new FindWorksQuery(
            page: GridPageResolver::getCurrentPage($grid, $parameters),
            itemsPerPage: GridPageResolver::getItemsPerPage($grid, $parameters),
            criteria: LocaleFilter::criteria($criteria, $this->locales),
            withSorting: $sorting,
        ));

        /** @var list<Work> $works */
        $works = iterator_to_array($models, false);
        $this->urls->preload(array_values(array_filter(array_map(static fn (Work $work) => $work->cover(), $works))));
        $families = $this->families($works);
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        // The checks of the whole page, in one query.
        /** @var array<string, ContentChecks> $checks */
        $checks = $this->queryBus->ask(new FindContentChecksQuery(WorkChecker::KIND, array_map(static fn (Work $work): string => (string) $work->id, $works)));

        $data = [];
        foreach ($works as $work) {
            $resource = WorkResource::fromModel($work);
            $resource->coverUrl = $this->urls->url($work->cover(), MediaResourceFactory::THUMBNAIL_FILTER);
            $resource->categoryName = $work->category === null ? null : $this->categories->name($work->category, $work->locale);
            if ($families !== null) {
                $resource->translations = TranslationCoverage::badges((string) $work->id, $families[(string) $work->originalId()] ?? [], $locales);
            }
            $resource->checks = $checks[(string) $work->id] ?? null;
            $data[] = $resource;
        }

        return new Pagerfanta(new FixedAdapter($models->count(), $data));
    }

    /**
     * The versions of the listed works, in one query; null on a site in one
     * language, where there is nothing to show.
     *
     * @param list<Work> $works
     *
     * @return array<string, list<TranslationVersion>>|null
     */
    private function families(array $works): ?array
    {
        if (!$this->locales->isMultilingual() || $works === []) {
            return null;
        }

        $originals = [];
        foreach ($works as $work) {
            $originals[(string) $work->originalId()] = $work->originalId();
        }
        /** @var array<string, list<Work>> $versions */
        $versions = $this->queryBus->ask(new FindVersionsOfWorksQuery(array_values($originals)));

        return array_map(
            static fn (array $family): array => array_map(
                static fn (Work $version): TranslationVersion => new TranslationVersion((string) $version->id, $version->locale->value(), $version->title, $version->published, false),
                $family,
            ),
            $versions,
        );
    }
}
