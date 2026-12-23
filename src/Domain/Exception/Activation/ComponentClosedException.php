<?php

declare(strict_types=1);

namespace App\Domain\Exception\Activation;

use App\Domain\Exception\ForbiddenException;

final class ComponentClosedException extends ForbiddenException
{
    public static function internationalReports(): self
    {
        return new self('The international reports are closed: they open once ADESS International has activated and authorised them.');
    }

    public static function globalCrisis(): self
    {
        return new self('ADESS Global Crisis is closed: it opens once member organisations, their habilitated representatives and their spaces are operational and validated.');
    }
}
