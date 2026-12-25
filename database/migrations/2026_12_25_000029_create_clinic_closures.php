<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('clinic_closures', function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->cascadeOnDelete();$t->foreignId('clinic_id')->constrained()->cascadeOnDelete();$t->date('closed_on');$t->string('reason',200)->nullable();$t->timestamps();$t->unique(['clinic_id','closed_on']);}); } public function down(): void { Schema::dropIfExists('clinic_closures'); } };
