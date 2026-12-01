<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function adminUser(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function importClass(): SchoolClass
{
    $teacher = Teacher::create([
        'employee_id' => 'T-1001',
        'first_name' => 'Ana',
        'last_name' => 'Reyes',
        'password' => 'password',
    ]);

    return SchoolClass::create([
        'teacher_id' => $teacher->id,
        'class_name' => 'Grade 1 - Sampaguita',
        'grade_level' => 'Grade 1',
        'section' => 'Sampaguita',
        'school_year' => '2026-2027',
    ]);
}

function previewImport(User $admin, SchoolClass $class, string $csv)
{
    return test()->actingAs($admin)->post(route('admin.students.import.preview'), [
        'students_file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        'grade_level' => $class->grade_level,
        'class_id' => $class->id,
    ]);
}

function submitPreview(User $admin, array $preview, ?array $rows = null)
{
    return test()->actingAs($admin)->post(route('admin.students.import.confirm'), [
        'token' => $preview['token'],
        'rows' => $rows ?? collect($preview['rows'])->map(fn ($row) => $row['data'])->all(),
    ]);
}

function fakeStudentXlsx(array $rows): UploadedFile
{
    $sharedStrings = [];
    $sheetRows = '';

    foreach ($rows as $rowIndex => $row) {
        $cells = '';

        foreach ($row as $columnIndex => $value) {
            $reference = chr(65 + $columnIndex).($rowIndex + 1);
            $value = (string) $value;

            if (preg_match('/^\d+$/', $value)) {
                $cells .= '<c r="'.$reference.'"><v>'.$value.'</v></c>';

                continue;
            }

            if (! isset($sharedStrings[$value])) {
                $sharedStrings[$value] = count($sharedStrings);
            }

            $cells .= '<c r="'.$reference.'" t="s"><v>'.$sharedStrings[$value].'</v></c>';
        }

        $sheetRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
    }

    $sharedItems = '';

    foreach (array_keys($sharedStrings) as $value) {
        $sharedItems .= '<si><t>'.htmlspecialchars($value, ENT_XML1).'</t></si>';
    }

    $zipPath = tempnam(sys_get_temp_dir(), 'student_xlsx_');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    $zip->addFromString(
        'xl/sharedStrings.xml',
        '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.$sharedItems.'</sst>'
    );
    $zip->addFromString(
        'xl/worksheets/sheet1.xml',
        '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>'
    );
    $zip->close();

    $contents = file_get_contents($zipPath);
    unlink($zipPath);

    return UploadedFile::fake()->createWithContent('students.xlsx', (string) $contents);
}

test('bulk import preview validates and enrolls students with automatic section assignment', function () {
    $admin = adminUser();
    $class = importClass();

    $csv = implode("\n", [
        'LRN,First Name,Middle Name,Last Name,Gender,Date of Birth,Address',
        '123456789012,Juan,Dela,Cruz,M,2015-06-12,Barangay Poblacion',
        '123456789013,Maria,,Santos,F,6/15/2015,',
    ]);

    $response = previewImport($admin, $class, $csv);

    $response->assertRedirect(route('admin.students.import'));

    $this->actingAs($admin)
        ->get(route('admin.students.import'))
        ->assertOk()
        ->assertSee('Review Imported Students')
        ->assertSee('123456789012');

    $preview = session('student_import_preview');

    expect($preview)->not->toBeNull()
        ->and($preview['rows'])->toHaveCount(2)
        ->and($preview['rows'][0]['errors'])->toBe([])
        ->and($preview['rows'][1]['errors'])->toBe([])
        ->and($preview['rows'][1]['data']['date_of_birth'])->toBe('2015-06-15');

    submitPreview($admin, $preview)->assertRedirect(route('admin.students.index'));

    $this->assertDatabaseHas('students', [
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'last_name' => 'Cruz',
        'gender' => 'Male',
        'class_id' => $class->id,
    ]);

    $this->assertDatabaseHas('students', [
        'lrn' => '123456789013',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'gender' => 'Female',
        'class_id' => $class->id,
    ]);

    $this->assertDatabaseHas('users', [
        'lrn' => '123456789012',
        'role' => 'student',
        'email' => '123456789012@student.ginatilan.edu.ph',
    ]);
});

test('bulk import blocks duplicate and invalid LRNs before enrollment', function () {
    $admin = adminUser();
    $class = importClass();

    $csv = implode("\n", [
        'LRN,First Name,Last Name,Date of Birth',
        '123456789012,Juan,Cruz,',
        '123456789012,Maria,Santos,',
        '12345,Bad,Lrn,',
        '123456789014,Ana,Lopez,2015-13-40',
    ]);

    previewImport($admin, $class, $csv)->assertRedirect(route('admin.students.import'));

    $this->actingAs($admin)
        ->get(route('admin.students.import'))
        ->assertOk()
        ->assertSee('Needs correction')
        ->assertSee('Duplicate LRN inside the uploaded file.');

    $preview = session('student_import_preview');

    expect($preview['rows'][0]['errors'])->toHaveKey('lrn')
        ->and($preview['rows'][1]['errors'])->toHaveKey('lrn')
        ->and($preview['rows'][2]['errors'])->toHaveKey('lrn')
        ->and($preview['rows'][3]['errors'])->toHaveKey('date_of_birth');

    submitPreview($admin, $preview)
        ->assertRedirect(route('admin.students.import'))
        ->assertSessionHasErrors('import');

    expect(Student::count())->toBe(0)
        ->and(User::where('role', 'student')->count())->toBe(0);
});

test('bulk import rejects an LRN that already exists in the student master list', function () {
    $admin = adminUser();
    $class = importClass();

    Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Existing',
        'last_name' => 'Student',
        'class_id' => $class->id,
    ]);

    $csv = implode("\n", [
        'LRN,First Name,Last Name',
        '123456789012,Juan,Cruz',
    ]);

    previewImport($admin, $class, $csv)->assertRedirect(route('admin.students.import'));

    $preview = session('student_import_preview');

    expect($preview['rows'][0]['errors']['lrn'])->toContain('already enrolled');

    submitPreview($admin, $preview)->assertSessionHasErrors('import');

    expect(Student::count())->toBe(1);
});

test('bulk import requires the section to belong to the selected grade level', function () {
    $admin = adminUser();
    $class = importClass();

    $this->actingAs($admin)->post(route('admin.students.import.preview'), [
        'students_file' => UploadedFile::fake()->createWithContent(
            'students.csv',
            "LRN,First Name,Last Name\n123456789012,Juan,Cruz"
        ),
        'grade_level' => 'Grade 2',
        'class_id' => $class->id,
    ])->assertSessionHasErrors('class_id');
});

test('bulk import reads Excel xlsx files', function () {
    $admin = adminUser();
    $class = importClass();

    $file = fakeStudentXlsx([
        ['LRN', 'First Name', 'Middle Name', 'Last Name', 'Gender'],
        ['123456789012', 'Juan', 'Dela', 'Cruz', 'M'],
    ]);

    $this->actingAs($admin)->post(route('admin.students.import.preview'), [
        'students_file' => $file,
        'grade_level' => $class->grade_level,
        'class_id' => $class->id,
    ])->assertRedirect(route('admin.students.import'));

    $preview = session('student_import_preview');

    expect($preview['rows'])->toHaveCount(1)
        ->and($preview['rows'][0]['errors'])->toBe([])
        ->and($preview['rows'][0]['data']['lrn'])->toBe('123456789012')
        ->and($preview['rows'][0]['data']['middle_name'])->toBe('Dela');
});

test('the bulk import CSV template can be downloaded', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('admin.students.import.template'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
