<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_orders', function(Blueprint $t){
            $t->uuid('checkout_key')->nullable();
            $t->unique(['patient_id','checkout_key']);
            $t->timestamp('reserved_until')->nullable()->index();
            $t->uuid('invoice_number')->nullable()->unique();
            $t->uuid('credit_number')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('patient_orders', function(Blueprint $t){
            $t->dropUnique(['patient_id','checkout_key']);
            $t->dropUnique(['invoice_number']);
            $t->dropUnique(['credit_number']);
            $t->dropIndex(['reserved_until']);
            $t->dropColumn(['checkout_key','reserved_until','invoice_number','credit_number']);
        });
    }
};
