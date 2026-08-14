<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class PatientCsvImporter
{
    /** @var array<int, string> */
    private const REQUIRED_COLUMNS = [
        'name',
        'gender',
        'birth_date',
        'mrn',
        'room',
        'admission_date',
        'attending_md',
        'diagnosis',
        'diet_order',
        'activity_level',
        'procedure',
        'status',
        'isolation',
        'unit',
    ];

    /**
     * @return array{imported: int, errors: array<int, string>}
     */
    public function import(string $path, User $user): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return ['imported' => 0, 'errors' => ['Could not open the uploaded file.']];
        }

        $headers = fgetcsv($handle);

        if ($headers === false || $headers === null) {
            fclose($handle);

            return ['imported' => 0, 'errors' => ['CSV is empty.']];
        }

        $headers = array_map(self::normalizeHeader(...), $headers);
        $missing = array_diff(self::REQUIRED_COLUMNS, $headers);

        if ($missing !== []) {
            fclose($handle);

            return [
                'imported' => 0,
                'errors' => ['Missing required columns: '.implode(', ', $missing)],
            ];
        }

        $imported = 0;
        $errors = [];
        $row = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $row++;

            if ($values === [null] || array_filter($values, fn ($v) => $v !== null && $v !== '') === []) {
                continue;
            }

            $assoc = array_combine(
                $headers,
                array_pad($values, count($headers), null),
            );

            $payload = array_intersect_key($assoc, array_flip(self::REQUIRED_COLUMNS));

            $validator = Validator::make($payload, [
                'name' => ['required', 'string', 'max:255'],
                'gender' => ['required', 'string', 'max:255'],
                'birth_date' => ['required', 'date', 'before:today'],
                'mrn' => ['required', 'string', 'max:255'],
                'room' => ['required', 'string', 'max:255'],
                'admission_date' => ['required', 'date'],
                'attending_md' => ['required', 'string', 'max:255'],
                'diagnosis' => ['required', 'string', 'max:255'],
                'diet_order' => ['required', 'string', 'max:255'],
                'activity_level' => ['required', 'string', 'max:255'],
                'procedure' => ['required', 'string', 'max:255'],
                'status' => ['required', 'string', 'max:255'],
                'isolation' => ['required', 'string', 'max:255'],
                'unit' => ['required', 'string', 'max:255'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Row {$row}: ".implode(', ', $validator->errors()->all());

                continue;
            }

            Patient::create([
                ...$validator->validated(),
                'uuid' => (string) Str::uuid(),
                'user_id' => $user->id,
            ]);

            $imported++;
        }

        fclose($handle);

        return ['imported' => $imported, 'errors' => $errors];
    }

    private static function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->trim()
            ->lower()
            ->replace(['  ', ' ', '-'], ['_', '_', '_'])
            ->toString();
    }
}
