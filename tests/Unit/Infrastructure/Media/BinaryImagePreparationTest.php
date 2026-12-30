<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Media;

use App\Domain\Exception\Media\InvalidMediaException;
use App\Domain\ValueObject\Media\MediaType;
use App\Infrastructure\Media\Binary\BinaryImagePreparation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fixtures carry "CANARY-..." texts everywhere a file can hide something: EXIF (place, device,
 * author), XMP, comments, and after the end of the image (issue #167).
 */
final class BinaryImagePreparationTest extends TestCase
{
    /**
     * @return iterable<string, array{string, MediaType}>
     */
    public static function images(): iterable
    {
        yield 'JPEG' => ['photo.jpg', MediaType::Jpeg];
        yield 'PNG' => ['photo.png', MediaType::Png];
        yield 'WebP' => ['photo.webp', MediaType::Webp];
        yield 'GIF' => ['animation.gif', MediaType::Gif];
    }

    #[DataProvider('images')]
    public function testThePictureIsKeptWithoutWhatTheFileSaysAboutItsAuthor(string $file, MediaType $type): void
    {
        $original = self::fixture($file);
        self::assertStringContainsString('CANARY', $original);
        $prepared = new BinaryImagePreparation()->prepare($original, $type);

        self::assertStringNotContainsString('CANARY', $prepared);
        self::assertSame($type->value, new \finfo(\FILEINFO_MIME_TYPE)->buffer($prepared));
        $size = getimagesizefromstring($prepared);
        self::assertIsArray($size);
        self::assertSame([12, 8], [$size[0], $size[1]]);
        self::assertSame($prepared, new BinaryImagePreparation()->prepare($prepared, $type), 'Preparing it again changes nothing.');
    }

    public function testTheOrientationAndTheColoursOfAPhotoAreKept(): void
    {
        $jpeg = new BinaryImagePreparation()->prepare(self::fixture('photo.jpg'), MediaType::Jpeg);
        $orientation = "MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        self::assertStringContainsString("Exif\0\0".$orientation, $jpeg);
        self::assertStringContainsString("ICC_PROFILE\0", $jpeg);

        $png = new BinaryImagePreparation()->prepare(self::fixture('photo.png'), MediaType::Png);
        self::assertStringContainsString('eXIf'.$orientation, $png);
    }

    public function testAnAnimationKeepsItsImagesAndItsLoops(): void
    {
        $original = self::fixture('animation.gif');
        $gif = new BinaryImagePreparation()->prepare($original, MediaType::Gif);

        self::assertStringContainsString("NETSCAPE2.0\x03\x01\x03\0\0", $gif);
        self::assertSame(2, substr_count($gif, "!\xF9\x04"));
        self::assertSame(substr_count($original, "!\xF9\x04"), substr_count($gif, "!\xF9\x04"));
    }

    #[DataProvider('images')]
    public function testADamagedFileIsRefused(string $file, MediaType $type): void
    {
        $this->expectException(InvalidMediaException::class);
        new BinaryImagePreparation()->prepare(substr(self::fixture($file), 0, 60), $type);
    }

    #[DataProvider('images')]
    public function testAFileOfAnotherTypeIsRefused(string $file, MediaType $type): void
    {
        $this->expectException(InvalidMediaException::class);
        new BinaryImagePreparation()->prepare('Not an image at all, only a text.', $type);
    }

    private static function fixture(string $file): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 3).'/Fixtures/Media/'.$file);
    }
}
