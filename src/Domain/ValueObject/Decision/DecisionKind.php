<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Decision;

use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Membership\MembershipStatus;

/**
 * What a human decided about an account, a membership, a habilitation, an exceptional access, a
 * mandate or a delegation.
 */
enum DecisionKind: string
{
    case AccountValidated = 'account_validated';
    case AccountRejected = 'account_rejected';
    case AccountSuspended = 'account_suspended';
    case AccountReinstated = 'account_reinstated';
    case SessionsRevoked = 'sessions_revoked';
    case PasswordChanged = 'password_changed';
    case SecondFactorReset = 'second_factor_reset';
    case SecondFactorActivated = 'second_factor_activated';
    case SecondFactorDeactivated = 'second_factor_deactivated';
    case MembershipAccepted = 'membership_accepted';
    case MembershipRejected = 'membership_rejected';
    case MembershipCategoryChanged = 'membership_category_changed';
    case MembershipSuspended = 'membership_suspended';
    case MembershipReinstated = 'membership_reinstated';
    case MembershipEnded = 'membership_ended';
    case HabilitationGranted = 'habilitation_granted';
    case HabilitationChanged = 'habilitation_changed';
    case HabilitationRevoked = 'habilitation_revoked';
    case ExceptionalAccessRequested = 'exceptional_access_requested';
    case ExceptionalAccessApproved = 'exceptional_access_approved';
    case ExceptionalAccessRejected = 'exceptional_access_rejected';
    case ExceptionalAccessRevoked = 'exceptional_access_revoked';
    case MandateRecorded = 'mandate_recorded';
    case MandateEnded = 'mandate_ended';
    case DelegationGranted = 'delegation_granted';
    case DelegationRevoked = 'delegation_revoked';

    public static function ofMembershipStatus(MembershipStatus $status): self
    {
        return match ($status) {
            MembershipStatus::Active => self::MembershipReinstated,
            MembershipStatus::Suspended => self::MembershipSuspended,
            MembershipStatus::Ended => self::MembershipEnded,
        };
    }

    /**
     * @throws InvalidValueException
     */
    public static function ofAccountTransition(string $transition): self
    {
        return match ($transition) {
            'validate' => self::AccountValidated,
            'reject' => self::AccountRejected,
            'suspend' => self::AccountSuspended,
            'reinstate' => self::AccountReinstated,
            default => throw new InvalidValueException('Unknown review decision.'),
        };
    }
}
