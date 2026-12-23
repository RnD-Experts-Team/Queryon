<?php

use App\Models\ReimbursementRequest;

function reimbursementPayload(array $gm): array
{
    return [
        'Id' => '1405-1834',
        'SM' => [
            'StoreManagerFullName' => ['FirstAndLast' => 'Test Manager'],
            'ManagerConsultedFullName' => ['FirstAndLast' => 'Test Consulted'],
            'EmployeeFullName' => ['FirstAndLast' => 'Test Employee'],
            'Store' => ['Id' => '946-4', 'Label' => 'Broad - 3'],
            'ExpenseDate' => null,
            'Week' => 52,
            'ExpenseDescription' => 'Batteries',
            'ExpenseAmount' => 56.59,
        ],
        'GM' => $gm,
        'BI' => ['BIName' => ['FirstAndLast' => ' '], 'Approve' => null, 'Note' => null, 'RejectionReason' => null],
    ];
}

it('saves the specialist who approved the request', function () {
    $this->postJson('/api/reimbursement-requests/create', reimbursementPayload([
        'SpecialistFullName' => ['FirstAndLast' => ' '], 'Approve' => null, 'Note' => null,
    ]))->assertOk();

    expect(ReimbursementRequest::sole()->group_manager_full_name)->toBeNull();

    $this->postJson('/api/reimbursement-requests/update', reimbursementPayload([
        'SpecialistFullName' => ['FirstAndLast' => 'Test Specialist'], 'Approve' => 'Yes', 'Note' => 'ok',
    ]))->assertOk();

    expect(ReimbursementRequest::sole())
        ->group_manager_full_name->toBe('Test Specialist')
        ->approve->toBe('Yes')
        ->notes->toBe('ok');
});

it('exports the specialist approval in the money owed CSV', function () {
    $this->postJson('/api/reimbursement-requests/create', reimbursementPayload([
        'SpecialistFullName' => ['FirstAndLast' => 'Test Specialist'], 'Approve' => 'Yes',
    ]))->assertOk();

    $csv = app(\App\Http\Controllers\ReimbursementRequestController::class)->exportCsv();
    ob_start();
    $csv->sendContent();
    [$header, $row] = array_map(
        fn ($line) => str_getcsv($line, ',', '"', '\\'),
        explode("\n", trim(ob_get_clean(), "\xEF\xBB\xBF\n"))
    );

    expect(array_combine($header, $row))
        ->group_manager_full_name->toBe('Test Specialist')
        ->approve->toBe('Yes');
});

it('still reads the old GMFullName field', function () {
    $this->postJson('/api/reimbursement-requests/update', reimbursementPayload([
        'GMFullName' => ['FirstAndLast' => 'Old Manager'], 'Approve' => 'Yes',
    ]))->assertOk();

    expect(ReimbursementRequest::sole()->group_manager_full_name)->toBe('Old Manager');
});
