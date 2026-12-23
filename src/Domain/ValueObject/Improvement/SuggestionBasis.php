<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\ValueObject\Exercise\LessonId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * What a suggestion rests on: its source as it was when the suggestion was made, what it is worth
 * and what is known today. Whatever is not known stays null.
 */
final readonly class SuggestionBasis
{
    /**
     * @throws InvalidPlanException
     */
    public function __construct(
        public SuggestionNature $nature,
        public SuggestionFinding $finding,
        public ?Label $reference = null,
        public ?Day $publishedOn = null,
        public ?SourceChangeId $sourceChangeId = null,
        public ?LessonId $lessonId = null,
        public ?Text $applicability = null,
        public ?Text $limits = null,
        public ?Text $justification = null,
    ) {
        if (SuggestionFinding::NotApplicable === $finding && null === $justification) {
            throw InvalidPlanException::notApplicableWithoutReason();
        }
        if (SuggestionNature::ConfirmedObligation === $nature && (null === $reference || null === $justification)) {
            throw InvalidPlanException::obligationWithoutSource();
        }
    }
}
