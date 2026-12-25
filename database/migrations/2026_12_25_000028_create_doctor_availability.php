<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('doctor_availability', function (Blueprint $table): void { $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); $table->foreignId('doctor_user_id')->constrained('users')->cascadeOnDelete(); $table->unsignedTinyInteger('weekday'); $table->time('starts_at'); $table->time('ends_at'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->unique(['clinic_id','doctor_user_id','weekday','starts_at','ends_at']); $table->index(['organization_id','clinic_id','doctor_user_id','weekday']); }); }
    public function down(): void { Schema::dropIfExists('doctor_availability'); }
};
