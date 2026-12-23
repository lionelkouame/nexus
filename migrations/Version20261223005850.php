<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Improvement plans of the organisations (issue #132, LOT 04 § 1): suggestions, actions, proofs and
 * history.
 */
final class Version20261223005850 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Improvement plans: suggestions, actions, proofs and history';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE action_proofs (action_id UUID NOT NULL, round INT NOT NULL, reference VARCHAR NOT NULL, added_by UUID NOT NULL, added_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_action_proofs_action ON action_proofs (action_id)');
        $this->addSql('CREATE TABLE plan_actions (organisation_id UUID NOT NULL, suggestion_id UUID NOT NULL, title VARCHAR NOT NULL, responsible_id UUID NOT NULL, due_on VARCHAR DEFAULT NULL, initial_due_on VARCHAR DEFAULT NULL, expected_proof VARCHAR NOT NULL, related_item VARCHAR DEFAULT NULL, accepted_by UUID NOT NULL, accepted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, completion VARCHAR(20) NOT NULL, round INT NOT NULL, declared_by UUID DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_plan_actions_organisation ON plan_actions (organisation_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_plan_actions_suggestion ON plan_actions (suggestion_id)');
        $this->addSql('CREATE TABLE plan_events (organisation_id UUID NOT NULL, subject_id UUID NOT NULL, kind VARCHAR(40) NOT NULL, note TEXT DEFAULT NULL, actor_id UUID NOT NULL, occurred_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_plan_events_organisation ON plan_events (organisation_id, occurred_at)');
        $this->addSql('CREATE TABLE plan_suggestions (organisation_id UUID NOT NULL, origin VARCHAR(20) NOT NULL, title VARCHAR NOT NULL, content TEXT NOT NULL, nature VARCHAR(30) NOT NULL, finding VARCHAR(20) NOT NULL, reference VARCHAR DEFAULT NULL, published_on VARCHAR DEFAULT NULL, source_change_id UUID DEFAULT NULL, lesson_id UUID DEFAULT NULL, applicability TEXT DEFAULT NULL, limits TEXT DEFAULT NULL, justification TEXT DEFAULT NULL, submitted_by UUID NOT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, decision_reason TEXT DEFAULT NULL, review_on VARCHAR DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_plan_suggestions_organisation ON plan_suggestions (organisation_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE action_proofs');
        $this->addSql('DROP TABLE plan_actions');
        $this->addSql('DROP TABLE plan_events');
        $this->addSql('DROP TABLE plan_suggestions');
    }
}
