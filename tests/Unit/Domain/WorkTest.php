<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Unit\Domain;

use AlexandreBulete\DddFoundation\Domain\Exception\Translation\SameLanguageException;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkCategorized;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkCreated;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkFeatured;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkImagesChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkPublished;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkRewritten;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkSlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkTranslated;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WorkTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-23 10:00:00');
    }

    #[Test]
    public function a_new_work_is_an_offline_title_with_nothing_else(): void
    {
        $work = $this->create();

        self::assertFalse($work->published);
        self::assertFalse($work->featured);
        self::assertSame('Harbour at dawn', $work->title);
        self::assertSame(4, $work->position);
        self::assertSame([], $work->images);
        self::assertNull($work->cover());
        self::assertSame('', $work->description);
        $events = $work->releaseEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(WorkCreated::class, $events[0]);
    }

    #[Test]
    public function its_card_is_written_trimmed_and_only_a_change_is_recorded(): void
    {
        $work = $this->create();
        $work->releaseEvents();

        $facts = [new Fact(' Technique ', ' Watercolour '), new Fact('Format', 'A3')];
        $work->rewrite('Harbour at dawn', '  ', 'A **study**.', 2024, $facts, ' https://example.com/shop ', $this->now);
        self::assertNull($work->summary);
        self::assertSame('Technique', $work->facts[0]->label);
        self::assertSame('Watercolour', $work->facts[0]->value);
        self::assertSame('https://example.com/shop', $work->link);
        self::assertSame(2024, $work->year);
        self::assertInstanceOf(WorkRewritten::class, $work->releaseEvents()[0]);

        $work->rewrite('Harbour at dawn', null, 'A **study**.', 2024, [new Fact('Technique', 'Watercolour'), new Fact('Format', 'A3')], 'https://example.com/shop', $this->now);
        self::assertSame([], $work->releaseEvents());
    }

    /**
     * @return iterable<string, array{string, ?int, ?string, int}>
     */
    public static function invalidCards(): iterable
    {
        yield 'no title' => ['  ', null, null, 0];
        yield 'a year of two digits' => ['Harbour', 24, null, 0];
        yield 'a link that is no address' => ['Harbour', null, 'example.com', 0];
        yield 'a link to a script' => ['Harbour', null, 'javascript:alert(1)', 0];
        yield 'too many facts' => ['Harbour', null, null, Work::FACTS_MAX + 1];
    }

    #[Test]
    #[DataProvider('invalidCards')]
    public function a_card_that_does_not_hold_is_refused(string $title, ?int $year, ?string $link, int $facts): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->create()->rewrite($title, null, '', $year, array_fill(0, $facts, new Fact('Label', 'Value')), $link, $this->now);
    }

    #[Test]
    public function a_fact_has_a_label_and_a_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Fact('Technique', '  ');
    }

    #[Test]
    public function its_pictures_are_kept_once_in_order_and_the_first_is_the_cover(): void
    {
        $work = $this->create();
        $work->releaseEvents();
        [$a, $b] = [ImageId::generate(), ImageId::generate()];

        $work->changeImages([$b, $a, ImageId::fromString((string) $b)], $this->now);
        self::assertCount(2, $work->images);
        self::assertNotNull($work->cover());
        self::assertTrue($work->cover()->equals($b));
        self::assertTrue($work->shows($a));
        $event = $work->releaseEvents()[0];
        self::assertInstanceOf(WorkImagesChanged::class, $event);
        self::assertSame([(string) $b, (string) $a], $event->imageIds);

        $work->changeImages([$b, $a], $this->now);
        self::assertSame([], $work->releaseEvents());
    }

    #[Test]
    public function it_is_filed_placed_featured_and_published_once(): void
    {
        $work = $this->create();
        $work->releaseEvents();
        $category = CategoryId::generate();

        $work->categorize($category, $this->now);
        $work->categorize(CategoryId::fromString((string) $category), $this->now);
        $work->feature(true);
        $work->feature(true);
        $work->publish();
        $work->publish();
        $work->changeSlug(Slug::fromString('harbour'), $this->now);

        $events = $work->releaseEvents();
        self::assertCount(4, $events);
        self::assertInstanceOf(WorkCategorized::class, $events[0]);
        self::assertInstanceOf(WorkFeatured::class, $events[1]);
        self::assertInstanceOf(WorkPublished::class, $events[2]);
        self::assertInstanceOf(WorkSlugChanged::class, $events[3]);
        self::assertSame('harbour-at-dawn', $events[3]->previousSlug);
        self::assertSame('fr', $events[3]->locale);
    }

    #[Test]
    public function a_translation_is_an_offline_copy_pointing_to_the_original(): void
    {
        $work = $this->create();
        $image = ImageId::generate();
        $work->changeImages([$image], $this->now);
        $work->categorize(CategoryId::generate(), $this->now);
        $work->publish();

        $english = $work->translateInto(WorkId::generate(), LocaleVO::fromString('en'), $this->now);
        self::assertFalse($english->published);
        self::assertTrue($english->isTranslation());
        self::assertTrue($english->originalId()->equals($work->id));
        self::assertTrue($english->shows($image));
        self::assertNotNull($english->category);
        $events = $english->releaseEvents();
        self::assertInstanceOf(WorkTranslated::class, $events[1]);

        // From a translation, still the original.
        $spanish = $english->translateInto(WorkId::generate(), LocaleVO::fromString('es'), $this->now);
        self::assertTrue($spanish->originalId()->equals($work->id));

        $this->expectException(SameLanguageException::class);
        $work->translateInto(WorkId::generate(), LocaleVO::fromString('fr'), $this->now);
    }

    #[Test]
    public function a_position_is_zero_or_more(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->create()->moveTo(-1);
    }

    private function create(): Work
    {
        return Work::create(WorkId::generate(), '  Harbour at dawn ', Slug::fromString('harbour-at-dawn'), LocaleVO::fromString('fr'), 4, $this->now);
    }
}
