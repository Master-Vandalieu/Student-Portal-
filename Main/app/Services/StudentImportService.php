<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Throwable;
use ZipArchive;

class StudentImportService
{
    /**
     * Accepted column headings mapped to the student fields they represent.
     *
     * @var array<string, array<int, string>>
     */
    private const HEADER_ALIASES = [
        'lrn' => [
            'lrn',
            'learner reference number',
            'learner reference no',
            'learner ref no',
            'reference number',
        ],
        'first_name' => [
            'first name',
            'firstname',
            'given name',
            'given names',
        ],
        'middle_name' => [
            'middle name',
            'middlename',
            'middle initial',
            'mi',
        ],
        'last_name' => [
            'last name',
            'lastname',
            'surname',
            'family name',
        ],
        'name' => [
            'name',
            'student name',
            'learner name',
            'full name',
        ],
        'gender' => [
            'gender',
            'sex',
        ],
        'date_of_birth' => [
            'date of birth',
            'birth date',
            'birthdate',
            'birthday',
            'dob',
        ],
        'address' => [
            'address',
            'home address',
            'residential address',
        ],
        'grade_level' => [
            'grade level',
            'grade',
            'year level',
        ],
        'section' => [
            'section',
            'class',
            'class name',
            'section name',
        ],
        'teacher_name' => [
            'teacher',
            'adviser',
            'teacher name',
            'class adviser',
        ],
        'teacher_employee_id' => [
            'teacher id',
            'employee id',
            'adviser id',
            'teacher employee id',
        ],
        'school_year' => [
            'school year',
            'sy',
        ],
        'room' => [
            'room',
            'classroom',
        ],
    ];

    /**
     * Read an uploaded CSV or Excel file and return student rows keyed by field.
     *
     * @return array<int, array<string, mixed>>
     */
    public function readStudentsFile(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        $rawRows = match ($extension) {
            'csv', 'txt' => $this->readDelimitedFile((string) $file->getRealPath()),
            'xlsx' => $this->readXlsxFile((string) $file->getRealPath()),
            'xls' => throw new RuntimeException(
                'Legacy .xls files are not supported. Open the file in Excel and save it as .xlsx or .csv, then upload it again.'
            ),
            default => throw new RuntimeException(
                'Unsupported file type. Upload an Excel (.xlsx) or CSV (.csv/.txt) file.'
            ),
        };

        return $this->mapRows($rawRows);
    }

    /**
     * Validate every parsed row, including LRN uniqueness inside the file and in the database.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{row_number: int, data: array<string, mixed>, errors: array<string, string>}>
     */
    public function validateRows(array $rows, ?int $defaultClassId = null): array
    {
        $classes = SchoolClass::query()->get()->keyBy('id');

        $lrnCounts = [];
        foreach ($rows as $row) {
            $lrn = $this->normalizeLrn($row['lrn'] ?? '');
            if ($lrn !== '') {
                $lrnCounts[$lrn] = ($lrnCounts[$lrn] ?? 0) + 1;
            }
        }

        $lrns = array_keys($lrnCounts);

        $existingStudents = Student::withTrashed()
            ->whereIn('lrn', $lrns)
            ->pluck('lrn')
            ->mapWithKeys(fn ($lrn) => [(string) $lrn => true])
            ->all();

        $existingUsers = User::query()
            ->whereIn('lrn', $lrns)
            ->pluck('lrn')
            ->mapWithKeys(fn ($lrn) => [(string) $lrn => true])
            ->all();

        $validated = [];

        foreach ($rows as $index => $row) {
            $rawLrn = trim((string) ($row['lrn'] ?? ''));
            $lrn = $this->normalizeLrn($rawLrn);
            $gender = trim((string) ($row['gender'] ?? ''));
            $dateOfBirth = trim((string) ($row['date_of_birth'] ?? ''));
            $address = trim((string) ($row['address'] ?? ''));
            $gradeLevel = trim((string) ($row['grade_level'] ?? ''));
            $section = trim((string) ($row['section'] ?? ''));
            $teacherName = trim((string) ($row['teacher_name'] ?? ''));
            $teacherEmployeeId = trim((string) ($row['teacher_employee_id'] ?? ''));
            $schoolYear = trim((string) ($row['school_year'] ?? '')) ?: '2026-2027';
            $room = trim((string) ($row['room'] ?? ''));

            $classId = (int) ($row['class_id'] ?? $defaultClassId ?? 0);

            // Auto-match an existing section if Grade Level & Section are provided in the CSV
            if ($gradeLevel !== '' && $section !== '') {
                $matchedClass = $classes->first(function ($c) use ($gradeLevel, $section) {
                    return strcasecmp(trim((string) $c->grade_level), $gradeLevel) === 0
                        && strcasecmp(trim((string) $c->section), $section) === 0;
                });

                if ($matchedClass) {
                    $classId = (int) $matchedClass->id;
                }
            }

            $data = [
                'row_number' => (int) ($row['row_number'] ?? ($index + 2)),
                'lrn' => $lrn,
                'first_name' => trim((string) ($row['first_name'] ?? '')),
                'middle_name' => trim((string) ($row['middle_name'] ?? '')),
                'last_name' => trim((string) ($row['last_name'] ?? '')),
                'gender' => $gender,
                'date_of_birth' => $dateOfBirth,
                'address' => $address,
                'grade_level' => $gradeLevel,
                'section' => $section,
                'teacher_name' => $teacherName,
                'teacher_employee_id' => $teacherEmployeeId,
                'school_year' => $schoolYear,
                'room' => $room,
                'class_id' => $classId,
            ];

            $errors = [];

            // LRN validation -------------------------------------------------
            if ($lrn === '') {
                $errors['lrn'] = 'LRN is required.';
            } elseif (preg_match('/^\d+(\.\d+)?E\+?\d+$/i', $rawLrn)) {
                $errors['lrn'] = 'LRN was saved in scientific notation. Format the LRN column as Text and re-upload.';
            } elseif (! preg_match('/^\d{12}$/', $lrn)) {
                $errors['lrn'] = 'LRN must be exactly 12 digits.';
            } elseif (($lrnCounts[$lrn] ?? 0) > 1) {
                $errors['lrn'] = 'Duplicate LRN inside the uploaded file.';
            } elseif (isset($existingStudents[$lrn])) {
                $errors['lrn'] = 'This LRN is already enrolled in the student master list.';
            } elseif (isset($existingUsers[$lrn])) {
                $errors['lrn'] = 'This LRN already has a student portal account.';
            }

            // Name validation -----------------------------------------------
            if ($data['first_name'] === '') {
                $errors['first_name'] = 'First name is required.';
            } elseif (mb_strlen($data['first_name']) > 100) {
                $errors['first_name'] = 'First name must not exceed 100 characters.';
            }

            if ($data['last_name'] === '') {
                $errors['last_name'] = 'Last name is required.';
            } elseif (mb_strlen($data['last_name']) > 100) {
                $errors['last_name'] = 'Last name must not exceed 100 characters.';
            }

            if ($data['middle_name'] !== '' && mb_strlen($data['middle_name']) > 100) {
                $errors['middle_name'] = 'Middle name must not exceed 100 characters.';
            }

            // Gender validation ---------------------------------------------
            if ($gender !== '') {
                $normalizedGender = strtolower($gender);

                if (in_array($normalizedGender, ['m', 'male', 'boy'], true)) {
                    $data['gender'] = 'Male';
                } elseif (in_array($normalizedGender, ['f', 'female', 'girl'], true)) {
                    $data['gender'] = 'Female';
                } else {
                    $errors['gender'] = 'Gender must be Male or Female (M/F).';
                }
            }

            // Birth date validation -----------------------------------------
            if ($dateOfBirth !== '') {
                $parsedDate = $this->parseDate($dateOfBirth);

                if ($parsedDate === null) {
                    $errors['date_of_birth'] = 'Birth date is not valid. Use YYYY-MM-DD (example: 2018-06-12).';
                } elseif ($parsedDate->isFuture()) {
                    $errors['date_of_birth'] = 'Birth date cannot be in the future.';
                } else {
                    $data['date_of_birth'] = $parsedDate->toDateString();
                }
            }

            // Address validation --------------------------------------------
            if ($address !== '' && mb_strlen($address) > 500) {
                $errors['address'] = 'Address must not exceed 500 characters.';
            }

            // Grade level & section validation (either existing class_id OR Grade Level + Section columns)
            $hasCsvSection = ($gradeLevel !== '' && $section !== '');
            if (! $hasCsvSection && ($data['class_id'] <= 0 || ! $classes->has($data['class_id']))) {
                $errors['class_id'] = 'Provide Grade Level and Section in the CSV or select a section.';
            }

            $validated[] = [
                'row_number' => $data['row_number'],
                'data' => $data,
                'errors' => $errors,
            ];
        }

        return $validated;
    }

    /**
     * Auto-create Teachers, Sections, Students, and Student Portal Accounts in one transaction.
     *
     * @param  array<int, array{row_number: int, data: array<string, mixed>, errors: array<string, string>}>  $rows
     */
    public function importRows(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            $imported = 0;

            foreach ($rows as $row) {
                if (! empty($row['errors'])) {
                    throw new RuntimeException('One or more rows still contain errors.');
                }

                $data = $row['data'];
                $classId = (int) ($data['class_id'] ?? 0);

                // Resolve or auto-create Teacher + SchoolClass if Grade Level & Section are in the CSV
                if ($data['grade_level'] !== '' && $data['section'] !== '') {
                    $teacherId = $this->resolveOrCreateTeacher(
                        $data['teacher_employee_id'] ?? '',
                        $data['teacher_name'] ?? '',
                        $data['grade_level'],
                        $data['section']
                    );

                    $schoolClass = SchoolClass::whereRaw('LOWER(grade_level) = ?', [strtolower($data['grade_level'])])
                        ->whereRaw('LOWER(section) = ?', [strtolower($data['section'])])
                        ->first();

                    if (! $schoolClass) {
                        $schoolClass = SchoolClass::create([
                            'teacher_id' => $teacherId,
                            'class_name' => $data['grade_level'].' - '.$data['section'],
                            'grade_level' => $data['grade_level'],
                            'section' => $data['section'],
                            'school_year' => $data['school_year'] ?: '2026-2027',
                            'room' => $data['room'] !== '' ? $data['room'] : null,
                        ]);
                    }

                    $classId = $schoolClass->id;
                }

                $student = Student::create([
                    'lrn' => $data['lrn'],
                    'first_name' => $data['first_name'],
                    'middle_name' => $data['middle_name'] !== '' ? $data['middle_name'] : null,
                    'last_name' => $data['last_name'],
                    'gender' => $data['gender'] !== '' ? $data['gender'] : 'Male',
                    'date_of_birth' => $data['date_of_birth'] !== '' ? $data['date_of_birth'] : null,
                    'address' => $data['address'] !== '' ? $data['address'] : null,
                    'class_id' => $classId,
                ]);

                $this->createPortalAccount($student);
                $imported++;
            }

            return $imported;
        });
    }

    /**
     * Find an existing teacher or auto-create one with default password equal to their Employee ID.
     */
    private function resolveOrCreateTeacher(string $employeeId, string $teacherName, string $gradeLevel, string $section): int
    {
        if ($employeeId !== '') {
            $existing = Teacher::where('employee_id', $employeeId)->first();
            if ($existing) {
                return $existing->id;
            }
        }

        if ($teacherName !== '') {
            $existingByName = Teacher::whereRaw("CONCAT(first_name, ' ', last_name) = ?", [$teacherName])->first();
            if ($existingByName) {
                return $existingByName->id;
            }
        }

        $fallbackId = $employeeId !== ''
            ? $employeeId
            : 'TCH-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $gradeLevel.$section));

        $existingByFallback = Teacher::where('employee_id', $fallbackId)->first();
        if ($existingByFallback) {
            return $existingByFallback->id;
        }

        $parts = preg_split('/\s+/', trim($teacherName ?: "Adviser {$section}")) ?: ['Teacher', 'Adviser'];
        $firstName = array_shift($parts) ?: 'Teacher';
        $lastName = implode(' ', $parts) ?: 'Adviser';

        $teacher = Teacher::create([
            'employee_id' => $fallbackId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'password' => Hash::make($fallbackId),
        ]);

        return $teacher->id;
    }

    /**
     * Create the matching student portal login. The initial password is the LRN.
     */
    public function createPortalAccount(Student $student): User
    {
        $fullName = trim(
            $student->first_name.' '
            .($student->middle_name ? $student->middle_name.' ' : '')
            .$student->last_name
        );

        return User::updateOrCreate(
            ['lrn' => $student->lrn],
            [
                'name' => $fullName,
                'email' => $student->lrn.'@student.ginatilan.edu.ph',
                'role' => 'student',
                'password' => Hash::make($student->lrn),
            ]
        );
    }

    /**
     * Read CSV/TXT rows with automatic delimiter detection.
     *
     * @return array<int, array<int, string>>
     */
    private function readDelimitedFile(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('The uploaded file could not be opened.');
        }

        $firstLine = fgets($handle) ?: '';
        $firstLine = (string) preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);

        $delimiterCounts = [
            ',' => substr_count($firstLine, ','),
            ';' => substr_count($firstLine, ';'),
            "\t" => substr_count($firstLine, "\t"),
        ];

        arsort($delimiterCounts);
        $delimiter = array_key_first($delimiterCounts) ?? ',';
        $delimiter = $delimiterCounts[$delimiter] > 0 ? $delimiter : ',';

        rewind($handle);

        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if ($data === [null]) {
                continue;
            }

            $data[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) ($data[0] ?? ''));
            $rows[] = array_map(fn ($value) => trim((string) $value), $data);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Read the first worksheet of an .xlsx file without external dependencies.
     *
     * @return array<int, array<int, string>>
     */
    private function readXlsxFile(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to read .xlsx files.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('The .xlsx file could not be opened.');
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

            if ($sheetXml === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = (string) $zip->getNameIndex($i);

                    if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                        $sheetXml = $zip->getFromName($name);
                        break;
                    }
                }
            }

            if ($sheetXml === false) {
                throw new RuntimeException('No worksheet was found inside the .xlsx file.');
            }

            $sheet = simplexml_load_string($sheetXml);

            if ($sheet === false) {
                throw new RuntimeException('The .xlsx worksheet could not be parsed.');
            }

            $rows = [];

            foreach ($sheet->sheetData->row as $rowNode) {
                $values = [];

                foreach ($rowNode->c as $cell) {
                    $reference = (string) $cell['r'];
                    $columnIndex = $this->columnIndex($reference);
                    $type = (string) $cell['t'];
                    $value = (string) $cell->v;

                    if ($type === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) $cell->is->t;
                    }

                    $values[$columnIndex] = trim($value);
                }

                if (empty($values)) {
                    continue;
                }

                $lastColumn = max(array_keys($values));
                $normalized = [];

                for ($column = 0; $column <= $lastColumn; $column++) {
                    $normalized[] = $values[$column] ?? '';
                }

                $rows[] = $normalized;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $strings = [];
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return $strings;
        }

        $sharedStrings = simplexml_load_string($xml);

        if ($sharedStrings === false) {
            return $strings;
        }

        foreach ($sharedStrings->si as $item) {
            $text = '';

            foreach ($item->t as $part) {
                $text .= (string) $part;
            }

            if ($text === '' && isset($item->r)) {
                foreach ($item->r as $run) {
                    $text .= (string) $run->t;
                }
            }

            $strings[] = $text;
        }

        return $strings;
    }

    private function columnIndex(string $reference): int
    {
        $letters = (string) preg_replace('/\d+/', '', $reference);
        $index = 0;

        for ($i = 0; $i < strlen($letters); $i++) {
            $index = ($index * 26) + (ord(strtoupper($letters[$i])) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * Find the header row and convert every following row into field => value.
     *
     * @param  array<int, array<int, string>>  $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function mapRows(array $rawRows): array
    {
        $headerIndex = null;
        $columnMap = [];

        foreach ($rawRows as $index => $row) {
            $map = $this->mapHeaderRow($row);

            if (isset($map['lrn']) && (isset($map['last_name']) || isset($map['name']))) {
                $headerIndex = $index;
                $columnMap = $map;
                break;
            }
        }

        if ($headerIndex === null) {
            throw new RuntimeException(
                'Could not find the header row. Include columns for LRN, First Name, and Last Name.'
            );
        }

        $students = [];

        foreach (array_slice($rawRows, $headerIndex + 1) as $offset => $row) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $data = [];

            foreach (array_keys(self::HEADER_ALIASES) as $field) {
                $data[$field] = '';
            }

            foreach ($columnMap as $field => $columnIndex) {
                $data[$field] = trim((string) ($row[$columnIndex] ?? ''));
            }

            if (isset($columnMap['name'])) {
                [$lastName, $firstName, $middleName] = $this->splitFullName($data['name']);

                if (! isset($columnMap['last_name'])) {
                    $data['last_name'] = $lastName;
                }

                if (! isset($columnMap['first_name'])) {
                    $data['first_name'] = $firstName;
                }

                if (! isset($columnMap['middle_name']) && $data['middle_name'] === '') {
                    $data['middle_name'] = $middleName;
                }
            }

            $data['date_of_birth'] = $this->normalizeExcelDate($data['date_of_birth']);
            $data['row_number'] = $headerIndex + $offset + 2;

            $students[] = $data;
        }

        if ($students === []) {
            throw new RuntimeException('The uploaded file does not contain any student rows.');
        }

        return $students;
    }

    /**
     * @param  array<int, string>  $row
     * @return array<string, int>
     */
    private function mapHeaderRow(array $row): array
    {
        $map = [];

        foreach ($row as $index => $heading) {
            $normalized = $this->normalizeHeader((string) $heading);

            if ($normalized === '') {
                continue;
            }

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (! isset($map[$field]) && in_array($normalized, $aliases, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    private function normalizeHeader(string $heading): string
    {
        $heading = (string) preg_replace('/\([^)]*\)/', ' ', $heading);
        $heading = strtolower(trim($heading));
        $heading = (string) preg_replace('/[^a-z0-9]+/', ' ', $heading);

        return trim($heading);
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function splitFullName(string $name): array
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $name));

        if ($name === '') {
            return ['', '', ''];
        }

        if (str_contains($name, ',')) {
            [$lastName, $rest] = array_map('trim', explode(',', $name, 2));
            $parts = preg_split('/\s+/', $rest) ?: [];
            $firstName = (string) array_shift($parts);
            $middleName = implode(' ', $parts);

            return [$lastName, $firstName, $middleName];
        }

        $parts = preg_split('/\s+/', $name) ?: [];

        if (count($parts) === 1) {
            return ['', $parts[0], ''];
        }

        $lastName = (string) array_pop($parts);
        $firstName = (string) array_shift($parts);
        $middleName = implode(' ', $parts);

        return [$lastName, $firstName, $middleName];
    }

    private function normalizeLrn(mixed $value): string
    {
        $lrn = trim((string) $value);
        $lrn = ltrim($lrn, "'");
        $lrn = (string) preg_replace('/[\s\-]+/', '', $lrn);

        if (preg_match('/^(\d{12})\.0+$/', $lrn, $matches)) {
            $lrn = $matches[1];
        }

        return $lrn;
    }

    private function normalizeExcelDate(string $value): string
    {
        $value = trim($value);

        if ($value === '' || ! is_numeric($value)) {
            return $value;
        }

        $serial = (float) $value;

        if ($serial >= 1 && $serial <= 60000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $serial)->toDateString();
        }

        return $value;
    }

    private function parseDate(string $value): ?Carbon
    {
        $formats = [
            'Y-m-d',
            'Y/m/d',
            'm/d/Y',
            'n/j/Y',
            'm-d-Y',
            'n-j-Y',
            'd/m/Y',
            'j/n/Y',
            'd-m-Y',
            'F j, Y',
            'M j, Y',
            'j F Y',
            'd M Y',
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date instanceof Carbon && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }
}