<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['visit_payments', 'product_invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedInteger('discount_points')->default(0);
                $t->unsignedBigInteger('discount_paise')->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (['visit_payments', 'product_invoices'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['discount_points', 'discount_paise']));
        }
    }
};
