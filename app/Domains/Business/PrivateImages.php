<?php

namespace App\Domains\Business;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class PrivateImages
{
    /** Keep only static RGB or RGBA PNG pixels. Discard metadata and trailing content. */
    public static function read(UploadedFile $file, string $field): string
    {
        $bytes = $file->get();
        $invalid = ValidationException::withMessages([$field => __('business.invalid_image')]);
        if (! str_starts_with($bytes, "\x89PNG\r\n\x1a\n") || strlen($bytes) < 57 || substr($bytes, 8, 8) !== "\0\0\0\rIHDR") {
            throw $invalid;
        }
        $header = unpack('Nwidth/Nheight/Cdepth/Ctype/Ccompression/Cfilter/Cinterlace', substr($bytes, 16, 13));
        if ($header['width'] < 1 || $header['height'] < 1 || max($header['width'], $header['height']) > 1800 || $header['depth'] !== 8 || ! in_array($header['type'], [2, 6], true) || $header['compression'] || $header['filter'] || $header['interlace']) {
            throw $invalid;
        }
        $offset = 8;
        $pixels = '';
        while ($offset + 12 <= strlen($bytes)) {
            $len = unpack('N', substr($bytes, $offset, 4))[1];
            if ($offset + 12 + $len > strlen($bytes)) {
                throw $invalid;
            }
            $chunk = substr($bytes, $offset + 4, $len + 4);
            if (hash('crc32b', $chunk, true) !== substr($bytes, $offset + 8 + $len, 4)) {
                throw $invalid;
            }
            $offset += 12 + $len;
            if (str_starts_with($chunk, 'IDAT')) {
                $pixels .= substr($chunk, 4);
            }
            if ($chunk === 'IEND') {
                break;
            }
        }
        $stride = $header['width'] * ($header['type'] === 2 ? 3 : 4) + 1;
        $size = $stride * $header['height'];
        $raw = @gzuncompress($pixels, $size);
        if (($chunk ?? null) !== 'IEND' || $offset !== strlen($bytes) || $raw === false || strlen($raw) !== $size) {
            throw $invalid;
        }
        for ($i = 0; $i < $size; $i += $stride) {
            if (ord($raw[$i]) > 4) {
                throw $invalid;
            }
        }
        $data = 'IDAT'.gzcompress($raw, 6);
        $clean = substr($bytes, 0, 33).pack('N', strlen($data) - 4).$data.hash('crc32b', $data, true).substr($bytes, -12);
        if (strlen($clean) > 900000) {
            throw $invalid;
        }

        return base64_encode($clean);
    }
}
