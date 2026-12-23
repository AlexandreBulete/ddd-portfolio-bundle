<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Repository;

use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * @extends RepositoryInterface<Category>
 */
interface CategoryRepositoryInterface extends RepositoryInterface
{
    public function save(Category $category): void;

    public function remove(Category $category): void;

    /**
     * A slug is unique within a language.
     */
    public function findBySlug(Slug $slug, LocaleVO $locale): ?Category;

    /**
     * The categories of a language, by position, then by name.
     *
     * @return list<Category>
     */
    public function inLocale(LocaleVO $locale): array;

    /**
     * The position after the last one: a new category comes last.
     */
    public function nextPosition(): int;

    /**
     * Every version of a category: the original first, then its translations.
     *
     * @return list<Category>
     */
    public function versionsOf(CategoryId $original): array;

    /**
     * The versions of several categories at once, by original (as a string).
     *
     * @param list<CategoryId> $originals
     *
     * @return array<string, list<Category>>
     */
    public function versionsOfEach(array $originals): array;

    /**
     * In the order of the identifiers given; unknown ones are left out.
     *
     * @param list<CategoryId> $ids
     *
     * @return list<Category>
     */
    public function findByIds(array $ids): array;
}
