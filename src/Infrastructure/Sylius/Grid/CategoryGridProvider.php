<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddFoundation\Application\Check\FindContentChecksQuery;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategories\FindCategoriesQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindVersionsOfCategories\FindVersionsOfCategoriesQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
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

final readonly class CategoryGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return PagerfantaInterface<CategoryResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var array<string, mixed> $criteria */
        $criteria = $parameters->get('criteria', []);
        /** @var array<string, string> $sorting */
        $sorting = $parameters->get('sorting', $grid->getSorting());

        /** @var CategoryRepositoryInterface $models */
        $models = $this->queryBus->ask(new FindCategoriesQuery(
            page: GridPageResolver::getCurrentPage($grid, $parameters),
            itemsPerPage: GridPageResolver::getItemsPerPage($grid, $parameters),
            criteria: LocaleFilter::criteria($criteria, $this->locales),
            withSorting: $sorting,
        ));

        /** @var list<Category> $categories */
        $categories = iterator_to_array($models, false);
        $families = null;
        $checks = [];
        if ($this->locales->isMultilingual() && $categories !== []) {
            $originals = [];
            foreach ($categories as $category) {
                $originals[(string) $category->originalId()] = $category->originalId();
            }
            /** @var array<string, list<Category>> $versions */
            $versions = $this->queryBus->ask(new FindVersionsOfCategoriesQuery(array_values($originals)));
            $families = array_map(
                static fn (array $family): array => array_map(
                    static fn (Category $version): TranslationVersion => new TranslationVersion((string) $version->id, $version->locale->value(), $version->name, true, false),
                    $family,
                ),
                $versions,
            );
            /** @var array<string, ContentChecks> $checks */
            $checks = $this->queryBus->ask(new FindContentChecksQuery(CategoryChecker::KIND, array_map(static fn (Category $category): string => (string) $category->id, $categories)));
        }
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        $data = [];
        foreach ($categories as $category) {
            $resource = CategoryResource::fromModel($category);
            if ($families !== null) {
                $resource->translations = TranslationCoverage::badges((string) $category->id, $families[(string) $category->originalId()] ?? [], $locales);
            }
            $resource->checks = $checks[(string) $category->id] ?? null;
            $data[] = $resource;
        }

        return new Pagerfanta(new FixedAdapter($models->count(), $data));
    }
}
