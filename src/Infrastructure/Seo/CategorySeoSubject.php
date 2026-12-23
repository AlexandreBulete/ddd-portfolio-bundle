<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo;

use AlexandreBulete\DddPortfolioBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubject;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubjectInterface;
use AlexandreBulete\DddSeoBundle\Infrastructure\Symfony\Form\SeoPreviewVariablesInterface;

/**
 * A category's SEO variables, for the back office's checks: its name, its
 * description, site, and its address.
 */
final readonly class CategorySeoSubject implements SeoSubjectInterface
{
    public const string KIND = 'portfolio_category';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private PublicPages $publicPages,
        private ?SeoPreviewVariablesInterface $common = null,
    ) {}

    public function checkKind(): string
    {
        return CategoryChecker::KIND;
    }

    public function seoKind(): string
    {
        return self::KIND;
    }

    public function subjects(array $ids): array
    {
        $asGiven = [];
        foreach ($ids as $id) {
            try {
                $asGiven[(string) CategoryId::fromString($id)] = $id;
            } catch (\InvalidArgumentException) {
            }
        }
        $common = $this->common?->variables() ?? [];

        $subjects = [];
        foreach ($this->categories->findByIds(array_map(CategoryId::fromString(...), array_keys($asGiven))) as $category) {
            $subjects[$asGiven[(string) $category->id]] = new SeoSubject($category->id->toRfc4122(), [
                ...$common,
                'title' => $category->name,
                'description' => $category->description ?? '',
                'url' => $this->publicPages->url(PublicPages::CATEGORY, $category->slug->value(), $category->locale->value(), category: $category->originalId()),
            ]);
        }

        return $subjects;
    }
}
