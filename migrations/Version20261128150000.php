<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align the Sylius promotion coupon tracking timestamp with Doctrine immutable datetime metadata.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'This migration requires MySQL or MariaDB.');
        $this->addSql("ALTER TABLE sylius_promotion_coupon CHANGE track_usage_since track_usage_since DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'This migration requires MySQL or MariaDB.');
        $this->addSql('ALTER TABLE sylius_promotion_coupon CHANGE track_usage_since track_usage_since DATETIME DEFAULT NULL');
    }
}
