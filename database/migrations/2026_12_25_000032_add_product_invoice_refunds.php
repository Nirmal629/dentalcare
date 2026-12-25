<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('product_invoices',function(Blueprint $t){$t->string('status',20)->default('paid');$t->timestamp('refunded_at')->nullable();$t->string('refund_reason',200)->nullable();}); } public function down(): void { Schema::table('product_invoices',function(Blueprint $t){$t->dropColumn(['status','refunded_at','refund_reason']);}); } };
