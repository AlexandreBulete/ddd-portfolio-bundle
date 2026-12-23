<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Loaded only when ddd-seo-bundle is installed: the works and categories as
 * SEO subjects (checks, MCP) and as sitemap sources.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddPortfolioBundle\\Infrastructure\\Seo\\', dirname(__DIR__) . '/src/Infrastructure/Seo/');
};
