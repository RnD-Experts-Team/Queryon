<?php

use App\Models\EmployeesDataModel;

const EMP_PICTURE_CREATE = 'https://www.cognitoforms.com/fa/djmtIhu4Z0eZM0MtbkdNbQ?token=IIl2XQIoyjNc0GM2jzXOHwFS48VTdRLkwKhw32wuW2GzYJVQBX1Ww56hGvM3OgKM57WUTRaxpu4bUeLdAM0sWw$$&redirect=0';
const EMP_PICTURE_UPDATE = 'https://www.cognitoforms.com/fa/djmtIhu4Z0eZM0MtbkdNbQ?token=IIl2XQIoyjNc0GM2jzXOHwFS48VTdRLkwKhw32wuW2GQKKWPirRy-zblLL9iOqrFVg9ToobN2jtv66vxbVh2aw$$&redirect=0';

function emptyRef(): array
{
    return ['Id' => null, 'Label' => null];
}

function employeeCreatePayload(): array
{
    return [
        'Form' => ['Id' => '244', 'InternalName' => 'NVTEmployeeDataWH', 'Name' => 'NVT_Employee Data (WH)'],
        'HookGeneralData' => [
            'HookEnglishName' => ['First' => 'Adler Test', 'FirstAndLast' => 'Adler Test Morgan Test', 'Last' => 'Morgan Test'],
            'HookArabicName' => ['First' => 'أوس اختبار', 'FirstAndLast' => 'أوس اختبار الجرماني اختبار', 'Last' => 'الجرماني اختبار'],
            'HookHiringDate' => '2026-12-10',
            'HookPneEmail' => 'adlertest@pneunited.com',
            'HookUSPhone' => '(159) 595-9595 x95959595',
            'HookYourPicture' => [[
                'ContentType' => 'image/png',
                'Id' => 'F-9e5NcNmtVI4609HRjhcdXk',
                'IsEncrypted' => true,
                'Name' => 'Screenshot 2026-10-28 045300.png',
                'Size' => 463047,
                'File' => EMP_PICTURE_CREATE,
            ]],
        ],
        'HookWorkData' => [
            'HookShift' => '3rd',
            'HookDepatment' => ['Id' => '174-8', 'Label' => 'Research and development'],
            'HookPosition' => ['Id' => '169-29', 'Label' => 'Senior Manager'],
            'HookWhatGroup' => null,
            'HookRoleDescriptor' => null,
            'StoresNumber' => null,
        ],
        'HookInternal' => [
            'HookDirectManagerNameGroupManagerName1' => emptyRef(),
            'HookIsManager' => 'No',
            'Hook_2ndLevelManager' => emptyRef(),
            'HookDmEmail' => emptyRef(),
            'Hook_2ndEmail' => emptyRef(),
            'Offboarded' => 'No',
            'HookDirectManagerNameGroupManagerName2' => emptyRef(),
            'HookDmEmail2' => emptyRef(),
            'FingerprintID' => null,
            'Hook_2ndLevelManager2' => emptyRef(),
            'Hook_2ndEmail2' => emptyRef(),
            'EmpID' => null,
            'FingerprintID_IncrementBy' => 1,
            'EmpID_IncrementBy' => 1,
        ],
        'Id' => '244-637',
        'Entry' => [
            'AdminLink' => 'https://www.cognitoforms.com/NVT16/244/entries/637',
            'Number' => 637,
            'Status' => 'Submitted',
            'Action' => 'Submit',
            'Version' => 1,
            'PublicLink' => 'https://www.cognitoforms.com/NVT16/NVTEmployeeDataWH#public',
            'InternalLink' => 'https://www.cognitoforms.com/NVT16/NVTEmployeeDataWH#internal',
        ],
    ];
}

function employeeUpdatePayload(): array
{
    $manager = fn (string $label) => ['Id' => '244-182', 'Label' => $label];

    $payload = employeeCreatePayload();
    $payload['HookGeneralData']['HookYourPicture'][0]['File'] = EMP_PICTURE_UPDATE;
    $payload['HookWorkData']['HookRoleDescriptor'] = 'dsfdsafdsfsafdsfadsfa';
    $payload['HookInternal'] = array_merge($payload['HookInternal'], [
        'HookDirectManagerNameGroupManagerName1' => $manager('Adler Morgan'),
        'HookIsManager' => 'Yes',
        'Hook_2ndLevelManager' => $manager('Adler Morgan'),
        'HookDmEmail' => $manager('adler@pneunited.com'),
        'Hook_2ndEmail' => $manager('adler@pneunited.com'),
        'Offboarded' => 'Yes',
        'HookDirectManagerNameGroupManagerName2' => $manager('Adler Morgan'),
        'HookDmEmail2' => $manager('adler@pneunited.com'),
        'FingerprintID' => 48856,
        'Hook_2ndLevelManager2' => $manager('Adler Morgan'),
        'Hook_2ndEmail2' => $manager('adler@pneunited.com'),
        'EmpID' => 85452,
    ]);
    $payload['Entry']['Version'] = 2;
    $payload['Entry']['Action'] = 'Update';

    return $payload;
}

it('creates an employee from the new payload, including the image link', function () {
    $this->postJson('/api/employees-data', employeeCreatePayload())
        ->assertCreated();

    $employee = EmployeesDataModel::where('Cognito_ID', 637)->firstOrFail();

    expect($employee->first_and_last_name_english)->toBe('Adler Test Morgan Test')
        ->and($employee->first_name_arabic)->toBe('أوس اختبار')
        ->and($employee->hiring_date)->toContain('2026-12-10')
        ->and($employee->img_link)->toBe(EMP_PICTURE_CREATE)
        ->and($employee->shift)->toBe('3rd')
        ->and($employee->depatment_label)->toBe('Research and development')
        ->and($employee->position_id)->toBe('169-29')
        ->and($employee->is_manager)->toBe('No')
        ->and($employee->offboarded)->toBe('No')
        ->and($employee->fingerprint_id)->toBeNull()
        ->and($employee->emp_id)->toBeNull()
        ->and($employee->fingerprint_id_increment_by)->toBe(1)
        ->and($employee->emp_id_increment_by)->toBe(1)
        ->and($employee->entry_status)->toBe('Submitted');
});

it('updates every new field and the image link', function () {
    $this->postJson('/api/employees-data', employeeCreatePayload())->assertCreated();

    $this->postJson('/api/employees-data/update', employeeUpdatePayload())->assertOk();

    $employee = EmployeesDataModel::where('Cognito_ID', 637)->firstOrFail();

    expect($employee->img_link)->toBe(EMP_PICTURE_UPDATE)
        ->and($employee->role_descriptor)->toBe('dsfdsafdsfsafdsfadsfa')
        ->and($employee->is_manager)->toBe('Yes')
        ->and($employee->offboarded)->toBe('Yes')
        ->and($employee->direct_manager1_id)->toBe('244-182')
        ->and($employee->direct_manager1_label)->toBe('Adler Morgan')
        ->and($employee->direct_manager2_label)->toBe('Adler Morgan')
        ->and($employee->second_level_manager_label)->toBe('Adler Morgan')
        ->and($employee->second_level_manager2_id)->toBe('244-182')
        ->and($employee->second_level_manager2_label)->toBe('Adler Morgan')
        ->and($employee->dm_email_label)->toBe('adler@pneunited.com')
        ->and($employee->dm_email2_label)->toBe('adler@pneunited.com')
        ->and($employee->second_email_label)->toBe('adler@pneunited.com')
        ->and($employee->second_email2_id)->toBe('244-182')
        ->and($employee->second_email2_label)->toBe('adler@pneunited.com')
        ->and($employee->fingerprint_id)->toBe(48856)
        ->and($employee->emp_id)->toBe(85452)
        ->and(EmployeesDataModel::count())->toBe(1);
});

it('keeps legacy columns that the new form no longer sends when updating', function () {
    $employee = EmployeesDataModel::create([
        'Cognito_ID' => 637,
        'personal_email' => 'keep@example.com',
        'sy_phone' => '0999',
        'level' => 3,
        'tier' => 2,
    ]);

    $this->postJson('/api/employees-data/update', employeeUpdatePayload())->assertOk();

    $employee->refresh();
    expect($employee->personal_email)->toBe('keep@example.com')
        ->and($employee->sy_phone)->toBe('0999')
        ->and($employee->level)->toBe(3)
        ->and($employee->tier)->toBe(2)
        ->and($employee->emp_id)->toBe(85452);
});

it('deletes an employee using the slimmed-down delete payload', function () {
    $this->postJson('/api/employees-data', employeeCreatePayload())->assertCreated();

    $deletePayload = [
        'Form' => ['Id' => '244'],
        'Id' => '244-637',
        'Entry' => ['Number' => 637, 'Status' => 'Submitted', 'Version' => 2, 'Action' => null],
    ];

    $this->postJson('/api/employees-data/delete', $deletePayload)->assertOk();

    expect(EmployeesDataModel::where('Cognito_ID', 637)->exists())->toBeFalse();
});

it('stores choice-style values for the group and stores number fields as text', function () {
    $payload = employeeCreatePayload();
    $payload['HookWorkData']['HookWhatGroup'] = ['Id' => '10-1', 'Label' => 'Group A'];
    $payload['HookWorkData']['StoresNumber'] = 4512;

    $this->postJson('/api/employees-data', $payload)->assertCreated();

    $employee = EmployeesDataModel::where('Cognito_ID', 637)->firstOrFail();
    expect($employee->what_group)->toBe('Group A')
        ->and($employee->stores_number)->toBe('4512');
});
