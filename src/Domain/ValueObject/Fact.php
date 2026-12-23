<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Domain\ValueObject;

/**
 * One free fact of a work, as its author words it: "technique: watercolour",
 * "format: A3", "stack: Symfony". No list of known labels: a drawing and an
 * app do not share their facts.
 */
final readonly class Fact
{
    public const int LABEL_MAX_LENGTH = 60;
    public const int VALUE_MAX_LENGTH = 200;

    public string $label;
    public string $value;

    public function __construct(string $label, string $value)
    {
        $label = trim($label);
        $value = trim($value);
        if ($label === '' || mb_strlen($label) > self::LABEL_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A fact\'s label is 1 to %d characters long.', self::LABEL_MAX_LENGTH));
        }
        if ($value === '' || mb_strlen($value) > self::VALUE_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A fact\'s value is 1 to %d characters long.', self::VALUE_MAX_LENGTH));
        }

        $this->label = $label;
        $this->value = $value;
    }

    public function equals(self $other): bool
    {
        return $this->label === $other->label && $this->value === $other->value;
    }
}
