<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

/**
 * What an organisation may let out of its private space, one by one (LOT 04, § 7). Nothing else goes out.
 */
enum SharedIndicator: string
{
    case ObservedActivity = 'observed_activity';
    case Requests = 'requests';
    case DocumentedActions = 'documented_actions';
    case CollectiveNeeds = 'collective_needs';
}
