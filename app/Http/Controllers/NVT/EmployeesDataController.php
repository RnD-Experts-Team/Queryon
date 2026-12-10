<?php

namespace App\Http\Controllers\NVT;

use Illuminate\Http\Request;
use App\Models\EmployeesDataModel;
use App\Http\Controllers\Controller;

class EmployeesDataController extends Controller
{
    /**
     * Columns written to the CSV exports (all fields).
     */
    private const EXPORT_COLUMNS = [
        'id',
        'first_name_english',
        'first_and_last_name_english',
        'last_name_english',
        'first_name_arabic',
        'first_and_last_name_arabic',
        'last_name_arabic',
        'hiring_date',
        'pne_email',
        'personal_email',
        'sy_phone',
        'us_phone',
        'CLockInOutID',
        'img_link',
        'about_you',
        'password2',
        'shift',
        'what_group',
        'role_descriptor',
        'stores_number',
        'depatment_id',
        'depatment_label',
        'position_id',
        'position_label',
        'direct_manager1_id',
        'direct_manager1_label',
        'is_manager',
        'second_level_manager_id',
        'second_level_manager_label',
        'dm_email_id',
        'dm_email_label',
        'second_email_id',
        'second_email_label',
        'offboarded',
        'direct_manager2_id',
        'direct_manager2_label',
        'dm_email2_id',
        'dm_email2_label',
        'second_level_manager2_id',
        'second_level_manager2_label',
        'second_email2_id',
        'second_email2_label',
        'fingerprint_id',
        'emp_id',
        'fingerprint_id_increment_by',
        'emp_id_increment_by',
        'level',
        'tier',
        'entry_admin_link',
        'Cognito_ID',
        'entry_status',
        'entry_public_link',
        'entry_internal_link',
        'created_at',
        'updated_at',
    ];

    public function create(Request $request)
    {
        $data = json_decode($request->getContent(), true) ?? [];

        $employeeData = EmployeesDataModel::create($this->mapPayload($data));

        return response()->json([
            'message' => 'Employee data created successfully',
            'data'    => $employeeData
        ], 201);
    }

    public function update(Request $request)
    {
        $data = json_decode($request->getContent(), true) ?? [];

        // Ensure Cognito_ID is provided
        $cognitoId = $data['Entry']['Number'] ?? null;
        if (is_null($cognitoId)) {
            return response()->json(['message' => 'Cognito_ID not provided'], 400);
        }

        // Find the employee record using Cognito_ID
        $employeeData = EmployeesDataModel::where('Cognito_ID', $cognitoId)->first();
        if (!$employeeData) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        $updateData = $this->mapPayload($data);
        // Cognito_ID is the lookup key, never rewritten.
        unset($updateData['Cognito_ID']);

        $employeeData->update($updateData);

        return response()->json([
            'message' => 'Employee data updated successfully',
            'data'    => $employeeData
        ], 200);
    }

    public function destroy(Request $request)
    {
        // Decode the JSON payload into an associative array
        $data = json_decode($request->getContent(), true);
        $cognitoId = $data['Entry']['Number'] ?? null;

        if (is_null($cognitoId)) {
            return response()->json(['message' => 'Cognito_ID not provided'], 400);
        }

        // Find the record by Cognito_ID
        $employeeData = EmployeesDataModel::where('Cognito_ID', $cognitoId)->first();
        if (!$employeeData) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        // Delete the record
        $employeeData->delete();

        return response()->json([
            'message' => 'Employee data deleted successfully'
        ], 200);
    }

    /**
     * Map a Cognito webhook payload to Employees_Data columns.
     *
     * Only columns whose source key is present in the payload are returned, so an
     * update never wipes data for fields the form no longer sends (e.g. level,
     * tier, personal email on older records). A key that is present with a null
     * value still clears the column, which is how Cognito reports a cleared field.
     */
    private function mapPayload(array $data): array
    {
        $general  = $data['HookGeneralData'] ?? [];
        $work     = $data['HookWorkData'] ?? [];
        $internal = $data['HookInternal'] ?? [];
        $entry    = $data['Entry'] ?? [];

        $out = [];

        // Copy $source[$key] into $out[$column] when the key exists.
        $set = function (string $column, array $source, string $key, ?callable $cast = null) use (&$out) {
            if (array_key_exists($key, $source)) {
                $out[$column] = $cast ? $cast($source[$key]) : $source[$key];
            }
        };

        // Cognito lookup / name fields come as {"Id": ..., "Label": ...}; store both parts.
        $setRef = function (string $prefix, array $source, string $key) use (&$out) {
            if (array_key_exists($key, $source)) {
                $ref = is_array($source[$key]) ? $source[$key] : [];
                $out["{$prefix}_id"]    = $ref['Id'] ?? null;
                $out["{$prefix}_label"] = $ref['Label'] ?? null;
            }
        };

        $toInt  = fn ($v) => ($v === null || $v === '') ? null : (int) $v;
        $toText = fn ($v) => $this->toText($v);

        // ---- General data ----
        foreach ([
            'english' => ['HookEnglishName', 'english'],
            'arabic'  => ['HookArabicName', 'arabic'],
        ] as [$key, $suffix]) {
            $name = is_array($general[$key] ?? null) ? $general[$key] : [];
            $set("first_name_{$suffix}", $name, 'First');
            $set("first_and_last_name_{$suffix}", $name, 'FirstAndLast');
            $set("last_name_{$suffix}", $name, 'Last');
        }

        $set('hiring_date', $general, 'HookHiringDate');
        $set('pne_email', $general, 'HookPneEmail');
        $set('personal_email', $general, 'HookPersonalEmail');
        $set('sy_phone', $general, 'HookSYPhone');
        $set('us_phone', $general, 'HookUSPhone');
        $set('CLockInOutID', $general, 'HookClockInOutID');
        $set('about_you', $general, 'HookAboutYou');
        $set('password2', $general, 'HookPassword2');

        // Link to the uploaded picture (first file of the HookYourPicture array)
        if (array_key_exists('HookYourPicture', $general)) {
            $picture = is_array($general['HookYourPicture']) ? ($general['HookYourPicture'][0] ?? []) : [];
            $out['img_link'] = $picture['File'] ?? null;
        }

        // ---- Work data ----
        $set('shift', $work, 'HookShift');
        $set('what_group', $work, 'HookWhatGroup', $toText);
        $set('role_descriptor', $work, 'HookRoleDescriptor', $toText);
        $set('stores_number', $work, 'StoresNumber', $toText);
        $setRef('depatment', $work, 'HookDepatment');
        $setRef('position', $work, 'HookPosition');

        // ---- Internal data ----
        $setRef('direct_manager1', $internal, 'HookDirectManagerNameGroupManagerName1');
        $setRef('direct_manager2', $internal, 'HookDirectManagerNameGroupManagerName2');
        $setRef('second_level_manager', $internal, 'Hook_2ndLevelManager');
        $setRef('second_level_manager2', $internal, 'Hook_2ndLevelManager2');
        $setRef('dm_email', $internal, 'HookDmEmail');
        $setRef('dm_email2', $internal, 'HookDmEmail2');
        $setRef('second_email', $internal, 'Hook_2ndEmail');
        $setRef('second_email2', $internal, 'Hook_2ndEmail2');

        $set('is_manager', $internal, 'HookIsManager');
        // The form field is "Offboarded"; older payloads used "HookOffboarded".
        $set('offboarded', $internal, array_key_exists('Offboarded', $internal) ? 'Offboarded' : 'HookOffboarded');
        $set('fingerprint_id', $internal, 'FingerprintID', $toInt);
        $set('emp_id', $internal, 'EmpID', $toInt);
        $set('fingerprint_id_increment_by', $internal, 'FingerprintID_IncrementBy', $toInt);
        $set('emp_id_increment_by', $internal, 'EmpID_IncrementBy', $toInt);
        $set('level', $internal, 'HookLevel', $toInt);
        $set('tier', $internal, 'HookTier', $toInt);

        // ---- Entry metadata ----
        $set('entry_admin_link', $entry, 'AdminLink');
        $set('Cognito_ID', $entry, 'Number');
        $set('entry_status', $entry, 'Status');
        $set('entry_public_link', $entry, 'PublicLink');
        $set('entry_internal_link', $entry, 'InternalLink');

        return $out;
    }

    /**
     * Flatten a Cognito value to text. Choice / lookup fields may arrive as
     * {"Id","Label"} objects or lists of them; plain values pass through.
     */
    private function toText(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            if (array_key_exists('Label', $value)) {
                return $value['Label'];
            }

            return implode(', ', array_map(
                fn ($item) => is_array($item) ? ($item['Label'] ?? json_encode($item, JSON_UNESCAPED_UNICODE)) : (string) $item,
                $value
            ));
        }

        return (string) $value;
    }

    /**
     * Export EmployeesDataModel data as a CSV for Excel.
     */
    public function exportToExcel()
    {
        // Fetch all records from the Employees_Data table
        $data = EmployeesDataModel::all();
        $columns = self::EXPORT_COLUMNS;

        // Open a memory stream
        $handle = fopen('php://memory', 'r+');

        // Write CSV header row
        fputcsv($handle, $columns);

        // Loop through each record and write data to CSV
        foreach ($data as $item) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = $item->{$col};
            }
            fputcsv($handle, $row);
        }

        // Rewind the memory stream and get its contents
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        // Return the CSV as a response, with headers for Excel compatibility
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'inline; filename="employees_data.csv"');
    }

    /**
     * Return all EmployeesDataModel data as JSON.
     */
    public function getData()
    {
        // Fetch all records from the Employees_Data table
        $data = EmployeesDataModel::all();
        return response()->json($data);
    }

    /**
     * Export all EmployeesDataModel data as a downloadable CSV.
     */
    public function export()
    {
        // Fetch all records from the Employees_Data table
        $data = EmployeesDataModel::all();
        $columns = self::EXPORT_COLUMNS;

        // Define a callback that writes CSV rows directly to the output stream
        $callback = function() use ($data, $columns) {
            $file = fopen('php://output', 'w');
            // Write header row
            fputcsv($file, $columns);

            // Write each record as a CSV row
            foreach ($data as $item) {
                $row = [];
                foreach ($columns as $col) {
                    $row[] = $item->{$col};
                }
                fputcsv($file, $row);
            }
            fclose($file);
        };

        // Return a streaming download response using Laravel's response()->streamDownload method
        return response()->streamDownload($callback, 'employees_data.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
