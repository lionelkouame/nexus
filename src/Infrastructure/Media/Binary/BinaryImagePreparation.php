<?php

declare(strict_types=1);

namespace App\Infrastructure\Media\Binary;

use App\Domain\Exception\Media\InvalidMediaException;
use App\Domain\Port\Media\ImagePreparationInterface;
use App\Domain\ValueObject\Media\MediaType;

/**
 * Rewrites the file block by block, without decoding the picture: no loss of quality, animations are
 * kept, and a huge picture costs no memory. Only the blocks a reader needs to draw the picture are
 * copied (an unknown block is dropped), and nothing after the end of the image is.
 */
final readonly class BinaryImagePreparation implements ImagePreparationInterface
{
    private const string PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";
    /** Drawing blocks of PNG (and APNG): palette, colours, transparency, density, animation, data. */
    private const array PNG_KEPT = ['IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'cHRM', 'gAMA', 'iCCP', 'sRGB', 'cICP', 'mDCV', 'cLLI', 'sBIT', 'bKGD', 'pHYs', 'acTL', 'fcTL', 'fdAT'];
    private const array WEBP_KEPT = ['VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ANIM', 'ANMF', 'ICCP'];
    /** The flags of a VP8X block that announce EXIF and XMP blocks. */
    private const int WEBP_METADATA_FLAGS = 0x08 | 0x04;
    /** The only GIF application block a reader needs: the number of loops of an animation. */
    private const array GIF_LOOPS = ['NETSCAPE2.0', 'ANIMEXTS1.0'];

    public function prepare(string $contents, MediaType $type): string
    {
        return match ($type) {
            MediaType::Jpeg => self::jpeg($contents),
            MediaType::Png => self::png($contents),
            MediaType::Webp => self::webp($contents),
            MediaType::Gif => self::gif($contents),
        };
    }

    /**
     * @throws InvalidMediaException
     */
    private static function jpeg(string $file): string
    {
        if (!str_starts_with($file, "\xFF\xD8")) {
            throw InvalidMediaException::damaged();
        }
        $header = '';
        $body = '';
        $orientation = 1;
        $at = 2;
        while (true) {
            if ("\xFF" !== self::take($file, $at, 1)) {
                throw InvalidMediaException::damaged();
            }
            // Any number of 0xFF may fill the space before a marker.
            while ("\xFF" === self::take($file, $at + 1, 1)) {
                ++$at;
            }
            $marker = \ord(self::take($file, $at + 1, 1));
            if (0xD9 === $marker) {
                break;
            }
            $length = self::uint16($file, $at + 2);
            if ($length < 2) {
                throw InvalidMediaException::damaged();
            }
            $segment = "\xFF".\chr($marker).self::take($file, $at + 2, $length);
            $data = substr($segment, 4);
            $at += 2 + $length;
            if (0xE1 === $marker && str_starts_with($data, "Exif\0\0")) {
                $orientation = self::orientation(substr($data, 6)) ?? $orientation;
            } elseif (0xE0 === $marker && str_starts_with($data, "JFIF\0")) {
                // The preview JFIF may embed is dropped: 14 bytes, then its size, put back to zero.
                $header = "\xFF\xE0\x00\x10".substr($data, 0, 12)."\0\0";
                if (18 !== \strlen($header)) {
                    throw InvalidMediaException::damaged();
                }
            } elseif (self::jpegKeeps($marker, $data)) {
                $body .= $segment;
            }
            if (0xDA === $marker) {
                $end = self::endOfScan($file, $at);
                $body .= substr($file, $at, $end - $at);
                $at = $end;
            }
        }
        $exif = 1 === $orientation ? '' : self::segment(0xE1, "Exif\0\0".self::exif($orientation));

        return "\xFF\xD8".$header.$exif.$body."\xFF\xD9";
    }

    /**
     * Everything but the comments and the application blocks, save the colour profile and the colour
     * transform (Adobe), without which the colours change.
     */
    private static function jpegKeeps(int $marker, string $data): bool
    {
        return match (true) {
            0xE2 === $marker => str_starts_with($data, "ICC_PROFILE\0"),
            0xEE === $marker => str_starts_with($data, 'Adobe'),
            $marker >= 0xE0 && $marker <= 0xEF, 0xFE === $marker => false,
            default => true,
        };
    }

    /**
     * Where the compressed data ends: at the first marker that is neither an escaped 0xFF nor a restart.
     *
     * @throws InvalidMediaException
     */
    private static function endOfScan(string $file, int $at): int
    {
        while (false !== $at = strpos($file, "\xFF", $at)) {
            $next = \ord(self::take($file, $at + 1, 1));
            if (0x00 !== $next && 0xFF !== $next && ($next < 0xD0 || $next > 0xD7)) {
                return $at;
            }
            $at += 0xFF === $next ? 1 : 2;
        }

        throw InvalidMediaException::damaged();
    }

    /**
     * @throws InvalidMediaException
     */
    private static function png(string $file): string
    {
        if (!str_starts_with($file, self::PNG_SIGNATURE)) {
            throw InvalidMediaException::damaged();
        }
        $clean = self::PNG_SIGNATURE;
        $at = \strlen(self::PNG_SIGNATURE);
        do {
            $length = self::uint32($file, $at);
            $name = self::take($file, $at + 4, 4);
            $chunk = self::take($file, $at, 12 + $length);
            if ('eXIf' === $name) {
                $orientation = self::orientation(substr($chunk, 8, $length));
                $chunk = null === $orientation || 1 === $orientation ? '' : self::chunk('eXIf', self::exif($orientation));
                $clean .= $chunk;
            } elseif (\in_array($name, self::PNG_KEPT, true)) {
                $clean .= $chunk;
            }
            $at += 12 + $length;
        } while ('IEND' !== $name);

        return $clean;
    }

    /**
     * @throws InvalidMediaException
     */
    private static function webp(string $file): string
    {
        if ('RIFF' !== self::take($file, 0, 4) || 'WEBP' !== self::take($file, 8, 4)) {
            throw InvalidMediaException::damaged();
        }
        $end = min(\strlen($file), 8 + self::uint32($file, 4, 'V'));
        $clean = '';
        for ($at = 12; $at + 8 <= $end; $at += 8 + $length + $length % 2) {
            $name = self::take($file, $at, 4);
            $length = self::uint32($file, $at + 4, 'V');
            $data = self::take($file, $at + 8, $length);
            if (!\in_array($name, self::WEBP_KEPT, true)) {
                continue;
            }
            if ('VP8X' === $name) {
                $data = \chr(\ord(self::take($data, 0, 1)) & ~self::WEBP_METADATA_FLAGS & 0xFF).substr($data, 1);
            }
            $clean .= $name.pack('V', $length).$data.($length % 2 ? "\0" : '');
        }
        if ('' === $clean) {
            throw InvalidMediaException::damaged();
        }

        return 'RIFF'.pack('V', 4 + \strlen($clean)).'WEBP'.$clean;
    }

    /**
     * @throws InvalidMediaException
     */
    private static function gif(string $file): string
    {
        if (!\in_array(self::take($file, 0, 6), ['GIF87a', 'GIF89a'], true)) {
            throw InvalidMediaException::damaged();
        }
        $at = 13 + self::colours(\ord(self::take($file, 10, 1)));
        $clean = self::take($file, 0, $at);
        while (true) {
            $start = $at;
            $block = self::take($file, $at, 1);
            if (';' === $block) {
                return $clean.';';
            }
            if ('!' === $block) {
                $label = \ord(self::take($file, $at + 1, 1));
                $at = self::endOfSubBlocks($file, $at + 2);
                $loops = 0xFF === $label && \in_array(substr($file, $start + 3, 11), self::GIF_LOOPS, true);
                if (0xF9 === $label || $loops) {
                    $clean .= substr($file, $start, $at - $start);
                }
                continue;
            }
            if (',' !== $block) {
                throw InvalidMediaException::damaged();
            }
            $at += 10 + self::colours(\ord(self::take($file, $at + 9, 1)));
            $at = self::endOfSubBlocks($file, $at + 1);
            $clean .= substr($file, $start, $at - $start);
        }
    }

    /**
     * The size of the table of colours a GIF descriptor announces.
     */
    private static function colours(int $flags): int
    {
        return ($flags & 0x80) > 0 ? 3 * 2 ** (($flags & 0x07) + 1) : 0;
    }

    /**
     * @throws InvalidMediaException
     */
    private static function endOfSubBlocks(string $file, int $at): int
    {
        do {
            $size = \ord(self::take($file, $at, 1));
            $at += 1 + $size;
        } while ($size > 0);

        return $at;
    }

    /**
     * The orientation (2 to 8, or 1 when upright) an EXIF block gives, null when it says nothing usable.
     */
    private static function orientation(string $tiff): ?int
    {
        [$short, $long] = match (substr($tiff, 0, 4)) {
            "II*\0" => ['v', 'V'],
            "MM\0*" => ['n', 'N'],
            default => [null, null],
        };
        if (null === $short || null === $long) {
            return null;
        }
        try {
            $directory = self::uint32($tiff, 4, $long);
            $entries = self::uint16($tiff, $directory, $short);
            for ($i = 0; $i < $entries; ++$i) {
                $entry = $directory + 2 + 12 * $i;
                if (0x0112 === self::uint16($tiff, $entry, $short)) {
                    $value = self::uint16($tiff, $entry + 8, $short);

                    return $value >= 1 && $value <= 8 ? $value : null;
                }
            }
        } catch (InvalidMediaException) {
            // A damaged EXIF block does not make the picture unusable: it is dropped.
        }

        return null;
    }

    /**
     * An EXIF block that says nothing but the orientation.
     */
    private static function exif(int $orientation): string
    {
        return "MM\0*".pack('NnnnNnnN', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);
    }

    private static function segment(int $marker, string $data): string
    {
        return "\xFF".\chr($marker & 0xFF).pack('n', 2 + \strlen($data)).$data;
    }

    private static function chunk(string $name, string $data): string
    {
        return pack('N', \strlen($data)).$name.$data.pack('N', crc32($name.$data));
    }

    /**
     * @throws InvalidMediaException
     */
    private static function uint16(string $file, int $at, string $format = 'n'): int
    {
        return self::number($format, self::take($file, $at, 2));
    }

    /**
     * @throws InvalidMediaException
     */
    private static function uint32(string $file, int $at, string $format = 'N'): int
    {
        return self::number($format, self::take($file, $at, 4));
    }

    private static function number(string $format, string $bytes): int
    {
        $number = unpack($format, $bytes);

        return \is_array($number) && \is_int($number[1] ?? null) ? $number[1] : 0;
    }

    /**
     * @throws InvalidMediaException when the file is shorter than it says
     */
    private static function take(string $file, int $at, int $length): string
    {
        $bytes = substr($file, $at, $length);
        if (\strlen($bytes) !== $length) {
            throw InvalidMediaException::damaged();
        }

        return $bytes;
    }
}
