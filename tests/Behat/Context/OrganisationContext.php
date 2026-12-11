<?php

declare(strict_types=1);

namespace App\Tests\Behat\Context;

use App\Tests\Support\HabilitationFactory;
use App\Tests\Support\SkillFactory;
use App\Tests\Support\StructureFactory;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;

/**
 * Builds the ADESS network. Each structure id is remembered as
 * {structure_<CODE>} (dashes become underscores), e.g. {structure_ADESS_FR}.
 */
final readonly class OrganisationContext implements Context
{
    public function __construct(
        private StructureFactory $structures,
        private HabilitationFactory $habilitations,
        private SkillFactory $skills,
        private SharedStorage $storage,
    ) {}

    #[Given('le réseau suivant existe :')]
    public function theNetworkExists(TableNode $table): void
    {
        $internationalId = null;
        foreach ($table->getColumnsHash() as $row) {
            $international = 'internationale' === $row['type'];
            $structureId = $this->structures->create(
                $row['code'],
                $row['nom'],
                array_map('trim', explode(',', $row['langues'])),
                $international ? null : $row['pays'],
                $international ? null : $internationalId,
            );
            if ($international) {
                $internationalId = $structureId;
            }
            $this->storage->set(self::key($row['code']), $structureId);
        }
    }

    #[Given('les habilitations suivantes existent :')]
    public function habilitationsExist(TableNode $table): void
    {
        $roles = ['membre' => 'member', 'coordinateur' => 'coordinator', 'administrateur' => 'admin'];
        foreach ($table->getColumnsHash() as $row) {
            $id = $this->habilitations->grant($row['email'], $this->storage->get(self::key($row['structure'])), $roles[$row['rôle']] ?? $row['rôle']);
            $this->storage->set('habilitation_'.AuthContext::key($row['email']).'_'.self::key($row['structure']), $id);
        }
    }

    #[Given('le référentiel de compétences contient :')]
    public function skillsExist(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $this->skills->create($row['code'], $row['libellé'], $row['libellé anglais'] ?? null);
        }
    }

    #[Given('les compétences vérifiées suivantes existent :')]
    public function verifiedSkillsExist(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $this->skills->verified($row['email'], $row['compétence']);
        }
    }

    public static function key(string $code): string
    {
        return 'structure_'.str_replace('-', '_', strtoupper($code));
    }
}
