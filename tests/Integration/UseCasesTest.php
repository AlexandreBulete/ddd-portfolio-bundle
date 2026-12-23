<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Integration;

use AlexandreBulete\DddFoundation\Domain\Exception\Translation\HasTranslationsException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\TranslationExistsException;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CategorizeWork\CategorizeWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CategorizeWork\CategorizeWorkHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateCategory\CreateCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateCategory\CreateCategoryHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateWork\CreateWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateWork\CreateWorkHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteCategory\DeleteCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteCategory\DeleteCategoryHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteWork\DeleteWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\DeleteWork\DeleteWorkHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateCategory\TranslateCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateCategory\TranslateCategoryHandler;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateWork\TranslateWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateWork\TranslateWorkHandler;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\CategoryInUseException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\DoctrineCategoryRepository;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\DoctrineWorkRepository;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Text\AsciiSlugGenerator;
use AlexandreBulete\DddPortfolioBundle\Tests\Integration\Fixture\NullEventPublisher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;

final class UseCasesTest extends TestCase
{
    #[Test]
    public function works_and_categories_go_in_order_and_never_leave_anything_dangling(): void
    {
        $em = PortfolioDatabase::migrated();
        $works = new DoctrineWorkRepository($em, new NullEventPublisher());
        $categories = new DoctrineCategoryRepository($em, new NullEventPublisher());
        $locales = new ConfiguredLocales(['fr', 'en'], 'fr');
        $clock = new class implements ClockInterface {
            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-12-23 10:00:00');
            }
        };
        $slugger = new AsciiSlugGenerator();

        $painting = (new CreateCategoryHandler($categories, $slugger, $locales, $clock))(new CreateCategoryCommand('Peinture à l’huile'));
        self::assertSame('peinture-a-l-huile', $painting->slug->value());
        self::assertSame('fr', $painting->locale->value());
        $paintingEn = (new TranslateCategoryHandler($categories, $locales, $clock))(new TranslateCategoryCommand($painting->id, LocaleVO::fromString('en')));

        // Filed from the English version: the work keeps the original.
        $work = (new CreateWorkHandler($works, $categories, $slugger, $locales, $clock))(new CreateWorkCommand('Le Port', null, null, $paintingEn->id));
        self::assertNotNull($work->category);
        self::assertTrue($work->category->equals($painting->id));
        self::assertSame(0, $work->position);
        $second = (new CreateWorkHandler($works, $categories, $slugger, $locales, $clock))(new CreateWorkCommand('La Mer'));
        self::assertSame(1, $second->position);
        (new CategorizeWorkHandler($works, $categories, $clock))(new CategorizeWorkCommand($second->id, $painting->id));

        try {
            (new CreateWorkHandler($works, $categories, $slugger, $locales, $clock))(new CreateWorkCommand('Le port'));
            self::fail('Two works at one address.');
        } catch (SlugAlreadyUsedException) {
        }

        $translate = new TranslateWorkHandler($works, $locales, $clock);
        $translation = $translate(new TranslateWorkCommand($work->id, LocaleVO::fromString('en')));
        try {
            $translate(new TranslateWorkCommand($translation->id, LocaleVO::fromString('en')));
            self::fail('Two versions in one language.');
        } catch (TranslationExistsException) {
        }

        $deleteCategory = new DeleteCategoryHandler($categories, $works);
        $deleteWork = new DeleteWorkHandler($works);
        try {
            $deleteWork(new DeleteWorkCommand($work->id));
            self::fail('An original went before its translations.');
        } catch (HasTranslationsException $e) {
            self::assertSame(['en'], $e->locales);
        }
        $deleteWork(new DeleteWorkCommand($translation->id));
        $deleteWork(new DeleteWorkCommand($work->id));

        // Its translation goes freely; the original waits for its works.
        $deleteCategory(new DeleteCategoryCommand($paintingEn->id));
        try {
            $deleteCategory(new DeleteCategoryCommand($painting->id));
            self::fail('A category went with a work filed under it.');
        } catch (CategoryInUseException $e) {
            self::assertSame(1, $e->works);
        }
        $deleteWork(new DeleteWorkCommand($second->id));
        $deleteCategory(new DeleteCategoryCommand($painting->id));
        $em->clear();
        self::assertNull($categories->findById($painting->id));
        self::assertSame(0, $works->count());
        $em->getConnection()->close();
    }
}
