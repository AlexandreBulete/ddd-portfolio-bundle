<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Check;

use AlexandreBulete\DddFoundation\Application\Check\ContentCheckerInterface;
use AlexandreBulete\DddFoundation\Application\Check\TranslatedVersion;
use AlexandreBulete\DddFoundation\Application\Check\TranslationChecks;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * A category's checks: those of its translations, a version in each of the
 * site's languages (a category is always "online": shown once it holds a
 * work online).
 */
final readonly class CategoryChecker implements ContentCheckerInterface
{
    public const string KIND = 'portfolio.category';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
    ) {}

    public function supports(string $kind): bool
    {
        return $kind === self::KIND;
    }

    public function check(string $kind, array $ids): array
    {
        $asGiven = [];
        foreach ($ids as $id) {
            try {
                $asGiven[(string) CategoryId::fromString($id)] = $id;
            } catch (\InvalidArgumentException) {
            }
        }
        $categories = $this->categories->findByIds(array_map(CategoryId::fromString(...), array_keys($asGiven)));
        $originals = [];
        foreach ($categories as $category) {
            $originals[(string) $category->originalId()] = $category->originalId();
        }
        $families = $this->categories->versionsOfEach(array_values($originals));
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        $checks = [];
        foreach ($categories as $category) {
            $family = array_map(
                static fn (Category $version): TranslatedVersion => new TranslatedVersion((string) $version->id, $version->locale->value(), $version->name, true),
                $families[(string) $category->originalId()] ?? [$category],
            );
            $checks[$asGiven[(string) $category->id]] = TranslationChecks::of((string) $category->id, $family, $locales);
        }

        return $checks;
    }
}
