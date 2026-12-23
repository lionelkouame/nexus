<?php

declare(strict_types=1);

namespace App\Domain\Exception\Organisation;

use App\Domain\Exception\InvalidDataException;

final class InvalidOrganisationException extends InvalidDataException
{
    public static function transition(string $from, string $to): self
    {
        return new self(\sprintf('An organisation cannot go from "%s" to "%s".', $from, $to));
    }

    public static function accessTransition(string $from, string $to): self
    {
        return new self(\sprintf('An access to a space cannot go from "%s" to "%s".', $from, $to));
    }

    public static function nationalStructureOnly(): self
    {
        return new self('An organisation is attached to a national association.');
    }

    public static function notAdmitted(): self
    {
        return new self('Only an admitted organisation has a space and representatives.');
    }

    public static function accessPeriod(int $days): self
    {
        return new self(\sprintf('An access to a space ends between today and %d days from now.', $days));
    }

    public static function accessExpired(): self
    {
        return new self('This access has reached its end date: ask for a new one.');
    }

    public static function unusableAccount(): self
    {
        return new self('Give the e-mail address of an active account.');
    }

    public static function criterionRetired(): self
    {
        return new self('This eligibility criterion is retired.');
    }

    /**
     * @param list<string> $missing
     */
    public static function conditionsNotMet(array $missing): self
    {
        return new self(\sprintf('The organisation cannot be declared eligible, conditions are missing: %s.', implode(', ', $missing)));
    }

    public static function reasonRequired(): self
    {
        return new self('Give the reason of this decision.');
    }

    public static function referenceRequired(): self
    {
        return new self('Give the reference of the agreement that admits the organisation.');
    }
}
