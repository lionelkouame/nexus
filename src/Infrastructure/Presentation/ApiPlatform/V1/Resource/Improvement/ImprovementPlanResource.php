<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\AddActionProofProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\AdvancePlanActionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\DecidePlanSuggestionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\RecordPlanReviewProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\ReexamineSuggestionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\SchedulePlanReviewProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement\SubmitSuggestionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Improvement\GetImprovementPlanProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Improvement\GetPlanReportProvider;

/**
 * The improvement plan of an organisation: a single list of suggestions, decisions and actions
 * (issue #132, LOT 04 § 1). No verdict, no score: the organisation decides.
 */
#[ApiResource(
    shortName: 'ImprovementPlan',
    operations: [
        new Get(
            uriTemplate: '/organisations/{id}/plan',
            openapi: new Operation(tags: self::TAGS, summary: 'The improvement plan of an organisation, in its private space'),
            security: "is_granted('ROLE_USER')",
            output: ImprovementPlanOutput::class,
            provider: GetImprovementPlanProvider::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/suggestions',
            openapi: new Operation(tags: self::TAGS, summary: 'Add a suggestion to the plan (a representative), or send one to the organisation (an administrator of the association, who reads nothing back)'),
            security: "is_granted('ROLE_USER')",
            input: SubmitSuggestionInput::class,
            output: PlanSuggestionOutput::class,
            read: false,
            processor: SubmitSuggestionProcessor::class,
        ),
        new Post(
            uriTemplate: '/plan-suggestions/{id}/decision',
            openapi: new Operation(tags: self::TAGS, summary: 'Mark as consulted, accept (which opens an action), postpone, refuse or withdraw (representatives)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecidePlanSuggestionInput::class,
            output: PlanSuggestionOutput::class,
            read: false,
            processor: DecidePlanSuggestionProcessor::class,
        ),
        new Post(
            uriTemplate: '/plan-actions/{id}/progress',
            openapi: new Operation(tags: self::TAGS, summary: 'Start or declare done (the person in charge), verify, close, reopen, reschedule or reassign (representatives)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: AdvancePlanActionInput::class,
            output: PlanActionOutput::class,
            read: false,
            processor: AdvancePlanActionProcessor::class,
        ),
        new Post(
            uriTemplate: '/plan-actions/{id}/proofs',
            openapi: new Operation(tags: self::TAGS, summary: 'Add the reference of a proof (the person in charge or a representative)'),
            security: "is_granted('ROLE_USER')",
            input: AddActionProofInput::class,
            output: PlanActionOutput::class,
            read: false,
            processor: AddActionProofProcessor::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/plan-reviews',
            openapi: new Operation(tags: self::TAGS, summary: 'Plan the review of a document, an exercise or an exercise review (representatives)'),
            security: "is_granted('ROLE_USER')",
            input: SchedulePlanReviewInput::class,
            output: PlanReviewOutput::class,
            read: false,
            processor: SchedulePlanReviewProcessor::class,
        ),
        new Post(
            uriTemplate: '/plan-reviews/{id}/result',
            openapi: new Operation(tags: self::TAGS, summary: 'Note the result of a review made today, what follows and the next one (representatives)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: RecordPlanReviewInput::class,
            output: PlanReviewOutput::class,
            read: false,
            processor: RecordPlanReviewProcessor::class,
        ),
        new Post(
            uriTemplate: '/plan-suggestions/{id}/reexamination',
            openapi: new Operation(tags: self::TAGS, summary: 'Decide what an evolution of the reference changes: keep, postpone, reopen the action or replace the suggestion (representatives)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: ReexamineSuggestionInput::class,
            output: PlanSuggestionOutput::class,
            read: false,
            processor: ReexamineSuggestionProcessor::class,
        ),
        new Get(
            uriTemplate: '/organisations/{id}/plan-report',
            openapi: new Operation(tags: self::TAGS, summary: 'The private report over a period: "from" and "to" (YYYY-MM-DD), the current month by default (representatives)'),
            security: "is_granted('ROLE_USER')",
            output: PlanReportOutput::class,
            provider: GetPlanReportProvider::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class ImprovementPlanResource
{
    public const array TAGS = ['V1 - Improvement plans'];
}
