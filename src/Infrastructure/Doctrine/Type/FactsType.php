<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;

/**
 * A work's facts, in order, as JSON in a text column: `[{"label": …,
 * "value": …}]`. Text rather than a JSON column: the same on every
 * database, and nothing queries inside it.
 */
final class FactsType extends Type
{
    public const string NAME = 'portfolio_facts';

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
            throw new \InvalidArgumentException('A work\'s facts are a list of Fact.');
        }

        return json_encode(array_map(static function (mixed $fact): array {
            if (!$fact instanceof Fact) {
                throw new \InvalidArgumentException('A work\'s facts are a list of Fact.');
            }

            return ['label' => $fact->label, 'value' => $fact->value];
        }, array_values($value)), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return list<Fact>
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
            $decoded = json_decode($value, true, 4, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw ValueNotConvertible::new($value, self::NAME, null, $e);
        }
        if (!is_array($decoded)) {
            throw ValueNotConvertible::new($value, self::NAME);
        }

        $facts = [];
        foreach ($decoded as $fact) {
            if (is_array($fact) && is_string($fact['label'] ?? null) && is_string($fact['value'] ?? null)) {
                $facts[] = new Fact($fact['label'], $fact['value']);
            }
        }

        return $facts;
    }
}
