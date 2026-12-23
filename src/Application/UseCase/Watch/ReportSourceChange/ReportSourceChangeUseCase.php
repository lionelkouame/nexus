<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ReportSourceChange;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\Service\Watch\WatchJournal;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\SourceChange;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\ChangeDates;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * A coordinator reports a change seen in an authorised source. It stays to verify, and the active
 * reference does not move. Dates that are not known stay empty: none is deduced.
 *
 * @implements UseCaseInterface<ReportSourceChangeRequest, ReportSourceChangeResponse>
 */
final readonly class ReportSourceChangeUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
        private WatchJournal $journal,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ReportSourceChangeRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws WatchedSourceNotFoundException
     * @throws InvalidWatchException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ReportSourceChangeResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $source = $this->presenter->load($actor, $request->sourceId, HabilitationRole::Coordinator);
        $nature = ChangeNature::tryFrom($request->nature) ?? throw new InvalidValueException('The nature must be publication, proposal, modification, rectification or repeal.');
        $limits = null === $request->limits || '' === trim($request->limits) ? null : new Text($request->limits, 2000);
        $dates = new ChangeDates(self::day($request->publishedOn), self::day($request->inForceOn), self::day($request->appliesOn), self::day($request->transposedBy));
        $now = $this->clock->now();
        $change = new SourceChange(SourceChangeId::make($this->idGenerator->generate()), $source->id(), $source->takeNextChangeNumber(), $nature, new Label($request->reference), new Text($request->summary, 5000), $limits, $dates, $actor->id(), $now);
        $source->recordCheck(true, $now);
        $this->journal->record($source, null, [$change], null, $actor->id(), $now);

        return new ReportSourceChangeResponse($this->presenter->present($actor, $source));
    }

    /**
     * @throws InvalidValueException
     */
    private static function day(?string $value): ?Day
    {
        return null === $value || '' === $value ? null : new Day($value);
    }
}
