<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_invoices', function (Blueprint $table) {
            $table->uuid('request_key')->nullable();
            $table->unique(['organization_id', 'request_key'], 'product_invoice_request_key_uq');
        });
    }

    public function down(): void
    {
        Schema::table('product_invoices', function (Blueprint $table) {
            $table->dropUnique('product_invoice_request_key_uq');
            $table->dropColumn('request_key');
        });
    }
};
