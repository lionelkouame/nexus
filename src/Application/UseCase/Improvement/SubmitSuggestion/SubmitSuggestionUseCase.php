<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\SubmitSuggestion;

use App\Application\Service\Exercise\ExerciseAccess;
use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Improvement\PlanReferences;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Account;
use App\Domain\Entity\Lesson;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Exercise\ExerciseNotFoundException;
use App\Domain\Exception\Exercise\LessonNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\ExerciseRepositoryInterface;
use App\Domain\ValueObject\Exercise\LessonId;
use App\Domain\ValueObject\Exercise\LessonKind;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\SuggestionBasis;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Domain\ValueObject\Improvement\SuggestionOrigin;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * Adds a suggestion to the plan of an organisation: noted by one of its representatives, if need be
 * from an improvement of an exercise review they may read, or sent by an administrator of the
 * association, who is not told what becomes of it. It obliges the organisation to nothing. The
 * source is a reference in use in the association, copied as it is today, or a reference given in
 * words.
 *
 * @implements UseCaseInterface<SubmitSuggestionRequest, SubmitSuggestionResponse>
 */
final readonly class SubmitSuggestionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private PlanReferences $references,
        private ExerciseAccess $exerciseAccess,
        private ExerciseRepositoryInterface $exercises,
        private PlanJournal $journal,
        private PlanPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param SubmitSuggestionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidOrganisationException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     * @throws ComponentClosedException
     * @throws ExerciseNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): SubmitSuggestionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $organisation = $this->access->space($actor, $request->organisationId);
            if (!$this->access->represents($actor, $organisation)) {
                throw ActionNotAllowedException::representativesOnly();
            }
            $origin = SuggestionOrigin::Organisation;
        } catch (OrganisationNotFoundException) {
            $organisation = $this->access->slot($actor, $request->organisationId);
            $origin = SuggestionOrigin::Association;
        }
        $lesson = null;
        if (null !== $request->lessonId && '' !== $request->lessonId) {
            $lesson = $this->lesson($actor, $request->lessonId);
            $origin = SuggestionOrigin::ExerciseReview;
        }
        $change = null === $request->referenceId || '' === $request->referenceId ? null : $this->references->get($organisation, $request->referenceId);
        $basis = new SuggestionBasis(
            SuggestionNature::tryFrom($request->nature) ?? throw new InvalidValueException('Unknown nature.'),
            SuggestionFinding::tryFrom($request->finding) ?? throw new InvalidValueException('Unknown finding.'),
            $change?->reference() ?? (null === $request->reference || '' === trim($request->reference) ? null : new Label($request->reference)),
            $change?->dates()->publishedOn,
            $change?->id(),
            $lesson?->id(),
            self::text($request->applicability),
            self::text($request->limits) ?? $change?->limits(),
            self::text($request->justification),
        );
        $now = $this->clock->now();
        $suggestion = new PlanSuggestion(PlanSuggestionId::make($this->idGenerator->generate()), $organisation->id(), $origin, new Label($request->title), new Text($request->content, 5000), $basis, $actor->id(), $now);
        $this->journal->suggestion($suggestion, PlanEventKind::SuggestionReceived, null, $actor->id(), $now);

        return new SubmitSuggestionResponse($this->presenter->suggestion($suggestion));
    }

    /**
     * An improvement of an exercise review: read with the rights of the actor on the exercise.
     *
     * @throws InvalidPlanException
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws ExerciseNotFoundException
     */
    private function lesson(Account $actor, string $id): Lesson
    {
        try {
            $lesson = $this->exercises->getLesson(LessonId::make($id));
        } catch (InvalidValueException|LessonNotFoundException) {
            throw InvalidPlanException::unusableLesson();
        }
        $this->exerciseAccess->load($actor, $lesson->exerciseId()->value());
        if (LessonKind::Improvement !== $lesson->kind()) {
            throw InvalidPlanException::unusableLesson();
        }

        return $lesson;
    }

    /**
     * @throws InvalidValueException
     */
    private static function text(?string $value): ?Text
    {
        return null === $value || '' === trim($value) ? null : new Text($value, 2000);
    }
}
