<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('products',function(Blueprint $t){$t->unsignedInteger('stock_quantity')->default(100);$t->unsignedInteger('low_stock_threshold')->default(5);}); Schema::create('product_stock_movements',function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->cascadeOnDelete();$t->foreignId('product_id')->constrained()->cascadeOnDelete();$t->integer('quantity_delta');$t->string('reason',80);$t->unsignedBigInteger('actor_user_id')->nullable();$t->foreign('actor_user_id')->references('id')->on('users')->nullOnDelete();$t->uuid('reference')->nullable();$t->timestamps();$t->index(['organization_id','product_id']);}); }
 public function down(): void { Schema::dropIfExists('product_stock_movements'); Schema::table('products',function(Blueprint $t){$t->dropColumn(['stock_quantity','low_stock_threshold']);}); }
};
