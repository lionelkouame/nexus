<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Every entity changed after its creation carries a version number (optimistic locking,
 * ADR 0024). The others are written once and never changed: a new entity must be added to one
 * list or the other, which forces the choice.
 */
final class OptimisticLockingMappingTest extends KernelTestCase
{
    /** Written once, never changed: insert-only records, or replaced by a new row. */
    private const array NEVER_CHANGED = [
        'ActionProof',
        'ActivityLogEntry',
        'AiUsage',
        'ArticleDecision',
        'Attestation',
        'BlogCategory',
        'DecisionRecord',
        'DocumentEvent',
        'ExceptionalAccessUse',
        'ExerciseParticipant',
        'ExpertCommitment',
        'Habilitation',
        'IndicatorDecision',
        'Inject',
        'Lesson',
        'Mission',
        'Notification',
        'OrganisationCheck',
        'OrganisationEvent',
        'PlanEvent',
        'PlanReexamination',
        'Project',
        'PublicationRevision',
        'Skill',
        'SourceEvent',
        'Structure',
        'StudyContributor',
    ];

    public function testEveryEntityChangedAfterItsCreationIsVersioned(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $unversioned = [];
        foreach ($entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            if (!$metadata->isVersioned) {
                $unversioned[] = $metadata->getReflectionClass()->getShortName();
            }
        }
        sort($unversioned);

        self::assertSame(self::NEVER_CHANGED, $unversioned, 'An entity changed after its creation must map a version field (ADR 0024).');
    }

    public function testTheVersionIsAnIntegerStartingAtOne(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $versioned = array_filter($entityManager->getMetadataFactory()->getAllMetadata(), static fn (ClassMetadata $metadata): bool => $metadata->isVersioned);
        self::assertCount(33, $versioned);
        foreach ($versioned as $metadata) {
            self::assertSame('version', $metadata->versionField, $metadata->getName());
            self::assertSame('integer', $metadata->getTypeOfField('version'), $metadata->getName());
        }
    }
}
