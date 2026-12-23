<?php

namespace App\Http\Controllers;

use App\Models\ReimbursementRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class ReimbursementRequestController extends Controller
{
    /**
     * Store a new reimbursement request
     */
    public function create(Request $request)
    {
        return $this->upsertReimbursementRequest($request, 'store');
    }

    /**
     * Update an existing reimbursement request
     */
    public function update(Request $request)
    {
        return $this->upsertReimbursementRequest($request, 'update');
    }

    /**
     * Delete a reimbursement request
     */
    public function delete(Request $request)
    {
        $data = $request->json()->all();

        $formId = data_get($data, 'Id');
        if (! $formId) {
            return response()->json(['status' => 'error', 'message' => 'Missing Id'], 400);
        }

        ReimbursementRequest::where('form_id', $formId)->delete();

        return response()->json(['status' => 'deleted']);
    }

    /**
     * Export CSV of all reimbursement requests
     */
    public function exportCsv()
    {
        $requests = ReimbursementRequest::all();

        $headers = [
            'form_id',
            'store_manager_full_name',
            'manager_consulted_full_name',
            'employee_full_name',
            'store_label',
            'expense_date',
            'expense_description',
            'expenses_amount',
            'group_manager_full_name',
            'approve',
            'notes',
            'rejection_reason',
            'bi_full_name',
            'bi_approve',
            'bi_notes',
            'bi_rejection_reason',
            // Appended last so the existing column order in the Excel query stays intact
            'week_number',
        ];

        $filename ='employee_reimbursement_requests_'.now()->format('Y-m-d_H-i-s').'.csv';

        return Response::streamDownload(function () use ($requests, $headers) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM for Excel/Arabic correctness
            fprintf($out, "\xEF\xBB\xBF");

            fputcsv($out, $headers);

            foreach ($requests as $request) {
                fputcsv($out, [
                    $request->form_id,
                    $request->store_manager_full_name,
                    $request->manager_consulted_full_name,
                    $request->employee_full_name,
                    $request->store_label,
                    $request->expense_date,
                    $request->expense_description,
                    $request->expenses_amount,
                    $request->group_manager_full_name,
                    $request->approve,
                    $request->notes,
                    $request->rejection_reason,
                    $request->bi_full_name,
                    $request->bi_approve,
                    $request->bi_notes,
                    $request->bi_rejection_reason,
                    $request->week_number,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Core upsert logic for store and update
     */
    private function upsertReimbursementRequest(Request $request, string $endpointType)
    {
        $data = $request->json()->all();

        // Validate required pieces
        $validator = Validator::make($data, [
            'Id' => 'required|string',
            // Expense Date is hidden on the form, Week# replaces it
            'SM.ExpenseDate' => 'nullable|date',
            'SM.Week' => 'nullable|integer|min:1|max:52',
            'SM.ExpenseDescription' => 'required|string',
            'SM.ExpenseAmount' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid payload',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = ReimbursementRequest::updateOrCreate(
                ['form_id' => data_get($data, 'Id')],
                [
                    'form_id' => data_get($data, 'Id'),

                    // Store Manager section (SM)
                    'store_manager_full_name' => data_get($data, 'SM.StoreManagerFullName.FirstAndLast'),
                    'manager_consulted_full_name' => data_get($data, 'SM.ManagerConsultedFullName.FirstAndLast'),
                    'employee_full_name' => data_get($data, 'SM.EmployeeFullName.FirstAndLast'),
                    'store_label' => data_get($data, 'SM.Store.Label'),
                    'expense_date' => data_get($data, 'SM.ExpenseDate'),
                    'week_number' => data_get($data, 'SM.Week'),
                    'expense_description' => data_get($data, 'SM.ExpenseDescription'),
                    'expenses_amount' => data_get($data, 'SM.ExpenseAmount'),

                    // GM section
                    // The form renamed GMFullName to SpecialistFullName; the column keeps its
                    // old name so the Excel query is unaffected. Fallback covers old payloads.
                    'group_manager_full_name' => data_get($data, 'GM.SpecialistFullName.FirstAndLast')
                        ?? data_get($data, 'GM.GMFullName.FirstAndLast'),
                    'approve' => data_get($data, 'GM.Approve'),
                    'notes' => data_get($data, 'GM.Note'), // FIX: "Note" not "Notes"
                    'rejection_reason' => data_get($data, 'GM.RejectionReason'),

                    // BI section
                    'bi_full_name' => data_get($data, 'BI.BIName.FirstAndLast'),
                    'bi_approve' => data_get($data, 'BI.Approve'),
                    'bi_notes' => data_get($data, 'BI.Note'), // FIX: "Note" not "Notes"
                    'bi_rejection_reason' => data_get($data, 'BI.RejectionReason'),
                ]
            );

            return response()->json([
                'status' => $endpointType === 'store' ? 'created' : 'updated',
                'form_id' => $result->form_id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Reimbursement request webhook failed', [
                'endpoint' => $endpointType,
                'form_id' => data_get($data, 'Id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Webhook processing failed'], 500);
        }
    }
}
