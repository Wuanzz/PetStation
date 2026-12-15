<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->after('used_count');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('payment_transaction_ref', 100)->nullable()->after('payment_claimed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['payment_transaction_ref']);
            $table->dropColumn('payment_transaction_ref');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn('starts_at');
        });
    }
};
