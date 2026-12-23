<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle;

use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\CategoryIdType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\FactsType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\ImagesType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\SlugType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\WorkIdType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicRouteResolverInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo\CategorySeoSubject;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo\WorkSeoContent;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * A portfolio: works (drawings, paintings, apps…) with their pictures and
 * facts, filed under categories, written per language in a Sylius back
 * office, read on the site through public queries, handed to Claude through
 * MCP tools.
 *
 * @phpstan-type PortfolioConfig array{admin: array{enabled: bool}, public_routes: array{work: ?string, category: ?string}}
 */
final class DddPortfolioBundle extends AbstractBundle
{
    protected string $extensionAlias = 'portfolio';

    private const string MCP_BUNDLE = 'AlexandreBulete\\DddMcpBundle\\DddMcpBundle';
    private const string SEO_BUNDLE = 'AlexandreBulete\\DddSeoBundle\\DddSeoBundle';
    private const string MENU_BUNDLE = 'AlexandreBulete\\DddMenuBundle\\DddMenuBundle';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('admin')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Sylius back-office screens. Turn off for a headless deployment.')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('public_routes')
                    ->info('The routes of a work and of a category on the site, each taking a "slug": the back office, the sitemap and the menus link to them.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('work')->defaultNull()->end()
                        ->scalarNode('category')->defaultNull()->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var PortfolioConfig $config */
        $container->import($this->getPath() . '/config/services.php');
        $container->services()->get(PublicPages::class)
            ->arg('$routes', $config['public_routes'])
            ->arg('$resolver', service(PublicRouteResolverInterface::class)->nullOnInvalid());
        if ($config['admin']['enabled']) {
            $container->import($this->getPath() . '/config/services_admin.php');
        }
        if (self::has($builder, DoctrineMigrationsBundle::class)) {
            $container->import($this->getPath() . '/config/services_migrations.php');
        }
        if (self::has($builder, self::MCP_BUNDLE)) {
            $container->import($this->getPath() . '/config/services_mcp.php');
        }
        if (self::has($builder, self::SEO_BUNDLE)) {
            $container->import($this->getPath() . '/config/services_seo.php');
        }
        if (self::has($builder, self::MENU_BUNDLE)) {
            $container->import($this->getPath() . '/config/services_menu.php');
        }
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('doctrine', [
            'dbal' => ['types' => [
                WorkIdType::NAME => WorkIdType::class,
                CategoryIdType::NAME => CategoryIdType::class,
                SlugType::NAME => SlugType::class,
                LocaleType::NAME => LocaleType::class,
                FactsType::NAME => FactsType::class,
                ImagesType::NAME => ImagesType::class,
            ]],
            'orm' => [
                'mappings' => [
                    'Portfolio' => [
                        'type' => 'xml',
                        'is_bundle' => false,
                        'dir' => $this->getPath() . '/src/Infrastructure/Doctrine/Mapping',
                        'prefix' => 'AlexandreBulete\\DddPortfolioBundle\\Domain\\Model',
                        'alias' => 'Portfolio',
                    ],
                ],
            ],
        ]);
        if (self::has($builder, DoctrineMigrationsBundle::class)) {
            $builder->prependExtensionConfig('doctrine_migrations', ['enable_service_migrations' => true]);
        }
        $builder->prependExtensionConfig('framework', [
            'translator' => ['paths' => [$this->getPath() . '/translations']],
        ]);

        $admin = self::adminEnabled($builder);
        if ($admin) {
            // DddSyliusBundle only globs the application's own resources.
            $builder->prependExtensionConfig('sylius_resource', [
                'mapping' => ['paths' => [$this->getPath() . '/src/Infrastructure/Sylius/Resource']],
            ]);
        }
        if (self::has($builder, self::SEO_BUNDLE)) {
            $builder->prependExtensionConfig('seo', self::seoDefaults($admin));
        }
    }

    /**
     * What the SEO screens edit for the works and the categories, and the
     * back-office forms that get a SEO block. The application may add to
     * each kind.
     *
     * @return array<string, mixed>
     */
    private static function seoDefaults(bool $admin): array
    {
        $config = ['kinds' => [
            WorkSeoContent::KIND => [
                'label' => 'portfolio.seo.kind.work',
                'variables' => ['title' => 'portfolio.seo.variable.work_title', 'category' => 'portfolio.seo.variable.category', 'site' => 'portfolio.seo.variable.site'],
                'preview' => ['title' => ['title'], 'description' => ['summary', 'description']],
            ],
            CategorySeoSubject::KIND => [
                'label' => 'portfolio.seo.kind.category',
                'variables' => ['title' => 'portfolio.seo.variable.category_name', 'site' => 'portfolio.seo.variable.site'],
                'preview' => ['title' => ['name'], 'description' => ['description']],
            ],
        ]];
        if ($admin) {
            $config['forms'] = [
                'AlexandreBulete\\DddPortfolioBundle\\Infrastructure\\Symfony\\Form\\WorkType' => WorkSeoContent::KIND,
                'AlexandreBulete\\DddPortfolioBundle\\Infrastructure\\Symfony\\Form\\CategoryType' => CategorySeoSubject::KIND,
            ];
        }

        return $config;
    }

    /**
     * Before the config tree is processed: the default (on) needs its own
     * fallback here.
     */
    private static function adminEnabled(ContainerBuilder $builder): bool
    {
        /** @var list<array<string, mixed>> $configs */
        $configs = $builder->getExtensionConfig('portfolio');
        $enabled = true;
        foreach ($configs as $config) {
            $admin = $config['admin'] ?? null;
            if (is_array($admin) && is_bool($admin['enabled'] ?? null)) {
                $enabled = $admin['enabled'];
            }
        }

        return $enabled;
    }

    /**
     * The MCP server, the SEO screens and the menus are suggestions: what
     * needs them loads only when they are there.
     */
    private static function has(ContainerBuilder $builder, string $bundle): bool
    {
        /** @var array<string, class-string> $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        return in_array($bundle, $bundles, true);
    }
}
