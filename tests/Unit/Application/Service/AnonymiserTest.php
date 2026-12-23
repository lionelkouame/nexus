<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Report\Anonymiser;
use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Report\CollectiveMeasure;
use App\Domain\ValueObject\Report\SmallCountThreshold;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Nobody can be found in an international figure (LOT 04, § 7).
 */
final class AnonymiserTest extends TestCase
{
    /**
     * @param array<string, list<int>> $values
     * @param array<string, int>       $countries
     */
    #[DataProvider('networks')]
    public function testOnlyTotalsOfEnoughOrganisationsArePublished(array $values, array $countries, ?int $others, ?int $total, bool $withheld): void
    {
        $figure = new Anonymiser(new SmallCountThreshold(3))->publish(CollectiveMeasure::ExpertiseRequests, $values);
        self::assertSame([$countries, $others, $total, $withheld], [$figure->countries, $figure->others, $figure->total, $figure->withheld]);
    }

    /**
     * @return iterable<string, array{array<string, list<int>>, array<string, int>, ?int, ?int, bool}>
     */
    public static function networks(): iterable
    {
        yield 'nobody shares' => [[], [], null, null, false];
        yield 'enough' => [['France' => [2, 1, 4]], ['France' => 7], null, 7, false];
        yield 'too few' => [['France' => [9, 9]], [], null, null, true];
        yield 'a zero hides nobody' => [['France' => [9, 0, 0, 0]], [], null, null, true];
        yield 'the withheld country is not in the total' => [['France' => [2, 1, 4], 'Belgique' => [50]], ['France' => 7], null, 7, true];
        yield 'small countries are put together' => [['France' => [2, 1, 4], 'Belgique' => [5, 1], 'Togo' => [3]], ['France' => 7], 9, 16, false];
    }

    #[DataProvider('thresholds')]
    public function testTheThresholdProtects(int $value): void
    {
        $this->expectException(InvalidValueException::class);
        new SmallCountThreshold($value);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function thresholds(): iterable
    {
        yield 'two people know each other' => [2];
        yield 'nonsense' => [101];
    }
}
