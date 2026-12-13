<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Foto wajah: hanya JPEG, disimpan terenkripsi di disk privat. */
class Photo
{
    public const RULES = ['string', 'max:500000', 'starts_with:data:image/jpeg;base64,'];

    public static function decode(string $dataUrl): string
    {
        $image = base64_decode(Str::after($dataUrl, ','), true);
        if (! $image || (@getimagesizefromstring($image)['mime'] ?? null) !== 'image/jpeg') {
            throw ValidationException::withMessages(['photo' => 'Foto tidak valid.']);
        }

        return $image;
    }

    public static function put(string $path, string $image): void
    {
        Storage::disk('local')->put($path, Crypt::encryptString($image));
    }

    public static function response(string $path)
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response(Crypt::decryptString(Storage::disk('local')->get($path)), 200, [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
