<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('stock_counts',function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->cascadeOnDelete();$t->foreignId('product_id')->constrained('products')->restrictOnDelete();$t->unsignedInteger('system_quantity');$t->unsignedInteger('counted_quantity');$t->string('status',20)->default('pending');$t->foreignId('counted_by')->constrained('users')->restrictOnDelete();$t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamp('approved_at')->nullable();$t->timestamps();$t->index(['organization_id','status']);}); } public function down(): void {Schema::dropIfExists('stock_counts');} };
