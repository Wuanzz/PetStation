<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'staff_department')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('staff_department', 30)->nullable()->after('role')->index();
            });
        }

        // Chuyển đổi tự động dữ liệu các tài khoản nhân viên cũ hiện có
        $legacyStaff = DB::table('users')
            ->where('role', 'staff')
            ->whereNull('staff_department')
            ->get(['id', 'name', 'email']);

        $warehouseStaffIds = [];

        foreach ($legacyStaff as $staff) {
            $email = mb_strtolower((string) $staff->email, 'UTF-8');
            $haystack = mb_strtolower(trim($staff->email.' '.$staff->name), 'UTF-8');

            $isWarehouse = $email === 'staff2@petstation.vn'
                || preg_match('/\bkho\b|warehouse/iu', $haystack) === 1;

            $department = $isWarehouse ? 'warehouse' : 'spa';

            DB::table('users')
                ->where('id', $staff->id)
                ->update(['staff_department' => $department]);

            if ($department === 'warehouse') {
                $warehouseStaffIds[] = $staff->id;
            }
        }

        DB::table('users')
            ->where('role', '!=', 'staff')
            ->whereNotNull('staff_department')
            ->update(['staff_department' => null]);

        if ($warehouseStaffIds !== [] && Schema::hasTable('appointments')) {
            DB::table('appointments')
                ->whereIn('staff_id', $warehouseStaffIds)
                ->whereIn('status', ['pending', 'confirmed'])
                ->update(['staff_id' => null]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'staff_department')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['staff_department']);
                $table->dropColumn('staff_department');
            });
        }
    }
};
