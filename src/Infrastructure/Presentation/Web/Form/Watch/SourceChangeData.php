<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Form\Watch;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * A date left empty is not known.
 */
final class SourceChangeData
{
    #[Assert\NotBlank]
    public string $nature = 'publication';

    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $reference = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    public string $summary = '';

    #[Assert\Length(max: 2000)]
    public ?string $limits = null;

    #[Assert\Date]
    public ?string $publishedOn = null;

    #[Assert\Date]
    public ?string $inForceOn = null;

    #[Assert\Date]
    public ?string $appliesOn = null;

    #[Assert\Date]
    public ?string $transposedBy = null;
}
