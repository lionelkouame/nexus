<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Reminders and reviews of the improvement plans, and notifications closed when they have no object
 * any more (issue #133, LOT 04 § 2).
 */
final class Version20261223011518 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Improvement plans: reviews and reminders; notifications without object';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE plan_reminders (organisation_id UUID NOT NULL, subject_id UUID NOT NULL, step VARCHAR(20) NOT NULL, reference_on VARCHAR NOT NULL, round INT NOT NULL, recipient_id UUID NOT NULL, notification_id UUID NOT NULL, sent_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, settled_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_plan_reminders_organisation ON plan_reminders (organisation_id)');
        $this->addSql('CREATE INDEX idx_plan_reminders_notification ON plan_reminders (notification_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_plan_reminders_step ON plan_reminders (subject_id, recipient_id, step, reference_on, round)');
        $this->addSql('CREATE TABLE plan_reviews (organisation_id UUID NOT NULL, kind VARCHAR(20) NOT NULL, title VARCHAR NOT NULL, last_reviewed_on VARCHAR DEFAULT NULL, next_review_on VARCHAR DEFAULT NULL, outcome TEXT DEFAULT NULL, follow_up TEXT DEFAULT NULL, created_by UUID NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_plan_reviews_organisation ON plan_reviews (organisation_id)');
        $this->addSql('ALTER TABLE notifications ADD closed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE plan_reminders');
        $this->addSql('DROP TABLE plan_reviews');
        $this->addSql('ALTER TABLE notifications DROP closed_at');
    }
}
