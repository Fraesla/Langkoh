<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** CSV dipakai untuk ekspor dan impor karena bisa dibuka dan disimpan langsung dari Excel. */
class Csv
{
    public static function download(string $name, array $header, iterable $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header, escape: '');
            foreach ($rows as $row) {
                // Cegah teks dijalankan sebagai rumus saat dibuka di Excel
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) && ! is_numeric($v) ? "'$v" : (string) $v, $row), escape: '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Baris sebagai array berkunci nama kolom. Pemisah , atau ; (Excel Indonesia) dikenali otomatis. */
    public static function read(UploadedFile $file, array $required): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $file->get())));
        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($lines[0], $delimiter, escape: ''));

        if ($missing = array_diff($required, $header)) {
            throw ValidationException::withMessages(['file' => 'Kolom kurang: '.implode(', ', $missing)]);
        }
        if (count($lines) > 1001) {
            throw ValidationException::withMessages(['file' => 'Maksimal 1000 baris per impor.']);
        }

        $rows = [];
        foreach (array_slice($lines, 1) as $i => $line) {
            if (trim($line, " \t,;") === '') {
                continue;
            }
            $values = array_pad(str_getcsv($line, $delimiter, escape: ''), count($header), '');
            $rows[$i + 2] = array_map('trim', array_combine($header, array_slice($values, 0, count($header))));
        }

        return $rows;
    }
}
