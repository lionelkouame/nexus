<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\DemoGame;
use App\Domain\Entity\DemoGuest;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Demonstration\DemoGuestNotFoundException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Demonstration\DemoGuestId;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The fictitious games and the accesses of their guests, apart from every real register.
 */
interface DemoGameRepositoryInterface
{
    public function save(DemoGame $game): void;

    /**
     * @throws DemoGameNotFoundException
     */
    public function get(DemoGameId $id): DemoGame;

    /**
     * @return list<DemoGame> from the most recent
     */
    public function ofStructure(StructureId $structureId): array;

    public function saveGuest(DemoGuest $guest): void;

    /**
     * @throws DemoGuestNotFoundException
     */
    public function getGuest(DemoGuestId $id): DemoGuest;

    /**
     * @return list<DemoGuest> from the most recent
     */
    public function guestsOf(DemoGameId $gameId): array;

    /**
     * @return list<DemoGuest> from the most recent
     */
    public function guestsOfAccount(AccountId $accountId): array;
}
