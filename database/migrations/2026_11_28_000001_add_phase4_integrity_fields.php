<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('stock_quantity')->index();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('payment_claimed_at')->nullable()->after('payment_status');
            $table->timestamp('payment_expires_at')->nullable()->after('payment_claimed_at')->index();
            $table->string('payment_transaction_ref', 100)->nullable()->after('payment_expires_at')->index();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('counter')->after('deposit_amount');
            $table->timestamp('payment_claimed_at')->nullable()->after('payment_status');
            $table->string('refund_status', 20)->nullable()->after('payment_claimed_at')->index();
            $table->text('refund_note')->nullable()->after('refund_status');
        });

        Schema::create('appointment_payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 50);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['appointment_id', 'event_type']);
        });

        Schema::create('review_duplicate_archives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_review_id')->unique();
            $table->json('payload');
            $table->timestamp('archived_at');
        });

        // Preserve the earliest review if legacy data contains duplicates before
        // enforcing the application invariant at database level.
        DB::table('reviews')
            ->select('user_id', 'product_id', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as aggregate'))
            ->groupBy('user_id', 'product_id')
            ->having('aggregate', '>', 1)
            ->get()
            ->each(function ($duplicate): void {
                $duplicates = DB::table('reviews')
                    ->where('user_id', $duplicate->user_id)
                    ->where('product_id', $duplicate->product_id)
                    ->where('id', '<>', $duplicate->keep_id)
                    ->get();

                foreach ($duplicates as $review) {
                    DB::table('review_duplicate_archives')->insert([
                        'original_review_id' => $review->id,
                        'payload' => json_encode((array) $review, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'archived_at' => now(),
                    ]);
                }

                DB::table('reviews')->whereIn('id', $duplicates->pluck('id'))->delete();
            });

        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(['user_id', 'product_id'], 'reviews_user_product_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique('reviews_user_product_unique');
        });

        Schema::dropIfExists('review_duplicate_archives');
        Schema::dropIfExists('appointment_payment_events');

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['refund_status']);
            $table->dropColumn(['payment_method', 'payment_claimed_at', 'refund_status', 'refund_note']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_expires_at']);
            $table->dropIndex(['payment_transaction_ref']);
            $table->dropColumn(['payment_claimed_at', 'payment_expires_at', 'payment_transaction_ref']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropColumn('is_active');
        });
    }
};
