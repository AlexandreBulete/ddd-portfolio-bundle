<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddDoctrineBridge\Type\GuidType;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

final class CategoryIdType extends GuidType
{
    public const string NAME = 'portfolio_category_id';

    protected string $name = self::NAME;
    protected string $voClass = CategoryId::class;
}
