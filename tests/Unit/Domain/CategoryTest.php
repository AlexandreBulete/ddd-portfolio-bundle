<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Unit\Domain;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryMoved;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryRewritten;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategoryTranslated;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CategoryTest extends TestCase
{
    #[Test]
    public function a_category_is_renamed_moved_and_translated(): void
    {
        $at = new \DateTimeImmutable('2026-12-23 10:00:00');
        $category = Category::create(CategoryId::generate(), ' Drawing ', Slug::fromString('drawing'), '  ', LocaleVO::fromString('en'), 0, $at);
        self::assertSame('Drawing', $category->name);
        self::assertNull($category->description);
        $category->releaseEvents();

        $category->rewrite('Drawing', null, $at);
        self::assertSame([], $category->releaseEvents());
        $category->rewrite('Drawings', 'Ink and pencil.', $at);
        $category->moveTo(2);
        $events = $category->releaseEvents();
        self::assertInstanceOf(CategoryRewritten::class, $events[0]);
        self::assertInstanceOf(CategoryMoved::class, $events[1]);

        $french = $category->translateInto(CategoryId::generate(), LocaleVO::fromString('fr'), $at);
        self::assertSame('Drawings', $french->name);
        self::assertSame(2, $french->position);
        self::assertTrue($french->originalId()->equals($category->id));
        self::assertInstanceOf(CategoryTranslated::class, $french->releaseEvents()[1]);
    }

    #[Test]
    public function a_name_is_never_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Category::create(CategoryId::generate(), ' ', Slug::fromString('x'), null, LocaleVO::fromString('en'), 0, new \DateTimeImmutable());
    }
}
