<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Migrations;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\LoggerInterface;

/**
 * Creates the works and their categories.
 *
 * DBAL's built-in types only, never the bundle's own: a migration is a
 * snapshot. The integration tests check that the result is the mapped schema
 * on PostgreSQL, MySQL and SQLite. The language columns default to the
 * site's default language, as the mapping says.
 */
final class Version20261223100000 extends AbstractMigration
{
    public function __construct(
        Connection $connection,
        LoggerInterface $logger,
        private readonly string $defaultLocale = 'en',
    ) {
        parent::__construct($connection, $logger);
    }

    public function getDescription(): string
    {
        return 'Portfolio: works and their categories, per language.';
    }

    public function up(Schema $schema): void
    {
        $category = $schema->createTable('portfolio_category');
        $category->addColumn('id', Types::GUID);
        $category->addColumn('name', Types::STRING, ['length' => 100]);
        $category->addColumn('slug', Types::STRING, ['length' => 190]);
        $category->addColumn('description', Types::STRING, ['length' => 1000, 'notnull' => false]);
        $category->addColumn('position', Types::INTEGER);
        $category->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $category->addColumn('updated_at', Types::DATETIME_IMMUTABLE);
        $category->addColumn('locale', Types::STRING, ['length' => 12, 'default' => $this->defaultLocale]);
        $category->addColumn('translation_of', Types::GUID, ['notnull' => false]);
        $category->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('id')->create());
        $category->addUniqueIndex(['locale', 'slug'], 'uniq_portfolio_category_locale_slug');
        $category->addUniqueIndex(['translation_of', 'locale'], 'uniq_portfolio_category_translation');

        $work = $schema->createTable('portfolio_work');
        $work->addColumn('id', Types::GUID);
        $work->addColumn('title', Types::STRING, ['length' => 200]);
        $work->addColumn('slug', Types::STRING, ['length' => 190]);
        $work->addColumn('summary', Types::STRING, ['length' => 500, 'notnull' => false]);
        $work->addColumn('description', Types::TEXT);
        $work->addColumn('year', Types::SMALLINT, ['notnull' => false]);
        $work->addColumn('facts', Types::TEXT);
        $work->addColumn('link', Types::STRING, ['length' => 500, 'notnull' => false]);
        $work->addColumn('category_id', Types::GUID, ['notnull' => false]);
        $work->addColumn('images', Types::TEXT);
        $work->addColumn('position', Types::INTEGER);
        $work->addColumn('featured', Types::BOOLEAN);
        $work->addColumn('published', Types::BOOLEAN);
        $work->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $work->addColumn('updated_at', Types::DATETIME_IMMUTABLE);
        $work->addColumn('locale', Types::STRING, ['length' => 12, 'default' => $this->defaultLocale]);
        $work->addColumn('translation_of', Types::GUID, ['notnull' => false]);
        $work->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('id')->create());
        $work->addUniqueIndex(['locale', 'slug'], 'uniq_portfolio_work_locale_slug');
        $work->addUniqueIndex(['translation_of', 'locale'], 'uniq_portfolio_work_translation');
        $work->addIndex(['published', 'locale', 'position'], 'idx_portfolio_work_order');
        $work->addIndex(['category_id'], 'idx_portfolio_work_category');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('portfolio_work');
        $schema->dropTable('portfolio_category');
    }
}
