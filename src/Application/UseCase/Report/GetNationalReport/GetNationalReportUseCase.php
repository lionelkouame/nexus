<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetNationalReport;

use App\Application\Service\Report\CollectiveFigures;
use App\Application\Service\Report\SharedFigures;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Organisation;
use App\Domain\Exception\Improvement\InvalidReportPeriodException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Report\IndicatorFigures;
use App\Domain\ReadModel\Report\NationalReport;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Improvement\ReportPeriod;
use App\Domain\ValueObject\Report\AnswerState;
use App\Domain\ValueObject\Report\CollectiveMeasure;
use App\Domain\ValueObject\Report\SharedIndicator;
use App\Domain\ValueObject\Report\SharingLevel;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The collective report of an association, for its administrators: totals of what its organisations
 * allowed. No organisation is named, and no private report is reachable from here.
 *
 * @implements UseCaseInterface<GetNationalReportRequest, GetNationalReportResponse>
 */
final readonly class GetNationalReportUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private CollectiveFigures $figures,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param GetNationalReportRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws InvalidReportPeriodException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): GetNationalReportResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Admin);
        $now = $this->clock->now();
        $today = Day::of($now);
        $period = new ReportPeriod(
            null === $request->from || '' === $request->from ? new Day($now->format('Y-m-01')) : new Day($request->from),
            null === $request->to || '' === $request->to ? $today : new Day($request->to),
            $today,
        );
        $organisations = $this->figures->organisations($structure->id());
        $shared = array_map(fn (Organisation $organisation): SharedFigures => $this->figures->of($organisation, SharingLevel::National, $period), $organisations);

        return new GetNationalReportResponse(new NationalReport(
            $structure->id()->value(),
            $structure->name()->value(),
            $period->from->value(),
            $period->to->value(),
            $now,
            \count($organisations),
            \count($this->figures->organisations($structure->id(), true)),
            array_map(static fn (SharedIndicator $indicator): IndicatorFigures => self::total($indicator, $shared), SharedIndicator::cases()),
        ));
    }

    /**
     * @param list<SharedFigures> $shared
     */
    private static function total(SharedIndicator $indicator, array $shared): IndicatorFigures
    {
        $answers = array_fill_keys(array_column(AnswerState::cases(), 'value'), 0);
        foreach ($shared as $figures) {
            ++$answers[$figures->answers[$indicator->value]->value];
        }
        $measures = [];
        foreach (CollectiveMeasure::of($indicator) as $measure) {
            $values = array_column(array_map(static fn (SharedFigures $figures): array => $figures->values, $shared), $measure->value);
            $measures[$measure->value] = [] === $values ? null : array_sum($values);
        }

        return new IndicatorFigures($indicator->value, $answers, $measures);
    }
}
