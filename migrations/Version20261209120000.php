<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add status column to message table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "ALTER TABLE message
                ADD status VARCHAR(20) NOT NULL DEFAULT 'moderated'"
        );

        $this->addSql(
            "UPDATE message
                SET status = CASE
                    WHEN notification_sent = 1 THEN 'notified'
                    ELSE 'moderated'
                END"
        );

        $this->addSql(
            'ALTER TABLE message
                MODIFY status VARCHAR(20) NOT NULL'
        );

        $this->addSql('ALTER TABLE message DROP notification_sent');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE message
                ADD notification_sent TINYINT(1) NOT NULL DEFAULT 0'
        );

        $this->addSql(
            "UPDATE message
                SET notification_sent = CASE
                    WHEN status = 'notified' THEN 1
                    ELSE 0
                END"
        );

        $this->addSql('ALTER TABLE message DROP status');
    }
}
