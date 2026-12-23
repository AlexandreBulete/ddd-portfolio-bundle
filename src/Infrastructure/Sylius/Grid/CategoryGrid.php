<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
use AlexandreBulete\DddSyliusBundle\Grid\ChecksField;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Grid\TranslationsField;
use Sylius\Bundle\GridBundle\Builder\Action\CreateAction;
use Sylius\Bundle\GridBundle\Builder\Action\DeleteAction;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Bundle\GridBundle\Grid\ResourceAwareGridInterface;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

class CategoryGrid extends AbstractGrid implements ResourceAwareGridInterface
{
    public function __construct(
        private readonly LocalesInterface $locales,
    ) {}

    public static function getName(): string
    {
        return self::class;
    }

    public function buildGrid(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->setProvider(CategoryGridProvider::class)
            ->orderBy('position', 'asc')
            ->addField(StringField::create('position')->setLabel('portfolio.category.position')->setSortable(true))
            ->addField(StringField::create('name')->setLabel('portfolio.category.name')->setSortable(true));
        if ($this->locales->isMultilingual()) {
            $gridBuilder
                ->addFilter(LocaleFilter::create($this->locales, 'portfolio.locale'))
                ->addField(StringField::create('locale')->setLabel('portfolio.locale'))
                ->addField(TranslationsField::create('portfolio_admin_category_update'))
                // Its only checks are those of its translations.
                ->addField(ChecksField::create());
        }
        $gridBuilder
            ->addField(StringField::create('slug')->setLabel('portfolio.slug.label'))
            ->addActionGroup(MainActionGroup::create(CreateAction::create()))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create(), DeleteAction::create()))
        ;
    }

    public function getResourceClass(): string
    {
        return CategoryResource::class;
    }
}
