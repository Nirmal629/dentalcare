<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('loyalty_redemptions', function (Blueprint $t) { $t->id(); $t->foreignId('organization_id')->constrained()->restrictOnDelete(); $t->foreignId('clinic_id')->constrained()->restrictOnDelete(); $t->foreignId('patient_id')->constrained()->restrictOnDelete(); $t->foreignId('redeemed_by')->constrained('users')->restrictOnDelete(); $t->unsignedInteger('points'); $t->unsignedBigInteger('value_paise'); $t->string('reason', 200); $t->timestamps(); $t->index(['organization_id','patient_id']); }); } public function down(): void { Schema::dropIfExists('loyalty_redemptions'); } };
