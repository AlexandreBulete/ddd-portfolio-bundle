<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Repository;

use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * @extends RepositoryInterface<Work>
 */
interface WorkRepositoryInterface extends RepositoryInterface
{
    public function save(Work $work): void;

    public function remove(Work $work): void;

    /**
     * A slug is unique within a language.
     */
    public function findBySlug(Slug $slug, LocaleVO $locale): ?Work;

    /**
     * The works online in a language, in the portfolio's order (by position,
     * the newest first at the same position): those of a category (its
     * original) when given, only the featured ones when asked, at most
     * $limit when given.
     *
     * @return list<Work>
     */
    public function published(LocaleVO $locale, ?CategoryId $category = null, bool $featuredOnly = false, ?int $limit = null): array;

    /**
     * How many works are online in a language, by category (its original,
     * as a string); works without a category are left out.
     *
     * @return array<string, int>
     */
    public function countPublishedByCategory(LocaleVO $locale): array;

    /**
     * How many works, in every language, are filed under a category.
     */
    public function countInCategory(CategoryId $category): int;

    /**
     * The position after the last one: a new work comes last.
     */
    public function nextPosition(): int;

    /**
     * Every work, in every language, that shows a picture.
     *
     * @return list<Work>
     */
    public function showing(ImageId $image): array;

    /**
     * Every version of a work: the original first, then its translations.
     *
     * @return list<Work>
     */
    public function versionsOf(WorkId $original): array;

    /**
     * The versions of several works at once, by original (as a string), each
     * ordered as versionsOf() orders them.
     *
     * @param list<WorkId> $originals
     *
     * @return array<string, list<Work>>
     */
    public function versionsOfEach(array $originals): array;

    /**
     * In the order of the identifiers given; unknown ones are left out.
     *
     * @param list<WorkId> $ids
     *
     * @return list<Work>
     */
    public function findByIds(array $ids): array;
}
