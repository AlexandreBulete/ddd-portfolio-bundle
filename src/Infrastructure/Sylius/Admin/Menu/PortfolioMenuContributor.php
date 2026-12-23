<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Admin\Menu;

use AlexandreBulete\DddSyliusBundle\Admin\Menu\MenuContributorInterface;
use Knp\Menu\ItemInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * One "Portfolio" entry with its screens, each shown only to whom its list
 * query lets in.
 */
#[AutoconfigureTag('app.menu_contributor', ['priority' => 25])]
final readonly class PortfolioMenuContributor implements MenuContributorInterface
{
    public const string ROOT = 'portfolio';

    private const array SCREENS = [
        'portfolio_works' => ['portfolio_admin_work_index', 'portfolio.menu.works', 'portfolio.find_works'],
        'portfolio_categories' => ['portfolio_admin_category_index', 'portfolio.menu.categories', 'portfolio.find_categories'],
    ];

    public function __construct(
        private AuthorizationCheckerInterface $authorization,
    ) {}

    public function contribute(ItemInterface $menu): void
    {
        $root = null;
        foreach (self::SCREENS as $name => [$route, $label, $permission]) {
            if (!$this->authorization->isGranted($permission)) {
                continue;
            }
            $root ??= $menu->getChild(self::ROOT) ?? $menu->addChild(self::ROOT)
                ->setLabel('portfolio.menu.root')
                ->setLabelAttribute('icon', 'tabler:photo');
            $root->addChild($name, ['route' => $route])->setLabel($label);
        }
    }
}
