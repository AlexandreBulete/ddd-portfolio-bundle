<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Integration;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks\FindPublishedWorksHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks\FindPublishedWorksQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\DoctrineCategoryRepository;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\DoctrineWorkRepository;
use AlexandreBulete\DddPortfolioBundle\Tests\Integration\Fixture\NullEventPublisher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PortfolioTest extends TestCase
{
    #[Test]
    public function the_site_reads_the_works_online_in_order_and_the_categories_holding_one(): void
    {
        $em = PortfolioDatabase::migrated();
        $works = new DoctrineWorkRepository($em, new NullEventPublisher());
        $categories = new DoctrineCategoryRepository($em, new NullEventPublisher());
        $fr = LocaleVO::fromString('fr');
        $en = LocaleVO::fromString('en');
        $at = new \DateTimeImmutable('2026-12-23 10:00:00');
        self::assertSame(0, $works->nextPosition());

        $drawing = Category::create(CategoryId::generate(), 'Dessin', Slug::fromString('dessin'), null, $fr, $categories->nextPosition(), $at);
        $categories->save($drawing);
        $painting = Category::create(CategoryId::generate(), 'Peinture', Slug::fromString('peinture'), null, $fr, $categories->nextPosition(), $at);
        $categories->save($painting);
        $categories->save($drawing->translateInto(CategoryId::generate(), $en, $at));
        self::assertSame(2, $categories->nextPosition());

        $image = ImageId::generate();
        // Moving "Sea" to position 0 puts it first; "Draft" stays offline.
        foreach ([['Harbour', true, false], ['Draft', false, false], ['Sea', true, true]] as $i => [$title, $online, $featured]) {
            $work = Work::create(WorkId::generate(), $title, Slug::fromString(strtolower($title)), $fr, $works->nextPosition(), $at->modify(sprintf('+%d minutes', $i)));
            $work->rewrite($title, 'A summary.', '', 2024, [new Fact('Technique', 'Aquarelle'), new Fact('Format', 'A3')], 'https://example.com', $at);
            $work->categorize($drawing->id, $at);
            if ($title === 'Sea') {
                $work->changeImages([$image, ImageId::generate()], $at);
                $work->moveTo(0);
            }
            $work->feature($featured);
            if ($online) {
                $work->publish();
            }
            $works->save($work);
        }
        $em->clear();

        self::assertSame(['Sea', 'Harbour'], self::titles($works->published($fr)));
        self::assertSame(['Sea'], self::titles($works->published($fr, null, true)));
        self::assertSame(['Sea'], self::titles($works->published($fr, null, false, 1)));
        self::assertSame(['Sea', 'Harbour'], self::titles($works->published($fr, $drawing->id)));
        self::assertSame([], $works->published($fr, $painting->id));
        self::assertSame([], $works->published($en));
        self::assertSame([(string) $drawing->id => 2], $works->countPublishedByCategory($fr));
        self::assertSame(3, $works->countInCategory($drawing->id));
        self::assertSame(['Sea'], self::titles($works->showing($image)));
        self::assertSame(2, $works->nextPosition()); // "Sea" left the last position for 0.

        $sea = $works->findBySlug(Slug::fromString('sea'), $fr);
        self::assertNotNull($sea);
        self::assertSame('Technique', $sea->facts[0]->label);
        self::assertSame('A3', $sea->facts[1]->value);
        self::assertNotNull($sea->cover());
        self::assertTrue($sea->cover()->equals($image));

        // Translated: online in English once published there, its own address.
        $translation = $sea->translateInto(WorkId::generate(), $en, $at);
        $translation->changeSlug(Slug::fromString('the-sea'), $at);
        $translation->publish();
        $works->save($translation);
        $em->clear();
        self::assertSame(['Sea'], self::titles($works->published($en)));
        self::assertCount(2, $works->versionsOf($sea->id));
        self::assertSame(['fr', 'en'], array_map(static fn (Work $work): string => $work->locale->value(), $works->versionsOfEach([$sea->id])[(string) $sea->id]));
        self::assertCount(2, $works->showing($image));

        $locales = new ConfiguredLocales(['fr', 'en'], 'fr');
        $published = (new FindPublishedCategoriesHandler($works, $categories, $locales))(new FindPublishedCategoriesQuery());
        self::assertSame([['Dessin', 2]], array_map(static fn (PublishedCategory $one): array => [$one->category->name, $one->works], $published));
        $publishedEn = (new FindPublishedCategoriesHandler($works, $categories, $locales))(new FindPublishedCategoriesQuery($en));
        self::assertSame([['Dessin', 1]], array_map(static fn (PublishedCategory $one): array => [$one->category->name, $one->works], $publishedEn));

        // Asked by a translation of the category, the works of its original.
        $drawingEn = $categories->findBySlug(Slug::fromString('dessin'), $en);
        self::assertNotNull($drawingEn);
        $byCategory = (new FindPublishedWorksHandler($works, $categories, $locales))(new FindPublishedWorksQuery($en, $drawingEn->id));
        self::assertSame(['Sea'], self::titles($byCategory));
        self::assertSame(['dessin', 'peinture'], array_map(static fn (Category $category): string => $category->slug->value(), $categories->inLocale($fr)));
        $em->getConnection()->close();
    }

    /**
     * @param list<Work> $works
     *
     * @return list<string>
     */
    private static function titles(array $works): array
    {
        return array_map(static fn (Work $work): string => $work->title, $works);
    }
}
