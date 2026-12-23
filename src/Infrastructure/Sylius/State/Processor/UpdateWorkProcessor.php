<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CategorizeWork\CategorizeWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeWorkSlug\ChangeWorkSlugCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\FeatureWork\FeatureWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\MoveWork\MoveWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\PublishWork\PublishWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteWork\RewriteWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\UnpublishWork\UnpublishWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWork\FindWorkQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Symfony\Component\Uid\Ulid;
use Webmozart\Assert\Assert;

/**
 * One form, several intents: each change is its own use case (the domain
 * skips what did not change). Taking a work offline comes first, putting it
 * online last.
 */
final readonly class UpdateWorkProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private QueryBusInterface $queryBus,
        private WorkImages $images,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): WorkResource
    {
        Assert::isInstanceOf($data, WorkResource::class);
        Assert::isInstanceOf($data->id, Ulid::class);
        Assert::stringNotEmpty($data->title);

        $id = WorkId::fromUlid($data->id);
        /** @var Work $work */
        $work = $this->queryBus->ask(new FindWorkQuery($id));

        if (!$data->published && $work->published) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new UnpublishWorkCommand($id));
        }
        /** @var Work $work */
        $work = $this->commandBus->dispatch(new RewriteWorkCommand($id, $data->title, $data->summary, $data->description ?? '', $data->year, WorkResource::parseFacts($data->facts), $data->link));
        if ($data->slug !== null && $data->slug !== '' && $data->slug !== $work->slug->value()) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new ChangeWorkSlugCommand($id, Slug::fromString($data->slug)));
        }
        $category = $data->category !== null && $data->category !== '' ? $data->category : null;
        if ($category !== ($work->category === null ? null : (string) $work->category)) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new CategorizeWorkCommand($id, $category === null ? null : CategoryId::fromString($category)));
        }
        $work = $this->images->save($work, $data->gallery);
        if ($data->position !== null && $data->position !== $work->position) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new MoveWorkCommand($id, $data->position));
        }
        if ($data->featured !== $work->featured) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new FeatureWorkCommand($id, $data->featured));
        }
        if ($data->published && !$work->published) {
            /** @var Work $work */
            $work = $this->commandBus->dispatch(new PublishWorkCommand($id));
        }

        return WorkResource::fromModel($work);
    }
}
