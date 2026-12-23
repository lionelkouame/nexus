<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetInternationalReport;

use App\Application\Service\Report\Anonymiser;
use App\Application\Service\Report\CollectiveFigures;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Improvement\InvalidReportPeriodException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Activation\ComponentAccessInterface;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Report\AnonymisedFigure;
use App\Domain\ReadModel\Report\InternationalReport;
use App\Domain\ValueObject\Activation\Component;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Improvement\ReportPeriod;
use App\Domain\ValueObject\Report\CollectiveMeasure;
use App\Domain\ValueObject\Report\CompleteQuarter;
use App\Domain\ValueObject\Report\SharingLevel;
use App\Domain\ValueObject\Shared\Day;

/**
 * The report of ADESS International, for its administrators, once activated: anonymised totals over a
 * finished quarter, from the organisations that allowed it. It reads no national report.
 *
 * @implements UseCaseInterface<GetInternationalReportRequest, GetInternationalReportResponse>
 */
final readonly class GetInternationalReportUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ComponentAccessInterface $components,
        private StructureRepositoryInterface $structures,
        private CollectiveFigures $figures,
        private Anonymiser $anonymiser,
        private ClockInterface $clock,
    ) {}

    /**
     * @param GetInternationalReportRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws StructureNotFoundException
     * @throws InvalidReportPeriodException
     */
    public function execute(UseCaseRequestInterface $request): GetInternationalReportResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $international = $this->structures->findInternational() ?? throw StructureNotFoundException::withId('international');
        $this->accessControl->require($actor, $international->id(), HabilitationRole::Admin);
        if (!$this->components->isOpen(Component::InternationalReports)) {
            throw ComponentClosedException::internationalReports();
        }
        $now = $this->clock->now();
        $today = Day::of($now);
        $quarter = null === $request->quarter || '' === $request->quarter ? CompleteQuarter::last($today) : new CompleteQuarter($request->quarter, $today);
        $period = new ReportPeriod($quarter->firstDay(), $quarter->lastDay(), $today);
        $values = [];
        foreach ($this->structures->all() as $structure) {
            foreach ($this->figures->organisations($structure->id()) as $organisation) {
                foreach ($this->figures->of($organisation, SharingLevel::International, $period)->values as $measure => $value) {
                    $values[$measure][$structure->name()->value()][] = $value;
                }
            }
        }

        return new GetInternationalReportResponse(new InternationalReport(
            $quarter->value,
            $period->from->value(),
            $period->to->value(),
            $now,
            $this->anonymiser->threshold(),
            array_map(fn (CollectiveMeasure $measure): AnonymisedFigure => $this->anonymiser->publish($measure, $values[$measure->value] ?? []), CollectiveMeasure::cases()),
        ));
    }
}
