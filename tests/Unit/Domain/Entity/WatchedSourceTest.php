<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\SourceChange;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\ChangeDates;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\CheckFrequency;
use App\Domain\ValueObject\Watch\SourceAddress;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\WatchedSourceId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WatchedSourceTest extends TestCase
{
    public function testAFailedCheckLeavesTheSourceToBeChecked(): void
    {
        $source = self::source();
        self::assertFalse($source->isDueAt(self::at('2026-12-23')), 'A proposed source is not checked.');
        $source->authorise(self::at('2026-12-23'));
        self::assertTrue($source->isDueAt(self::at('2026-12-23')));

        $source->recordCheck(false, self::at('2026-12-23'));
        self::assertTrue($source->lastCheckFailed());
        self::assertTrue($source->isDueAt(self::at('2026-12-23')), 'A failed check settles nothing.');

        $source->recordCheck(true, self::at('2026-12-24'));
        self::assertFalse($source->lastCheckFailed());
        self::assertSame('2027-01-23', $source->nextCheckOn()?->value());
        self::assertFalse($source->isDueAt(self::at('2027-01-22')));
        self::assertTrue($source->isDueAt(self::at('2027-01-23')));
    }

    public function testOnlyAnAuthorisedSourceIsCheckedOrChanges(): void
    {
        $this->expectException(InvalidWatchException::class);
        self::source()->takeNextChangeNumber();
    }

    public function testAWithdrawnSourceNeverComesBack(): void
    {
        $source = self::source();
        $source->withdraw();
        self::assertNull($source->nextCheckOn());

        $this->expectException(InvalidWatchException::class);
        $source->authorise(self::at('2026-12-23'));
    }

    public function testAChangeIsValidatedThenUsedThenReplacedForGood(): void
    {
        $change = self::change();
        try {
            $change->activate(self::at('2026-12-23'));
            self::fail('A change was used before its content was validated.');
        } catch (InvalidWatchException) {
        }
        $change->validate();
        $change->activate(self::at('2026-12-23'));
        self::assertSame(ChangeStatus::Active, $change->status());
        $change->replace();

        $this->expectException(InvalidWatchException::class);
        $change->activate(self::at('2026-12-23'));
    }

    public function testATextNotInForceYetWaitsForItsDate(): void
    {
        $change = self::change(dates: new ChangeDates(publishedOn: new Day('2026-12-01'), inForceOn: new Day('2027-01-01')));
        $change->validate();
        try {
            $change->activate(self::at('2026-12-31'));
            self::fail('A future text was used as a reference.');
        } catch (InvalidWatchException) {
        }
        $change->activate(self::at('2027-01-01'));
        self::assertSame(ChangeStatus::Active, $change->status());
        self::assertNull($change->dates()->appliesOn, 'An unknown date stays unknown.');
    }

    #[DataProvider('naturesWithoutReference')]
    public function testAProposalOrARepealIsNeverAReference(ChangeNature $nature): void
    {
        $change = self::change($nature);
        $change->validate();

        $this->expectException(InvalidWatchException::class);
        $change->activate(self::at('2026-12-23'));
    }

    /**
     * @return iterable<string, array{ChangeNature}>
     */
    public static function naturesWithoutReference(): iterable
    {
        yield 'proposal' => [ChangeNature::Proposal];
        yield 'repeal' => [ChangeNature::Repeal];
    }

    #[DataProvider('invalidAddresses')]
    public function testOnlyAnHttpsAddressWithoutCredentialsIsAccepted(string $address): void
    {
        $this->expectException(InvalidValueException::class);
        new SourceAddress($address);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAddresses(): iterable
    {
        yield 'http' => ['http://source.example/texte'];
        yield 'script' => ['javascript:alert(1)'];
        yield 'credentials' => ['https://user:secret@source.example/'];
        yield 'not an address' => ['journal officiel'];
        yield 'too long' => ['https://source.example/'.str_repeat('a', 500)];
    }

    private static function source(): WatchedSource
    {
        return new WatchedSource(WatchedSourceId::make('s'), StructureId::make('fr'), new Label('Source fictive'), new Label('Organisme fictif'), new SourceAddress('https://source.example/'), new Label('France'), CheckFrequency::Monthly, AccountId::make('chloe'), self::at('2026-12-01'));
    }

    private static function change(ChangeNature $nature = ChangeNature::Modification, ChangeDates $dates = new ChangeDates()): SourceChange
    {
        return new SourceChange(SourceChangeId::make('c'), WatchedSourceId::make('s'), 1, $nature, new Label('REF-01 v2'), new Text('Changement fictif.'), null, $dates, AccountId::make('chloe'), self::at('2026-12-01'));
    }

    private static function at(string $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable($day.' 10:00');
    }
}
