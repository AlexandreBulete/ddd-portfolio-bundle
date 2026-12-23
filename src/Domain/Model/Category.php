<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Model;

use AlexandreBulete\DddFoundation\Domain\Exception\Translation\SameLanguageException;
use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryCreated;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryDeleted;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryMoved;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryRewritten;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategorySlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryTranslated;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

/**
 * A heading of the portfolio (drawing, painting, code…): a work is filed
 * under one. Flat, ordered by hand. The site shows only those holding a work
 * online.
 *
 * In one language; a translation is another category pointing to its
 * original. Works point to the original: each language shows its own
 * version of it.
 */
final class Category
{
    use RecordsEvents;

    public const int NAME_MAX_LENGTH = 100;
    public const int DESCRIPTION_MAX_LENGTH = 1000;

    private function __construct(
        private(set) CategoryId $id,
        private(set) string $name,
        private(set) Slug $slug,
        private(set) ?string $description,
        private(set) int $position,
        private(set) \DateTimeImmutable $createdAt,
        private(set) \DateTimeImmutable $updatedAt,
        private(set) LocaleVO $locale,
        private(set) ?CategoryId $translationOf = null,
    ) {}

    public static function create(CategoryId $id, string $name, Slug $slug, ?string $description, LocaleVO $locale, int $position, \DateTimeImmutable $at): self
    {
        $category = new self($id, self::assertName($name), $slug, self::normalizeDescription($description), self::assertPosition($position), $at, $at, $locale);
        $category->recordEvent(new CategoryCreated((string) $id, $slug->value()));

        return $category;
    }

    /**
     * This category in another language, to rename: same name, address,
     * description and place until rewritten. Always points to the original.
     */
    public function translateInto(CategoryId $id, LocaleVO $locale, \DateTimeImmutable $at): self
    {
        if ($locale->equals($this->locale)) {
            throw new SameLanguageException($locale);
        }

        $original = $this->originalId();
        $category = new self($id, $this->name, $this->slug, $this->description, $this->position, $at, $at, $locale, $original);
        $category->recordEvent(new CategoryCreated((string) $id, $this->slug->value()));
        $category->recordEvent(new CategoryTranslated((string) $id, (string) $original, $locale->value()));

        return $category;
    }

    public function originalId(): CategoryId
    {
        return $this->translationOf ?? $this->id;
    }

    public function isTranslation(): bool
    {
        return $this->translationOf !== null;
    }

    public function rewrite(string $name, ?string $description, \DateTimeImmutable $at): void
    {
        $name = self::assertName($name);
        $description = self::normalizeDescription($description);
        if ($name === $this->name && $description === $this->description) {
            return;
        }

        $this->name = $name;
        $this->description = $description;
        $this->updatedAt = $at;
        $this->recordEvent(new CategoryRewritten((string) $this->id));
    }

    /**
     * The use case checks that no other category holds the slug.
     */
    public function changeSlug(Slug $slug, \DateTimeImmutable $at): void
    {
        if ($slug->equals($this->slug)) {
            return;
        }

        $previous = $this->slug;
        $this->slug = $slug;
        $this->updatedAt = $at;
        $this->recordEvent(new CategorySlugChanged((string) $this->id, $slug->value(), $previous->value(), $this->locale->value()));
    }

    /**
     * Its place among the others: the smallest first.
     */
    public function moveTo(int $position): void
    {
        $position = self::assertPosition($position);
        if ($position === $this->position) {
            return;
        }

        $previous = $this->position;
        $this->position = $position;
        $this->recordEvent(new CategoryMoved((string) $this->id, $position, $previous));
    }

    /**
     * Records the deletion; the repository deletes. Whether works are still
     * filed under it is checked by the use case, which can see them.
     */
    public function delete(): void
    {
        $this->recordEvent(new CategoryDeleted((string) $this->id, $this->slug->value()));
    }

    private static function assertName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A category name is 1 to %d characters long.', self::NAME_MAX_LENGTH));
        }

        return $name;
    }

    private static function normalizeDescription(?string $description): ?string
    {
        $description = trim($description ?? '');
        if ($description === '') {
            return null;
        }
        if (mb_strlen($description) > self::DESCRIPTION_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A category description is at most %d characters long.', self::DESCRIPTION_MAX_LENGTH));
        }

        return $description;
    }

    private static function assertPosition(int $position): int
    {
        if ($position < 0) {
            throw new \InvalidArgumentException('A position is 0 or more.');
        }

        return $position;
    }
}
