<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Media;

use AlexandreBulete\DddMediaBundle\Domain\Service\MediaUsageInterface;
use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Tells the media library which works show a picture, in any language, so
 * that it is not deleted from under them.
 */
final readonly class WorkImageUsage implements MediaUsageInterface
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private TranslatorInterface $translator,
    ) {}

    public function usagesOf(MediaId $id): array
    {
        return array_map(
            fn (Work $work): string => $this->translator->trans('portfolio.work.image_usage', ['%title%' => $work->title, '%locale%' => strtoupper($work->locale->value())]),
            $this->works->showing(ImageId::fromString((string) $id)),
        );
    }
}
