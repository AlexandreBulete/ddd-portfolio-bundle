<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeCategorySlug\ChangeCategorySlugCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\MoveCategory\MoveCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteCategory\RewriteCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Symfony\Component\Uid\Ulid;
use Webmozart\Assert\Assert;

final readonly class UpdateCategoryProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): CategoryResource
    {
        Assert::isInstanceOf($data, CategoryResource::class);
        Assert::isInstanceOf($data->id, Ulid::class);
        Assert::stringNotEmpty($data->name);

        $id = CategoryId::fromUlid($data->id);
        /** @var Category $category */
        $category = $this->commandBus->dispatch(new RewriteCategoryCommand($id, $data->name, $data->description));
        if ($data->slug !== null && $data->slug !== '' && $data->slug !== $category->slug->value()) {
            /** @var Category $category */
            $category = $this->commandBus->dispatch(new ChangeCategorySlugCommand($id, Slug::fromString($data->slug)));
        }
        if ($data->position !== null && $data->position !== $category->position) {
            /** @var Category $category */
            $category = $this->commandBus->dispatch(new MoveCategoryCommand($id, $data->position));
        }

        return CategoryResource::fromModel($category);
    }
}
