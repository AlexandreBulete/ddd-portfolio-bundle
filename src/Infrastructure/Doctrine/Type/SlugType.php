<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddDoctrineBridge\Type\VarcharType;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;

final class SlugType extends VarcharType
{
    public const string NAME = 'portfolio_slug';

    protected string $name = self::NAME;
    protected int $length = Slug::MAX_LENGTH;
    protected string $voClass = Slug::class;
}
