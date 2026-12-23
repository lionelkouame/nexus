<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Organisation;

/**
 * What the competent authority decided about the eligibility of an organisation to ADESS Global
 * Crisis. No payment and no fulfilled condition replaces the decision.
 */
enum EligibilityDecision: string
{
    case NotDecided = 'not_decided';
    case Eligible = 'eligible';
    case NotEligible = 'not_eligible';
}
