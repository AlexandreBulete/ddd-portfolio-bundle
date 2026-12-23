<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddDoctrineBridge\Type\GuidType;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

final class WorkIdType extends GuidType
{
    public const string NAME = 'portfolio_work_id';

    protected string $name = self::NAME;
    protected string $voClass = WorkId::class;
}
