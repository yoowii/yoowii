<?php

declare(strict_types=1);

namespace HappyCmsPocMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209190000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $database = $this->connection->getDatabase();
        $this->abortIf(!in_array(getenv('APP_ENV'), ['happy_poc', 'happy_integration'], true), 'Happy CMS migration requires an isolated integration environment.');
        $this->abortIf(!is_string($database) || 1 !== preg_match('/(?:^test_|_test$|_test_)/D', $database), 'Happy CMS migration requires a dedicated test database.');
        $this->addSql('ALTER TABLE sylius_happy_cms__page ADD yoowii_homepage_composition TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Homepage designation must be retained.');
    }
}
