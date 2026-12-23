<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

/**
 * What happened to a watched source, kept in its history (added to, never changed).
 */
enum SourceEventKind: string
{
    case Proposed = 'proposed';
    case Authorised = 'authorised';
    case Withdrawn = 'withdrawn';
    case CheckedUnchanged = 'checked_unchanged';
    /** The source could not be read: this says nothing about its content. */
    case CheckFailed = 'check_failed';
    case ChangeReported = 'change_reported';
    case ChangeValidated = 'change_validated';
    case ChangeActivated = 'change_activated';
    case ChangeReplaced = 'change_replaced';
    case ChangeRejected = 'change_rejected';
    case ChangeWithdrawn = 'change_withdrawn';

    public static function of(ChangeStatus $status): self
    {
        return match ($status) {
            ChangeStatus::ToVerify => self::ChangeReported,
            ChangeStatus::Validated => self::ChangeValidated,
            ChangeStatus::Active => self::ChangeActivated,
            ChangeStatus::Replaced => self::ChangeReplaced,
            ChangeStatus::Rejected => self::ChangeRejected,
            ChangeStatus::Withdrawn => self::ChangeWithdrawn,
        };
    }
}
