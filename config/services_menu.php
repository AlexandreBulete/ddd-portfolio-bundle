<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Loaded only when ddd-menu-bundle is installed: works and categories as
 * destinations of a menu link.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddPortfolioBundle\\Infrastructure\\Menu\\', dirname(__DIR__) . '/src/Infrastructure/Menu/');
};
