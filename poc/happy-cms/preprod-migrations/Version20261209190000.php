<?php

declare(strict_types=1);

namespace HappyCmsPreprodMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209190000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $database = $this->connection->getDatabase();
        $this->abortIf('preprod' !== getenv('APP_ENV') || '1' !== getenv('YOOWII_HAPPY_CMS_MIGRATION_APPROVED'), 'Explicit preproduction migration approval is required.');
        $this->abortIf(!is_string($database) || '' === $database || $database !== getenv('YOOWII_HAPPY_CMS_MIGRATION_DATABASE'), 'Database must match the explicitly approved target.');
        $this->addSql('ALTER TABLE sylius_happy_cms__page ADD yoowii_homepage_composition TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Homepage designation must be retained.');
    }
}
