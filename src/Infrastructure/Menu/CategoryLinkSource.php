<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Menu;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddMenuBundle\Infrastructure\Link\LocalizedLinkSourceInterface;
use AlexandreBulete\DddMenuBundle\Infrastructure\Link\ResolvedLink;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;

/**
 * The categories as menu destinations, by id. A category holding no work
 * online in the menu's language is left out, so that no link leads to an
 * empty page.
 */
final readonly class CategoryLinkSource implements LocalizedLinkSourceInterface
{
    public const string KIND = 'portfolio_category';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private WorkRepositoryInterface $works,
        private PublicPages $publicPages,
    ) {}

    public function kind(): string
    {
        return self::KIND;
    }

    public function label(): string
    {
        return 'portfolio.menu_link.categories';
    }

    public function choices(): array
    {
        $choices = [];
        /** @var iterable<Category> $categories */
        $categories = $this->categories->withoutPagination()->filter(['translationOf' => ['type' => 'is_null']])->orderBy('position', 'asc');
        foreach ($categories as $category) {
            $choices[$category->name] = $category->id->toRfc4122();
        }

        return $choices;
    }

    public function resolve(string $reference): ?ResolvedLink
    {
        $category = $this->find($reference);

        return $category instanceof Category ? $this->link($category) : null;
    }

    public function resolveIn(string $reference, LocaleVO $locale): ?ResolvedLink
    {
        $category = $this->find($reference);
        if (!$category instanceof Category) {
            return null;
        }
        foreach ($this->categories->versionsOf($category->originalId()) as $version) {
            if ($version->locale->equals($locale)) {
                return $this->link($version);
            }
        }

        return null;
    }

    private function find(string $reference): ?Category
    {
        try {
            return $this->categories->findById(CategoryId::fromString($reference));
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function link(Category $category): ?ResolvedLink
    {
        if (($this->works->countPublishedByCategory($category->locale)[(string) $category->originalId()] ?? 0) === 0) {
            return null;
        }
        $url = $this->publicPages->url(PublicPages::CATEGORY, $category->slug->value(), $category->locale->value(), category: $category->originalId());

        return $url === null ? null : new ResolvedLink($category->name, $url);
    }
}
