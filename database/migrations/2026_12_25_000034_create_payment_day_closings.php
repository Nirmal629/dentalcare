<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('payment_day_closings',function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->cascadeOnDelete();$t->foreignId('clinic_id')->constrained()->cascadeOnDelete();$t->date('closing_date');$t->unsignedBigInteger('cash_paise')->default(0);$t->unsignedBigInteger('gateway_paise')->default(0);$t->unsignedBigInteger('product_paise')->default(0);$t->unsignedBigInteger('refund_paise')->default(0);$t->unsignedBigInteger('combined_paise')->default(0);$t->foreignId('closed_by')->constrained('users')->restrictOnDelete();$t->timestamp('closed_at');$t->unique(['clinic_id','closing_date']);$t->index(['organization_id','closing_date']);}); } public function down(): void { Schema::dropIfExists('payment_day_closings'); } };
