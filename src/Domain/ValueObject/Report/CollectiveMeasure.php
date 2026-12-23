<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

/**
 * A count of the collective reports. None is a score, a rate nor a ranking.
 */
enum CollectiveMeasure: string
{
    case ActiveOrganisations = 'active_organisations';
    case ExpertiseRequests = 'expertise_requests';
    case ActionsFollowed = 'actions_followed';
    case ActionsDocumented = 'actions_documented';
    case ActionsVerified = 'actions_verified';
    case NeedGuide = 'need_guide';
    case NeedTemplate = 'need_template';
    case NeedRecommendation = 'need_recommendation';
    case NeedFictitiousExercise = 'need_fictitious_exercise';

    public function indicator(): SharedIndicator
    {
        return match ($this) {
            self::ActiveOrganisations => SharedIndicator::ObservedActivity,
            self::ExpertiseRequests => SharedIndicator::Requests,
            self::ActionsFollowed, self::ActionsDocumented, self::ActionsVerified => SharedIndicator::DocumentedActions,
            self::NeedGuide, self::NeedTemplate, self::NeedRecommendation, self::NeedFictitiousExercise => SharedIndicator::CollectiveNeeds,
        };
    }

    /**
     * @return list<self>
     */
    public static function of(SharedIndicator $indicator): array
    {
        return array_values(array_filter(self::cases(), static fn (self $measure): bool => $indicator === $measure->indicator()));
    }
}
