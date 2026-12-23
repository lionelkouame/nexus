<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * What is known of the element today. A document that exists does not prove that it is applied.
 */
enum SuggestionFinding: string
{
    case Documented = 'documented';
    case Missing = 'missing';
    case ToVerify = 'to_verify';
    case NotAssessed = 'not_assessed';
    case NotApplicable = 'not_applicable';
}
