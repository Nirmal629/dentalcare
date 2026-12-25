<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('product_invoice_items',function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->cascadeOnDelete();$t->foreignId('product_invoice_id')->constrained('product_invoices')->cascadeOnDelete();$t->foreignId('product_id')->constrained()->restrictOnDelete();$t->string('product_name',160);$t->string('product_sku',40);$t->unsignedInteger('quantity');$t->unsignedBigInteger('unit_paise');$t->unsignedBigInteger('total_paise');$t->timestamps();$t->index(['organization_id','product_invoice_id']);}); } public function down(): void { Schema::dropIfExists('product_invoice_items'); } };
