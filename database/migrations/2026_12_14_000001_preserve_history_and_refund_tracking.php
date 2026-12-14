<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('pets', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('orders', function (Blueprint $t) {
            $t->string('refund_status', 20)->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->foreignId('refund_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('appointments', fn (Blueprint $t) => $t->unsignedInteger('duration_minutes')->nullable());
        DB::table('appointments')->orderBy('id')->eachById(function ($row) {
            DB::table('appointments')->where('id', $row->id)->update(['duration_minutes' => DB::table('spa_services')->where('id', $row->spa_service_id)->value('duration_minutes')]);
        });
        // Fail explicitly if legacy references are duplicated. Never discard financial references.
        Schema::table('orders', fn (Blueprint $t) => $t->unique('payment_transaction_ref', 'orders_payment_transaction_ref_unique'));
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropUnique('orders_payment_transaction_ref_unique');
            $t->dropForeign(['refund_confirmed_by']);
            $t->dropColumn(['refund_status', 'refunded_at', 'refund_confirmed_by']);
        });
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('duration_minutes'));
        Schema::table('pets', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('users', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
