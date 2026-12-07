<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('attendance_id')->constrained()->cascadeOnDelete();
            $t->foreignId('employee_id')->constrained();
            $t->unsignedSmallInteger('slot_index');
            $t->unsignedSmallInteger('interval_minutes')->default(60);
            $t->string('path');
            $t->string('note', 200)->nullable();
            $t->timestamp('taken_at')->useCurrent();
            $t->timestamps();
            $t->index(['attendance_id', 'slot_index']);
            $t->index('taken_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_photos');
    }
};
