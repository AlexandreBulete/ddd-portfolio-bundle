<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\Model;

use AlexandreBulete\DddFoundation\Domain\Exception\Translation\SameLanguageException;
use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkCategorized;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkCreated;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkDeleted;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkFeatured;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkImagesChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkMoved;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkPublished;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkRewritten;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkSlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkTranslated;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkUnpublished;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * Something made and shown: a drawing, a painting, a piece of furniture, an
 * app. Mostly pictures, little text, a few facts, a place in the portfolio.
 *
 * Its pictures are media ids, in order: the first one is its cover. Its facts
 * are free ("technique: watercolour", "stack: Symfony"): a drawing and an app
 * share one model, and differ by their facts only.
 *
 * A work is written in one language. Its translations are works of their own
 * (their slug, their text, online or not), each pointing to the original;
 * a translation starts as a copy, pictures and facts included.
 */
final class Work
{
    use RecordsEvents;

    public const int TITLE_MAX_LENGTH = 200;
    public const int SUMMARY_MAX_LENGTH = 500;
    public const int LINK_MAX_LENGTH = 500;
    public const int FACTS_MAX = 20;
    public const int YEAR_MIN = 1000;
    public const int YEAR_MAX = 9999;

    /**
     * @param list<Fact>    $facts
     * @param list<ImageId> $images
     */
    private function __construct(
        private(set) WorkId $id,
        private(set) string $title,
        private(set) Slug $slug,
        private(set) ?string $summary,
        private(set) string $description,
        private(set) ?int $year,
        private(set) array $facts,
        private(set) ?string $link,
        private(set) ?CategoryId $category,
        private(set) array $images,
        private(set) int $position,
        private(set) bool $featured,
        private(set) bool $published,
        private(set) \DateTimeImmutable $createdAt,
        private(set) \DateTimeImmutable $updatedAt,
        private(set) LocaleVO $locale,
        private(set) ?WorkId $translationOf = null,
    ) {}

    /**
     * A new work, offline, with nothing but its title. The use case gives it
     * the last position.
     */
    public static function create(WorkId $id, string $title, Slug $slug, LocaleVO $locale, int $position, \DateTimeImmutable $at): self
    {
        $work = new self($id, self::assertTitle($title), $slug, null, '', null, [], null, null, [], self::assertPosition($position), false, false, $at, $at, $locale);
        $work->recordEvent(new WorkCreated((string) $id, $slug->value()));

        return $work;
    }

    /**
     * A new work in another language, offline, starting from this one: its
     * texts to rewrite, its pictures, facts, category and place kept. It
     * points to the original, even when asked from a translation. The use
     * case checks the language is the site's, and not taken yet.
     */
    public function translateInto(WorkId $id, LocaleVO $locale, \DateTimeImmutable $at): self
    {
        if ($locale->equals($this->locale)) {
            throw new SameLanguageException($locale);
        }

        $original = $this->originalId();
        $work = new self(
            $id,
            $this->title,
            $this->slug,
            $this->summary,
            $this->description,
            $this->year,
            $this->facts,
            $this->link,
            $this->category,
            $this->images,
            $this->position,
            $this->featured,
            false,
            $at,
            $at,
            $locale,
            $original,
        );
        $work->recordEvent(new WorkCreated((string) $id, $this->slug->value()));
        $work->recordEvent(new WorkTranslated((string) $id, (string) $original, $locale->value()));

        return $work;
    }

    /**
     * The work every version of this one points to: itself for an original.
     */
    public function originalId(): WorkId
    {
        return $this->translationOf ?? $this->id;
    }

    public function isTranslation(): bool
    {
        return $this->translationOf !== null;
    }

    /**
     * The first picture, shown wherever the work is listed.
     */
    public function cover(): ?ImageId
    {
        return $this->images[0] ?? null;
    }

    /**
     * Its card: what a visitor reads of it.
     *
     * @param list<Fact> $facts in the order they are shown
     */
    public function rewrite(string $title, ?string $summary, string $description, ?int $year, array $facts, ?string $link, \DateTimeImmutable $at): void
    {
        $title = self::assertTitle($title);
        $summary = self::normalizeSummary($summary);
        $year = self::assertYear($year);
        $facts = self::assertFacts($facts);
        $link = self::normalizeLink($link);
        if ($title === $this->title && $summary === $this->summary && $description === $this->description
            && $year === $this->year && self::sameFacts($facts, $this->facts) && $link === $this->link) {
            return;
        }

        $this->title = $title;
        $this->summary = $summary;
        $this->description = $description;
        $this->year = $year;
        $this->facts = $facts;
        $this->link = $link;
        $this->updatedAt = $at;
        $this->recordEvent(new WorkRewritten((string) $this->id));
    }

    /**
     * The use case checks that no other work holds the slug.
     */
    public function changeSlug(Slug $slug, \DateTimeImmutable $at): void
    {
        if ($slug->equals($this->slug)) {
            return;
        }

        $previous = $this->slug;
        $this->slug = $slug;
        $this->updatedAt = $at;
        $this->recordEvent(new WorkSlugChanged((string) $this->id, $slug->value(), $previous->value(), $this->locale->value()));
    }

    /**
     * Filed under a category (its original: every language shows its own
     * version of it), or none. The use case checks it exists.
     */
    public function categorize(?CategoryId $category, \DateTimeImmutable $at): void
    {
        if ($category === null ? $this->category === null : ($this->category !== null && $category->equals($this->category))) {
            return;
        }

        $previous = $this->category;
        $this->category = $category;
        $this->updatedAt = $at;
        $this->recordEvent(new WorkCategorized((string) $this->id, $category === null ? null : (string) $category, $previous === null ? null : (string) $previous));
    }

    /**
     * The pictures it shows, in order: the first one is the cover. The same
     * picture twice is kept once.
     *
     * @param list<ImageId> $images
     */
    public function changeImages(array $images, \DateTimeImmutable $at): void
    {
        $unique = [];
        foreach ($images as $image) {
            $unique[(string) $image] ??= $image;
        }
        $images = array_values($unique);
        if (self::ids($images) === self::ids($this->images)) {
            return;
        }

        $previous = $this->images;
        $this->images = $images;
        $this->updatedAt = $at;
        $this->recordEvent(new WorkImagesChanged((string) $this->id, self::ids($images), self::ids($previous)));
    }

    public function shows(ImageId $image): bool
    {
        foreach ($this->images as $shown) {
            if ($shown->equals($image)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Its place in the portfolio's order: the smallest first.
     */
    public function moveTo(int $position): void
    {
        $position = self::assertPosition($position);
        if ($position === $this->position) {
            return;
        }

        $previous = $this->position;
        $this->position = $position;
        $this->recordEvent(new WorkMoved((string) $this->id, $position, $previous));
    }

    /**
     * Put forward (a home page, the top of a list), or no longer.
     */
    public function feature(bool $featured): void
    {
        if ($featured === $this->featured) {
            return;
        }

        $this->featured = $featured;
        $this->recordEvent(new WorkFeatured((string) $this->id, $featured));
    }

    public function publish(): void
    {
        if ($this->published) {
            return;
        }

        $this->published = true;
        $this->recordEvent(new WorkPublished((string) $this->id, $this->slug->value()));
    }

    public function unpublish(): void
    {
        if (!$this->published) {
            return;
        }

        $this->published = false;
        $this->recordEvent(new WorkUnpublished((string) $this->id));
    }

    public function delete(): void
    {
        $this->recordEvent(new WorkDeleted((string) $this->id, $this->slug->value()));
    }

    private static function assertTitle(string $title): string
    {
        $title = trim($title);
        if ($title === '' || mb_strlen($title) > self::TITLE_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A work\'s title is 1 to %d characters long.', self::TITLE_MAX_LENGTH));
        }

        return $title;
    }

    private static function normalizeSummary(?string $summary): ?string
    {
        $summary = trim($summary ?? '');
        if ($summary === '') {
            return null;
        }
        if (mb_strlen($summary) > self::SUMMARY_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A work\'s summary is at most %d characters long.', self::SUMMARY_MAX_LENGTH));
        }

        return $summary;
    }

    private static function assertYear(?int $year): ?int
    {
        if ($year !== null && ($year < self::YEAR_MIN || $year > self::YEAR_MAX)) {
            throw new \InvalidArgumentException(sprintf('A year is %d to %d.', self::YEAR_MIN, self::YEAR_MAX));
        }

        return $year;
    }

    /**
     * @param list<Fact> $facts
     *
     * @return list<Fact>
     */
    private static function assertFacts(array $facts): array
    {
        if (count($facts) > self::FACTS_MAX) {
            throw new \InvalidArgumentException(sprintf('A work has at most %d facts.', self::FACTS_MAX));
        }

        return $facts;
    }

    private static function normalizeLink(?string $link): ?string
    {
        $link = trim($link ?? '');
        if ($link === '') {
            return null;
        }
        if (mb_strlen($link) > self::LINK_MAX_LENGTH || preg_match('#^https?://[^\s/$.?\#][^\s]*$#i', $link) !== 1) {
            throw new \InvalidArgumentException(sprintf('A work\'s link is an http(s) address of at most %d characters.', self::LINK_MAX_LENGTH));
        }

        return $link;
    }

    private static function assertPosition(int $position): int
    {
        if ($position < 0) {
            throw new \InvalidArgumentException('A position is 0 or more.');
        }

        return $position;
    }

    /**
     * @param list<Fact> $a
     * @param list<Fact> $b
     */
    private static function sameFacts(array $a, array $b): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $i => $fact) {
            if (!$fact->equals($b[$i])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<ImageId> $images
     *
     * @return list<string>
     */
    private static function ids(array $images): array
    {
        return array_map(static fn (ImageId $image): string => (string) $image, $images);
    }
}
