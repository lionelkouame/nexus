<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Notification;

/**
 * What a notification is about. The text is translated when displayed, from the type and the subject.
 */
enum NotificationType: string
{
    case AccountValidated = 'account_validated';
    case MembershipAccepted = 'membership_accepted';
    case MembershipRejected = 'membership_rejected';
    case MissionAssigned = 'mission_assigned';
    case ContributionValidated = 'contribution_validated';
    case MissionDueSoon = 'mission_due_soon';
    case PlanReminder = 'plan_reminder';
    case ExpertiseUpdated = 'expertise_updated';
    case MissionWithdrawal = 'mission_withdrawal';
    case MissionReleased = 'mission_released';
}
