<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateWork\CreateWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\FeatureWork\FeatureWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\MoveWork\MoveWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\PublishWork\PublishWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteWork\RewriteWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Webmozart\Assert\Assert;

/**
 * Started, written, given its pictures, placed, then put forward and online
 * when asked.
 */
final readonly class CreateWorkProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private WorkImages $images,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): WorkResource
    {
        Assert::isInstanceOf($data, WorkResource::class);
        Assert::stringNotEmpty($data->title);

        /** @var Work $work */
        $work = $this->commandBus->dispatch(new CreateWorkCommand(
            title: $data->title,
            slug: $data->slug !== null && $data->slug !== '' ? Slug::fromString($data->slug) : null,
            category: $data->category !== null && $data->category !== '' ? CategoryId::fromString($data->category) : null,
        ));
        /** @var Work $work */
        $work = $this->commandBus->dispatch(new RewriteWorkCommand(
            $work->id,
            $data->title,
            $data->summary,
            $data->description ?? '',
            $data->year,
            WorkResource::parseFacts($data->facts),
            $data->link,
        ));
        $work = $this->images->save($work, $data->gallery);
        if ($data->position !== null && $data->position !== $work->position) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new MoveWorkCommand($work->id, $data->position));
        }
        if ($data->featured) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new FeatureWorkCommand($work->id, true));
        }
        if ($data->published) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new PublishWorkCommand($work->id));
        }

        return WorkResource::fromModel($work);
    }
}
