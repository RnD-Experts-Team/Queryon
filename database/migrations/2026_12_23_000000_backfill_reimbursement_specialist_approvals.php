<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Specialist name and decision for entries saved without them, taken from the
     * Cognito export of 2026-12-23. form_id => [specialist name, approve].
     */
    private const ENTRIES = [
        '1405-23' => ['Dan Scott', 'Yes'],
        '1405-24' => ['Dan Scott', 'Yes'],
        '1405-25' => ['Leon Stark', 'Yes'],
        '1405-26' => ['Dan Scott', 'Yes'],
        '1405-27' => ['Dan Scott', 'Yes'],
        '1405-30' => ['Dan Scott', 'Yes'],
        '1405-31' => ['Dan Scott', 'Yes'],
        '1405-32' => ['Dan Scott', 'Yes'],
        '1405-44' => ['Dan Scott', 'Yes'],
        '1405-1763' => ['Ted Alexander', 'Yes'],
        '1405-1764' => ['Ted Alexander', 'Yes'],
        '1405-1771' => ['Ted Alexander', 'Yes'],
        '1405-1778' => ['Ted Alexander', 'Yes'],
        '1405-1781' => ['Ted Alexander', 'Yes'],
        '1405-1783' => ['Ted Alexander', 'Yes'],
        '1405-1784' => ['Ted Alexander', 'Yes'],
        '1405-1785' => ['Ted Alexander', 'Yes'],
        '1405-1786' => ['Jonathan Simmons', 'Yes'],
        '1405-1788' => ['Jonathan Simmons', 'Yes'],
        '1405-1789' => ['Ted Alexander', 'Yes'],
        '1405-1790' => ['Ted Alexander', 'Yes'],
        '1405-1792' => ['Jonathan Simmons', 'Yes'],
        '1405-1793' => ['Ted Alexander', 'Yes'],
        '1405-1796' => ['Jonathan Simmons', 'Yes'],
        '1405-1798' => ['Ted Alexander', 'No'],
        '1405-1799' => ['Ted Alexander', 'Yes'],
        '1405-1800' => ['Ted Alexander', 'Yes'],
        '1405-1803' => ['Jonathan Simmons', 'Yes'],
        '1405-1804' => ['Jonathan Simmons', 'Yes'],
        '1405-1807' => ['Jonathan Simmons', 'Yes'],
        '1405-1808' => ['Jonathan Simmons', 'Yes'],
        '1405-1809' => ['Dan Scott', 'Yes'],
        '1405-1810' => ['Ted Alexander', 'Yes'],
        '1405-1811' => ['Ted Alexander', 'Yes'],
        '1405-1812' => ['Ted Alexander', 'Yes'],
        '1405-1813' => ['Ted Alexander', 'Yes'],
        '1405-1814' => ['Dan Scott', 'Yes'],
        '1405-1815' => ['Jonathan Simmons', 'Yes'],
        '1405-1816' => ['Ted Alexander', 'Yes'],
        '1405-1817' => ['Jonathan Simmons', 'Yes'],
        '1405-1818' => ['Jonathan Simmons', 'Yes'],
        '1405-1819' => ['Ted Alexander', 'Yes'],
        '1405-1820' => ['Jonathan Simmons', 'Yes'],
        '1405-1821' => ['Ted Alexander', 'Yes'],
        '1405-1822' => ['Ted Alexander', 'Yes'],
        '1405-1823' => ['Jonathan Simmons', 'Yes'],
        '1405-1824' => ['Ted Alexander', 'Yes'],
        '1405-1825' => ['Ted Alexander', 'Yes'],
        '1405-1826' => ['Ted Alexander', 'Yes'],
        '1405-1827' => ['Ted Alexander', 'Yes'],
        '1405-1828' => ['Dan Scott', 'Yes'],
        '1405-1830' => ['Dan Scott', 'Yes'],
    ];

    public function up(): void
    {
        foreach (self::ENTRIES as $formId => [$name, $approve]) {
            // Only fill blanks, so anything a later webhook saved is left alone
            foreach (['group_manager_full_name' => $name, 'approve' => $approve] as $column => $value) {
                DB::table('reimbursement_requests')
                    ->where('form_id', $formId)
                    ->whereNull($column)
                    ->update([$column => $value]);
            }
        }
    }

    public function down(): void
    {
        // Data backfill: the filled values cannot be told apart from webhook ones
    }
};
