<?php

declare(strict_types=1);

namespace App\Application\Service\Watch;

use App\Domain\Entity\SourceChange;
use App\Domain\Entity\SourceEvent;
use App\Domain\Entity\WatchedSource;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\SourceEventId;
use App\Domain\ValueObject\Watch\SourceEventKind;

/**
 * Saves a watched source, the changes a decision touched and their history, all together or not
 * at all: no step of the watch goes untraced.
 */
final readonly class WatchJournal
{
    public function __construct(
        private WatchedSourceRepositoryInterface $sources,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @param SourceEventKind|null $kind    what happened to the source itself, if anything did
     * @param list<SourceChange>   $changes each traced under the status it has reached
     */
    public function record(WatchedSource $source, ?SourceEventKind $kind, array $changes, ?Text $note, AccountId $actorId, \DateTimeImmutable $now): void
    {
        $this->transaction->run(function () use ($source, $kind, $changes, $note, $actorId, $now): void {
            $this->sources->save($source);
            if (null !== $kind) {
                $this->sources->addEvent(new SourceEvent(SourceEventId::make($this->idGenerator->generate()), $source->id(), $kind, null, $note, $actorId, $now));
            }
            foreach ($changes as $change) {
                $this->sources->saveChange($change);
                $this->sources->addEvent(new SourceEvent(SourceEventId::make($this->idGenerator->generate()), $source->id(), SourceEventKind::of($change->status()), $change->number(), $note, $actorId, $now));
            }
        });
    }
}
