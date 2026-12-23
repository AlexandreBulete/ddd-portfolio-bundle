<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddDoctrineBridge\Type\VarcharType;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

final class LocaleType extends VarcharType
{
    public const string NAME = 'portfolio_locale';

    protected string $name = self::NAME;
    protected int $length = 12;
    protected string $voClass = LocaleVO::class;
}
