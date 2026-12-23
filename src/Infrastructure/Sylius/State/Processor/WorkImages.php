<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\Galleries;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryChange;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryInput;
use AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeWorkImages\ChangeWorkImagesCommand;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;

/**
 * The gallery field of a work's form, saved: new texts, the new order, the
 * files sent, then the pictures taken off let go once the work no longer
 * shows them (a picture another work shows stays in the library).
 */
final readonly class WorkImages
{
    public function __construct(
        private Galleries $galleries,
        private CommandBusInterface $commandBus,
    ) {}

    public function save(Work $work, ?GalleryInput $gallery): Work
    {
        if ($gallery === null) {
            return $work;
        }

        $change = $this->galleries->save($gallery);
        /** @var Work $work */
        $work = $this->commandBus->dispatch(new ChangeWorkImagesCommand(
            $work->id,
            array_map(static fn (MediaId $id): ImageId => ImageId::fromString((string) $id), $change->ids),
        ));
        $this->galleries->release($change);

        return $work;
    }

    /**
     * After a work is deleted: its pictures go, unless shown elsewhere.
     */
    public function releaseAll(?GalleryInput $gallery): void
    {
        if ($gallery === null) {
            return;
        }

        $this->galleries->release(new GalleryChange([], array_map(static fn ($item): MediaId => MediaId::fromString($item->id), $gallery->items)));
    }
}
