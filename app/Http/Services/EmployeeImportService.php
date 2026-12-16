<?php

namespace App\Http\Services;

use App\Enums\Gender;
use App\Http\Requests\EmployeeRequest;
use App\Models\Company;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Imports the employees of a company from a CSV file.
 *
 * The import is all or nothing: when any row is invalid no employee is
 * stored and the errors are reported per row under the `rows.{line}` keys.
 */
class EmployeeImportService
{
    /**
     * CSV column => employee attribute.
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'primer_nombre' => 'first_name',
        'segundo_nombre' => 'second_first_name',
        'primer_apellido' => 'last_name',
        'segundo_apellido' => 'second_last_name',
        'cedula' => 'id_card',
        'fecha_nacimiento' => 'birthday',
        'fecha_ingreso' => 'hired_at',
        'telefono' => 'phone',
        'email' => 'email',
        'genero' => 'gender',
    ];

    public const MAX_ROWS = 1000;

    private const MAX_REPORTED_ERRORS = 20;

    /**
     * Imports the file and returns the number of created employees.
     *
     * @throws ValidationException
     */
    public function import(Company $company, UploadedFile $file): int
    {
        $rows = $this->readRows($file);

        $this->validateRows($company, $rows);

        DB::transaction(function () use ($company, $rows) {
            foreach ($rows as $attributes) {
                $company->employees()->create($attributes);
            }
        });

        return count($rows);
    }

    /**
     * Reads the CSV rows keyed by their line number in the file.
     *
     * @return array<int, array<string, string|null>>
     *
     * @throws ValidationException
     */
    private function readRows(UploadedFile $file): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $this->contentsAsUtf8($file));
        $headerLine = array_shift($lines) ?? '';
        $delimiter = substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';

        $header = array_map(
            fn (string $column): string => Str::of($column)->trim()->lower()->ascii()->replace(' ', '_')->value(),
            str_getcsv($headerLine, $delimiter, escape: ''),
        );

        $missingColumns = array_diff(['primer_nombre', 'primer_apellido', 'cedula', 'fecha_nacimiento', 'fecha_ingreso'], $header);

        if ($missingColumns !== []) {
            throw ValidationException::withMessages([
                'file' => 'Faltan columnas obligatorias: '.implode(', ', $missingColumns).'.',
            ]);
        }

        $rows = [];

        foreach ($lines as $index => $line) {
            if (trim($line, " \t".$delimiter) === '') {
                continue;
            }

            $values = str_getcsv($line, $delimiter, escape: '');
            $rows[$index + 2] = $this->mapRow($header, $values);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'El archivo no contiene empleados.']);
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'El archivo no puede tener más de '.self::MAX_ROWS.' empleados.',
            ]);
        }

        return $rows;
    }

    /**
     * Turns the CSV values into employee attributes.
     *
     * @param  list<string>  $header
     * @param  list<string|null>  $values
     * @return array<string, string|null>
     */
    private function mapRow(array $header, array $values): array
    {
        $attributes = [];

        foreach ($header as $position => $column) {
            if (! isset(self::COLUMNS[$column])) {
                continue;
            }

            $value = trim((string) ($values[$position] ?? ''));
            $attributes[self::COLUMNS[$column]] = $value === '' ? null : $value;
        }

        if (isset($attributes['gender'])) {
            $attributes['gender'] = $this->normalizeGender($attributes['gender']);
        }

        foreach (['birthday', 'hired_at'] as $date) {
            if (isset($attributes[$date]) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $attributes[$date], $matches)) {
                $attributes[$date] = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
            }
        }

        return $attributes;
    }

    /**
     * Accepts the Spanish labels and initials as well as the enum values.
     */
    private function normalizeGender(string $gender): string
    {
        $normalized = Str::of($gender)->lower()->ascii()->value();

        return match ($normalized) {
            'masculino', 'm', 'hombre' => Gender::MALE->value,
            'femenino', 'f', 'mujer' => Gender::FEMALE->value,
            'otro', 'o' => Gender::OTHER->value,
            default => $normalized,
        };
    }

    /**
     * Validates every row and the id cards repeated inside the file.
     *
     * @param  array<int, array<string, string|null>>  $rows
     *
     * @throws ValidationException
     */
    private function validateRows(Company $company, array $rows): void
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'second_first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'second_last_name' => ['nullable', 'string', 'max:255'],
            'id_card' => ['required', 'string', 'max:20', Rule::unique('employees', 'id_card')],
            'birthday' => ['required', 'date', 'before:today'],
            'hired_at' => ['required', 'date', 'after:birthday', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
        ];
        $messages = (new EmployeeRequest)->messages();
        $errors = [];
        $seenIdCards = [];

        foreach ($rows as $line => $attributes) {
            $validator = Validator::make($attributes, $rules, $messages);
            $rowErrors = $validator->errors()->all();

            $idCard = $attributes['id_card'] ?? null;

            if ($idCard !== null && isset($seenIdCards[$idCard])) {
                $rowErrors[] = "La cédula se repite en la fila {$seenIdCards[$idCard]}.";
            }

            if ($idCard !== null) {
                $seenIdCards[$idCard] ??= $line;
            }

            if ($rowErrors !== []) {
                $errors["rows.{$line}"] = "Fila {$line}: ".implode(' ', $rowErrors);
            }

            if (count($errors) >= self::MAX_REPORTED_ERRORS) {
                break;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Reads the file as UTF-8, removing the BOM and converting from the
     * Windows encoding that Excel uses for CSV files.
     */
    private function contentsAsUtf8(UploadedFile $file): string
    {
        $contents = (string) file_get_contents($file->getRealPath());
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        return $contents;
    }
}
