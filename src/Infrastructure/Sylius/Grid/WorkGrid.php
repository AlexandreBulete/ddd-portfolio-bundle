<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use AlexandreBulete\DddSyliusBundle\Grid\ChecksField;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Grid\TranslationsField;
use Sylius\Bundle\GridBundle\Builder\Action\CreateAction;
use Sylius\Bundle\GridBundle\Builder\Action\DeleteAction;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\DateTimeField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Bundle\GridBundle\Grid\ResourceAwareGridInterface;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

class WorkGrid extends AbstractGrid implements ResourceAwareGridInterface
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
            ->setProvider(WorkGridProvider::class)
            ->orderBy('position', 'asc')
            ->addField(StringField::create('position')->setLabel('portfolio.work.position')->setSortable(true))
            ->addField(TwigField::create('coverUrl', '@DddMedia/admin/thumbnail.html.twig')->setLabel('portfolio.work.cover'))
            ->addField(StringField::create('title')->setLabel('portfolio.work.title')->setSortable(true))
            ->addField(StringField::create('categoryName')->setLabel('portfolio.work.category'))
            ->addField(StringField::create('year')->setLabel('portfolio.work.year')->setSortable(true))
            ->addField(StringField::create('featuredMark')->setLabel('portfolio.work.featured'));
        // Languages only where there is a choice of them: the originals by
        // default, each with a badge per other language.
        if ($this->locales->isMultilingual()) {
            $gridBuilder
                ->addFilter(LocaleFilter::create($this->locales, 'portfolio.locale'))
                ->addField(StringField::create('locale')->setLabel('portfolio.locale'))
                ->addField(TranslationsField::create('portfolio_admin_work_update'));
        }
        $gridBuilder
            ->addField(ChecksField::create())
            ->addField(TwigField::create('published', '@DddSylius/admin/grid/field/status.html.twig')->setLabel('portfolio.work.status')->setPath('adminStatus')->setSortable(true, 'published'))
            ->addField(DateTimeField::create('updatedAt')->setLabel('portfolio.work.updated_at')->setSortable(true))
            ->addActionGroup(MainActionGroup::create(CreateAction::create()))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create(), DeleteAction::create()))
        ;
    }

    public function getResourceClass(): string
    {
        return WorkResource::class;
    }
}
