<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Unit\Infrastructure;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\FactsType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\ImagesType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StoredListsTest extends TestCase
{
    #[Test]
    public function facts_survive_the_column_in_order(): void
    {
        $type = new FactsType();
        $platform = new SQLitePlatform();

        $stored = $type->convertToDatabaseValue([new Fact('Stack', 'Symfony / Sylius'), new Fact('Année', 'été')], $platform);
        self::assertSame('[{"label":"Stack","value":"Symfony / Sylius"},{"label":"Année","value":"été"}]', $stored);
        $facts = $type->convertToPHPValue($stored, $platform);
        self::assertCount(2, $facts);
        self::assertTrue($facts[1]->equals(new Fact('Année', 'été')));
        self::assertCount(0, $type->convertToPHPValue(null, $platform));
    }

    #[Test]
    public function pictures_are_written_as_ids_a_search_can_find(): void
    {
        $type = new ImagesType();
        $platform = new SQLitePlatform();
        $image = ImageId::generate();

        $stored = $type->convertToDatabaseValue([$image], $platform);
        self::assertSame('["' . ImagesType::stored($image) . '"]', $stored);
        $images = $type->convertToPHPValue($stored, $platform);
        self::assertCount(1, $images);
        self::assertTrue($images[0]->equals($image));
    }

    #[Test]
    public function the_back_office_writes_one_fact_per_line(): void
    {
        $facts = WorkResource::parseFacts("Technique: watercolour\n\n Format : A3 \r\nLink: https://example.com");
        self::assertCount(3, $facts);
        self::assertSame('Format', $facts[1]->label);
        self::assertSame('https://example.com', $facts[2]->value);
        self::assertSame("Technique: watercolour\nFormat: A3\nLink: https://example.com", WorkResource::writeFacts($facts));
        self::assertCount(0, WorkResource::parseFacts(null));

        $this->expectException(\InvalidArgumentException::class);
        WorkResource::parseFacts('no colon here');
    }
}
