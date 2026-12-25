<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gateway_links', function (Blueprint $t) {
            $t->id();
            foreach (['organization_id','clinic_id','patient_id','appointment_request_id','initiator_id','amount_paise'] as $field) $t->unsignedBigInteger($field);
            $t->string('account');
            $t->string('link_id')->unique();
            $t->string('payment_id')->nullable()->unique();
            $t->uuid('reference')->unique();
            $t->text('url');
            $t->string('status', 20);
            $t->timestamps();
            $t->index(['appointment_request_id','status']);
            $t->foreign(['organization_id','clinic_id','patient_id','appointment_request_id'], 'gateway_visit_fk')
                ->references(['organization_id','clinic_id','patient_id','id'])->on('appointment_requests')->restrictOnDelete();
            $t->foreign(['organization_id','initiator_id'], 'gateway_actor_fk')->references(['organization_id','user_id'])->on('organization_user')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_links');
    }
};