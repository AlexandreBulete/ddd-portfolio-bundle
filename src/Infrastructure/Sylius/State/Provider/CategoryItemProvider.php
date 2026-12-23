<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategory\FindCategoryQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategoryVersions\FindCategoryVersionsQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

final readonly class CategoryItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private PublicPages $publicPages,
        private LocalesInterface $locales,
    ) {}

    public function provide(Operation $operation, Context $context): ?CategoryResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id');
        if ($id === null || $id === '') {
            return null;
        }

        /** @var Category $category */
        $category = $this->queryBus->ask(new FindCategoryQuery(CategoryId::fromString($id)));

        $resource = CategoryResource::fromModel($category);
        $resource->publicUrl = $this->publicPages->url(PublicPages::CATEGORY, $category->slug->value(), $category->locale->value(), category: $category->originalId());
        if ($this->locales->isMultilingual()) {
            /** @var list<Category> $versions */
            $versions = $this->queryBus->ask(new FindCategoryVersionsQuery($category->id));
            $present = [];
            foreach ($versions as $version) {
                $present[] = $version->locale->value();
                $resource->versions[] = new TranslationVersion((string) $version->id, $version->locale->value(), $version->name, true, $version->id->equals($category->id));
            }
            foreach ($this->locales->enabled() as $locale) {
                if (!in_array($locale->value(), $present, true)) {
                    $resource->missingLocales[] = $locale->value();
                }
            }
        }

        return $resource;
    }
}
