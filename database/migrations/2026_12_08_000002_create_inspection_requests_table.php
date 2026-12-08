<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('inspection_requests')) {
            Schema::create('inspection_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('car_id')->constrained('cars')->cascadeOnDelete();
                $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('inspection_id')->nullable()->constrained('inspections')->nullOnDelete();
                $table->string('city', 80)->index();
                $table->string('address', 255);
                $table->date('scheduled_date');
                $table->text('notes')->nullable();
                // Pending -> Accepted -> In Progress (kode akses terverifikasi) -> Completed | Cancelled
                $table->string('status', 20)->default('Pending')->index();
                $table->string('access_code', 6);
                $table->unsignedTinyInteger('failed_attempts')->default(0);
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_requests');
    }
};
