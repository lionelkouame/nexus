<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * What happened to a suggestion or to an action of the plan.
 */
enum PlanEventKind: string
{
    case SuggestionReceived = 'suggestion_received';
    case SuggestionConsulted = 'suggestion_consulted';
    case SuggestionAccepted = 'suggestion_accepted';
    case SuggestionPostponed = 'suggestion_postponed';
    case SuggestionRefused = 'suggestion_refused';
    case SuggestionWithdrawn = 'suggestion_withdrawn';
    case ActionStarted = 'action_started';
    case ActionProofAdded = 'action_proof_added';
    case ActionDeclared = 'action_declared';
    case ActionVerified = 'action_verified';
    case ActionClosed = 'action_closed';
    case ActionReopened = 'action_reopened';
    case ActionRescheduled = 'action_rescheduled';
    case ActionReassigned = 'action_reassigned';
}
