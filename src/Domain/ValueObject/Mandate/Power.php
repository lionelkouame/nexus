<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Mandate;

/**
 * A decision reserved to the competent authority of a structure (complement of 14 December 2026,
 * Q1 and Q2). A power is held through a mandate in force or through an express delegation of its
 * holder, never through a technical role: administering the platform or a structure executes the
 * decision, it does not take it.
 */
enum Power: string
{
    /** Approving beforehand an exceptional access to the content of the structure. */
    case ApproveExceptionalAccess = 'approve_exceptional_access';
    /** Authorising the diffusion of a content of the structure outside it. */
    case AuthoriseDiffusion = 'authorise_diffusion';
    /** Authorising AI processing for the structure, or the exploitation of one of its contents by AI. */
    case AuthoriseAi = 'authorise_ai';
    /** Approving a document version of the structure and deciding its date of effect. */
    case ApproveDocument = 'approve_document';
    /** Setting the eligibility criteria of the organisations and deciding who is eligible to ADESS Global Crisis. */
    case DecideEligibility = 'decide_eligibility';

    /**
     * Whether the function holds the power by itself. The president of the structure does; any
     * other person needs an express delegation.
     */
    public function isHeldBy(MandateFunction $function): bool
    {
        return MandateFunction::President === $function;
    }
}
