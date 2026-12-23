<?php

declare(strict_types=1);

use AlexandreBulete\DddDoctrineBridge\Locale\LocaleColumnDefault;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\SlugGeneratorInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\DoctrineCategoryRepository;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\DoctrineWorkRepository;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\ImmediateEventPublisher;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Text\AsciiSlugGenerator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src';
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddPortfolioBundle\\', $src . '/')
        ->exclude([
            // Aggregates and value objects are never services.
            $src . '/Domain',
            $src . '/DddPortfolioBundle.php',
            // Doctrine instantiates types itself.
            $src . '/Infrastructure/Doctrine/Type',
            $src . '/Infrastructure/Doctrine/Mapping',
            // Conditional: services_migrations.php, services_admin.php,
            // services_mcp.php, services_seo.php, services_menu.php.
            $src . '/Infrastructure/Doctrine/Migrations',
            $src . '/Infrastructure/Sylius',
            $src . '/Infrastructure/Symfony',
            $src . '/Infrastructure/Mcp',
            $src . '/Infrastructure/Seo',
            $src . '/Infrastructure/Menu',
        ]);

    // ── Ports → adapters ────────────────────────────────────────────────────
    $services->alias(WorkRepositoryInterface::class, DoctrineWorkRepository::class);
    $services->alias(CategoryRepositoryInterface::class, DoctrineCategoryRepository::class);
    $services->alias(DomainEventPublisherInterface::class, ImmediateEventPublisher::class);
    $services->alias(SlugGeneratorInterface::class, AsciiSlugGenerator::class);

    $services->set('ddd_portfolio.locale_column_default', LocaleColumnDefault::class)
        ->args(['%kernel.default_locale%', [Work::class, Category::class]])
        ->tag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
};
