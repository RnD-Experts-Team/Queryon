<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some existing rows hold '0000-00-00 00:00:00' in created_at/updated_at. MySQL
        // strict mode rejects those whenever the table is rebuilt (the img_link change
        // below), so allow zero dates for this migration's session only. Data is untouched.
        $previousMode = $this->allowZeroDates();

        try {
            $this->applyChanges();
        } finally {
            if ($previousMode !== null) {
                DB::statement('SET SESSION sql_mode = ?', [$previousMode]);
            }
        }
    }

    /**
     * Drop NO_ZERO_DATE / NO_ZERO_IN_DATE from the session sql_mode.
     * Returns the original mode to restore, or null when not on MySQL/MariaDB.
     */
    private function allowZeroDates(): ?string
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return null;
        }

        $mode = (string) DB::selectOne('SELECT @@SESSION.sql_mode AS mode')->mode;

        $relaxed = implode(',', array_filter(
            explode(',', $mode),
            fn (string $flag) => ! in_array($flag, ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE'], true)
        ));

        DB::statement('SET SESSION sql_mode = ?', [$relaxed]);

        return $mode;
    }

    private function applyChanges(): void
    {
        Schema::table('Employees_Data', function (Blueprint $table) {
            // Cognito file URLs carry a long signed token and can outgrow varchar(255).
            $table->text('img_link')->nullable()->change();

            // HookWorkData
            $table->string('what_group')->nullable()->after('shift');
            $table->text('role_descriptor')->nullable()->after('what_group');
            $table->string('stores_number')->nullable()->after('role_descriptor');

            // HookInternal - second set of 2nd level manager / email lookups
            $table->string('second_level_manager2_id')->nullable()->after('dm_email2_label');
            $table->string('second_level_manager2_label')->nullable()->after('second_level_manager2_id');
            $table->string('second_email2_id')->nullable()->after('second_level_manager2_label');
            $table->string('second_email2_label')->nullable()->after('second_email2_id');

            // HookInternal - generated identifiers
            $table->unsignedBigInteger('fingerprint_id')->nullable()->after('second_email2_label');
            $table->unsignedBigInteger('emp_id')->nullable()->after('fingerprint_id');
            $table->integer('fingerprint_id_increment_by')->nullable()->after('emp_id');
            $table->integer('emp_id_increment_by')->nullable()->after('fingerprint_id_increment_by');
        });
    }

    public function down(): void
    {
        Schema::table('Employees_Data', function (Blueprint $table) {
            $table->dropColumn([
                'what_group',
                'role_descriptor',
                'stores_number',
                'second_level_manager2_id',
                'second_level_manager2_label',
                'second_email2_id',
                'second_email2_label',
                'fingerprint_id',
                'emp_id',
                'fingerprint_id_increment_by',
                'emp_id_increment_by',
            ]);

            // img_link intentionally stays text: shrinking it back to varchar(255)
            // would truncate or reject the long Cognito URLs already stored.
        });
    }
};
