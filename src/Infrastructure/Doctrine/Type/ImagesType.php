<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;

/**
 * A work's pictures, in order, as a JSON list of ids in a text column. Text
 * so that finding the works showing a picture is a LIKE on every database.
 */
final class ImagesType extends Type
{
    public const string NAME = 'portfolio_images';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getClobTypeDeclarationSQL($column);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('A work\'s pictures are a list of ImageId.');
        }

        return json_encode(array_map(static function (mixed $image): string {
            if (!$image instanceof ImageId) {
                throw new \InvalidArgumentException('A work\'s pictures are a list of ImageId.');
            }

            return self::stored($image);
        }, array_values($value)), \JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<ImageId>
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (!is_string($value)) {
            throw ValueNotConvertible::new($value, self::NAME);
        }

        try {
            $decoded = json_decode($value, true, 2, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw ValueNotConvertible::new($value, self::NAME, null, $e);
        }
        if (!is_array($decoded)) {
            throw ValueNotConvertible::new($value, self::NAME);
        }

        $images = [];
        foreach ($decoded as $id) {
            if (is_string($id)) {
                $images[] = ImageId::fromString($id);
            }
        }

        return $images;
    }

    /**
     * How an id is written in the column: what a search for it looks for.
     */
    public static function stored(ImageId $image): string
    {
        return $image->toRfc4122();
    }
}
