<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapSourceInterface;

/**
 * The categories holding a work online, in every language. None until the
 * application gives the route of a category.
 */
final readonly class CategorySitemapSource implements SitemapSourceInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
        private PublicPages $publicPages,
    ) {}

    public function kind(): string
    {
        return CategorySeoSubject::KIND;
    }

    public function entries(): iterable
    {
        $versions = new SitemapVersions();
        foreach ($this->locales->enabled() as $locale) {
            /** @var list<PublishedCategory> $categories */
            $categories = $this->queryBus->ask(new FindPublishedCategoriesQuery($locale));
            foreach ($categories as $published) {
                $category = $published->category;
                $url = $this->publicPages->url(PublicPages::CATEGORY, $category->slug->value(), $locale->value(), category: $category->originalId());
                if ($url !== null) {
                    $versions->add((string) $category->originalId(), $locale->value(), $category->id->toRfc4122(), $url, $category->updatedAt);
                }
            }
        }

        return $versions->entries();
    }
}
