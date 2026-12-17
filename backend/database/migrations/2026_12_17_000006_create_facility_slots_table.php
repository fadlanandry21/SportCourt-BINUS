<?php

use App\Enums\SlotStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 32)->default(SlotStatus::AVAILABLE->value)->index();
            $table->string('block_reason')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('blocked_at')->nullable();
            $table->timestamps();

            $table->unique(['facility_id', 'slot_date', 'start_time']);
            $table->index(['facility_id', 'slot_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_slots');
    }
};
