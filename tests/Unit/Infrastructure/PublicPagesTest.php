<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Unit\Infrastructure;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicRouteResolverInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class PublicPagesTest extends TestCase
{
    #[Test]
    public function aWorkUsesTheConfiguredRouteWithoutResolver(): void
    {
        $pages = $this->pages(null);

        self::assertSame('/works/a-quay', $pages->url(PublicPages::WORK, 'a-quay', category: CategoryId::generate()));
        self::assertSame('/works/', $pages->prefix(PublicPages::WORK));
    }

    #[Test]
    public function theResolverSendsSomeCategoriesElsewhere(): void
    {
        $sketches = CategoryId::generate();
        $pages = $this->pages(new class($sketches) implements PublicRouteResolverInterface {
            public function __construct(private CategoryId $sketches) {}

            public function route(string $kind, CategoryId $category): ?string
            {
                if (!$category->equals($this->sketches)) {
                    return null;
                }

                return $kind === PublicPages::WORK ? 'sketch' : 'sketch_category';
            }
        });

        self::assertSame('/sketches/a-quay', $pages->url(PublicPages::WORK, 'a-quay', category: $sketches));
        self::assertSame('/sketches/category/ink', $pages->url(PublicPages::CATEGORY, 'ink', category: $sketches));
        self::assertSame('/works/an-app', $pages->url(PublicPages::WORK, 'an-app', category: CategoryId::generate()));
        self::assertSame('/works/an-app', $pages->url(PublicPages::WORK, 'an-app'));
        self::assertSame('/sketches/', $pages->prefix(PublicPages::WORK, null, $sketches));
    }

    private function pages(?PublicRouteResolverInterface $resolver): PublicPages
    {
        $routes = new RouteCollection();
        $routes->add('work', new Route('/works/{slug}'));
        $routes->add('category', new Route('/works/category/{slug}'));
        $routes->add('sketch', new Route('/sketches/{slug}'));
        $routes->add('sketch_category', new Route('/sketches/category/{slug}'));
        $locales = new class implements LocalesInterface {
            public function default(): LocaleVO
            {
                return LocaleVO::fromString('en');
            }

            public function enabled(): array
            {
                return [$this->default()];
            }

            public function isEnabled(LocaleVO $locale): bool
            {
                return $locale->value() === 'en';
            }

            public function isMultilingual(): bool
            {
                return false;
            }
        };

        return new PublicPages(new UrlGenerator($routes, new RequestContext()), $locales, ['work' => 'work', 'category' => 'category'], $resolver);
    }
}
