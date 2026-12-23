<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Demonstration;

/**
 * A decision of the game. None of them goes further than the game (LOT 04, § 8).
 */
enum DemoMoveKind: string
{
    case ValidateReference = 'validate_reference';
    case ReopenB1 = 'reopen_b1';
    case KeepB1 = 'keep_b1';
    case RedeclareB1 = 'redeclare_b1';
    case VerifyB2 = 'verify_b2';
    case DeclareB3 = 'declare_b3';
    case PostponeB4 = 'postpone_b4';
    case DeclareB4 = 'declare_b4';
    case AcceptSuggestion = 'accept_suggestion';
    case PostponeSuggestion = 'postpone_suggestion';
    case RefuseSuggestion = 'refuse_suggestion';
    case AskHelp = 'ask_help';

    /**
     * @param list<self> $played
     */
    public function isAllowedAfter(array $played): bool
    {
        $done = static fn (self ...$kinds): bool => [] !== array_filter($kinds, static fn (self $kind): bool => \in_array($kind, $played, true));
        if ($done($this)) {
            return false;
        }

        return match ($this) {
            self::ReopenB1, self::KeepB1 => $done(self::ValidateReference) && !$done(self::ReopenB1, self::KeepB1),
            self::RedeclareB1 => $done(self::ReopenB1),
            self::PostponeB4 => !$done(self::DeclareB4),
            self::AcceptSuggestion, self::PostponeSuggestion, self::RefuseSuggestion => !$done(self::AcceptSuggestion, self::RefuseSuggestion),
            default => true,
        };
    }
}
