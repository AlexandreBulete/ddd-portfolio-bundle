<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Where the public sees a work or a category, when the application says so
 * (`portfolio.public_routes`): the back office links to it and shows the
 * address before the slug field, the sitemap and the menus list it. On a
 * site in several languages, the address is the one of the record's
 * language. A {@see PublicRouteResolverInterface} may send some
 * categories elsewhere: give the category, then.
 */
final readonly class PublicPages
{
    public const string WORK = 'work';
    public const string CATEGORY = 'category';

    private const string PLACEHOLDER = 'slug-placeholder';

    /**
     * @param array{work?: ?string, category?: ?string} $routes
     */
    public function __construct(
        private UrlGeneratorInterface $urls,
        private LocalesInterface $locales,
        private array $routes = [],
        private ?PublicRouteResolverInterface $resolver = null,
    ) {}

    /**
     * @param self::WORK|self::CATEGORY $kind
     * @param CategoryId|null           $category the work's category, or the category's original
     */
    public function url(string $kind, string $slug, ?string $locale = null, int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH, ?CategoryId $category = null): ?string
    {
        $route = $this->route($kind, $category);
        if ($route === null) {
            return null;
        }
        $parameters = ['slug' => $slug];
        // One language: no `_locale`, which would end up in the query string.
        if ($locale !== null && $this->locales->isMultilingual()) {
            $parameters['_locale'] = $locale;
        }

        return $this->urls->generate($route, $parameters, $referenceType);
    }

    /**
     * The address up to the slug: `/portfolio/`.
     *
     * @param self::WORK|self::CATEGORY $kind
     */
    public function prefix(string $kind, ?string $locale = null, ?CategoryId $category = null): ?string
    {
        $url = $this->url($kind, self::PLACEHOLDER, $locale, category: $category);
        if ($url === null || !str_ends_with($url, self::PLACEHOLDER)) {
            return null;
        }

        return substr($url, 0, -\strlen(self::PLACEHOLDER));
    }

    /**
     * @param self::WORK|self::CATEGORY $kind
     */
    private function route(string $kind, ?CategoryId $category): ?string
    {
        if ($category !== null && $this->resolver !== null) {
            $route = $this->resolver->route($kind, $category);
            if ($route !== null) {
                return $route;
            }
        }

        return $this->routes[$kind] ?? null;
    }
}
