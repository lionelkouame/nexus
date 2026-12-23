<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Report\DecideIndicatorSharingProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Report\GetIndicatorSharingProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Report\GetInternationalReportProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Report\GetNationalReportProvider;

/**
 * Collective reports, from what each organisation expressly allows (issue #137, LOT 04 § 7).
 */
#[ApiResource(
    shortName: 'CollectiveReport',
    operations: [
        new Get(
            uriTemplate: '/organisations/{id}/indicator-sharing',
            openapi: new Operation(tags: self::TAGS, summary: 'What an organisation shares, and its decisions (representatives)'),
            security: "is_granted('ROLE_USER')",
            output: IndicatorSharingOutput::class,
            provider: GetIndicatorSharingProvider::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/indicator-sharing',
            openapi: new Operation(tags: self::TAGS, summary: 'Allow an indicator to be counted, or withdraw it; at once (representatives)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecideIndicatorSharingInput::class,
            output: IndicatorSharingOutput::class,
            read: false,
            processor: DecideIndicatorSharingProcessor::class,
        ),
        new Get(
            uriTemplate: '/structures/{id}/collective-report',
            openapi: new Operation(tags: self::TAGS, summary: 'The totals the organisations allowed, over "from" and "to" (YYYY-MM-DD), the current month by default (administrators)'),
            security: "is_granted('ROLE_USER')",
            output: NationalReportOutput::class,
            provider: GetNationalReportProvider::class,
        ),
        new Get(
            uriTemplate: '/international-report',
            openapi: new Operation(tags: self::TAGS, summary: 'Anonymised totals over a finished "quarter" (2026-Q3), the last one by default (administrators of International, once activated)'),
            security: "is_granted('ROLE_USER')",
            output: InternationalReportOutput::class,
            provider: GetInternationalReportProvider::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class CollectiveReportResource
{
    public const array TAGS = ['V1 - Collective reports'];
}
