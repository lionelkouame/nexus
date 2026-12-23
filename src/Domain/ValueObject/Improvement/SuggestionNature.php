<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * What the reference behind a suggestion is worth for the organisation. None of them is a verdict of
 * conformity.
 */
enum SuggestionNature: string
{
    case PotentialObligation = 'potential_obligation';
    case ConfirmedObligation = 'confirmed_obligation';
    case VoluntaryOrientation = 'voluntary_orientation';
    case InsufficientInformation = 'insufficient_information';
}
