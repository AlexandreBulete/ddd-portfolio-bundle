<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateCategory\CreateCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\MoveCategory\MoveCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Webmozart\Assert\Assert;

final readonly class CreateCategoryProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): CategoryResource
    {
        Assert::isInstanceOf($data, CategoryResource::class);
        Assert::stringNotEmpty($data->name);

        /** @var Category $category */
        $category = $this->commandBus->dispatch(new CreateCategoryCommand(
            name: $data->name,
            slug: $data->slug !== null && $data->slug !== '' ? Slug::fromString($data->slug) : null,
            description: $data->description,
        ));
        if ($data->position !== null && $data->position !== $category->position) {
            /** @var Category $category */
            $category = $this->commandBus->dispatch(new MoveCategoryCommand($category->id, $data->position));
        }

        return CategoryResource::fromModel($category);
    }
}
