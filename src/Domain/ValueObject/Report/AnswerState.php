<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

/**
 * Why a figure is or is not there. No answer, no activity and no data are never taken for one another.
 */
enum AnswerState: string
{
    case Shared = 'shared';
    case NoActivity = 'no_activity';
    case NoData = 'no_data';
    case NotShared = 'not_shared';
    case NoAnswer = 'no_answer';
}
