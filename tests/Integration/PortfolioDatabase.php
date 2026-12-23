<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Integration;

use AlexandreBulete\DddDoctrineBridge\Locale\LocaleColumnDefault;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Migrations\Version20261223100000;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\CategoryIdType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\FactsType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\ImagesType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\SlugType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\WorkIdType;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\Driver\SimplifiedXmlDriver;
use Doctrine\ORM\ORMSetup;
use Psr\Log\NullLogger;

/**
 * A database migrated the way an application migrates it: SQLite in memory,
 * or the one given by DDD_TEST_DATABASE_URL.
 */
final class PortfolioDatabase
{
    public const string DEFAULT_LOCALE = 'fr';

    private const array TYPES = [
        WorkIdType::NAME => WorkIdType::class,
        CategoryIdType::NAME => CategoryIdType::class,
        SlugType::NAME => SlugType::class,
        LocaleType::NAME => LocaleType::class,
        FactsType::NAME => FactsType::class,
        ImagesType::NAME => ImagesType::class,
    ];

    public static function migrated(): EntityManagerInterface
    {
        foreach (self::TYPES as $name => $class) {
            if (!Type::hasType($name)) {
                Type::addType($name, $class);
            }
        }

        $config = ORMSetup::createConfiguration(true);
        $config->setMetadataDriverImpl(new SimplifiedXmlDriver([
            dirname(__DIR__, 2) . '/src/Infrastructure/Doctrine/Mapping' => 'AlexandreBulete\DddPortfolioBundle\Domain\Model',
        ]));
        $config->enableNativeLazyObjects(true);
        $config->setSchemaAssetsFilter(static fn (string $asset): bool => str_starts_with($asset, 'portfolio_'));

        $connection = self::connect($config);
        $schemaManager = $connection->createSchemaManager();
        foreach ($schemaManager->listTableNames() as $table) {
            $schemaManager->dropTable($table);
        }

        // What `doctrine:migrations:migrate` does for a Schema API migration.
        $migration = new Version20261223100000($connection, new NullLogger(), self::DEFAULT_LOCALE);
        $from = $schemaManager->introspectSchema();
        $to = clone $from;
        $migration->up($to);
        foreach ($connection->getDatabasePlatform()->getAlterSchemaSQL($schemaManager->createComparator()->compareSchemas($from, $to)) as $sql) {
            $connection->executeStatement($sql);
        }

        $events = new EventManager();
        $events->addEventListener(Events::loadClassMetadata, new LocaleColumnDefault(self::DEFAULT_LOCALE, [Work::class, Category::class]));

        return new EntityManager($connection, $config, $events);
    }

    private static function connect(Configuration $config): Connection
    {
        $url = getenv('DDD_TEST_DATABASE_URL');
        $params = (new DsnParser([
            'pdo-sqlite' => 'pdo_sqlite',
            'postgresql' => 'pdo_pgsql',
            'mysql' => 'pdo_mysql',
        ]))->parse(is_string($url) && $url !== '' ? $url : 'pdo-sqlite:///:memory:');

        return DriverManager::getConnection($params, $config);
    }
}
