<?php

declare(strict_types=1);

namespace App\Domain\Exception\Improvement;

use App\Domain\Exception\InvalidDataException;

final class InvalidPlanException extends InvalidDataException
{
    public static function transition(string $from, string $to): self
    {
        return new self(\sprintf('This cannot go from "%s" to "%s".', $from, $to));
    }

    public static function reasonRequired(): self
    {
        return new self('Give the reason of this decision.');
    }

    public static function notApplicableWithoutReason(): self
    {
        return new self('Say why the element is not applicable.');
    }

    public static function obligationWithoutSource(): self
    {
        return new self('A confirmed obligation gives its source and its justification.');
    }

    public static function unusableReference(): self
    {
        return new self('Choose a reference in use in the association.');
    }

    public static function unusableLesson(): self
    {
        return new self('Choose an improvement noted in the review of an exercise.');
    }

    public static function reviewDateRequired(): self
    {
        return new self('Give the day, from today, when the postponed suggestion is examined again.');
    }

    public static function expectedProofRequired(): self
    {
        return new self('Say which proof is expected.');
    }

    public static function responsibleWithoutAccess(): self
    {
        return new self('The person in charge must hold an access in force to the space.');
    }

    public static function dueDateInThePast(): self
    {
        return new self('The due date cannot be in the past.');
    }

    public static function reviewedInTheFuture(): self
    {
        return new self('The last review cannot be in the future.');
    }

    public static function nextReviewInThePast(): self
    {
        return new self('The next review cannot be in the past.');
    }

    public static function unknownEvolution(): self
    {
        return new self('This evolution of the reference is not to be examined for this suggestion.');
    }

    public static function unconfirmedEvolution(): self
    {
        return new self('This evolution is not confirmed: keep the action as it is or decide later.');
    }

    public static function nothingToReopen(): self
    {
        return new self('There is no completed action to reopen.');
    }

    public static function noReplacement(): self
    {
        return new self('No new reference is in use: there is nothing to replace this one with.');
    }

    public static function noProof(): self
    {
        return new self('Add a proof before verifying the action.');
    }

    public static function alreadyClosed(): self
    {
        return new self('This action is closed: reopen it first.');
    }
}
