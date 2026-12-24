<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('website_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->uuid('event_id');
            $table->string('page', 160);
            $table->string('kind', 8);
            $table->char('visitor', 64);
            $table->date('day');
            $table->unique(['organization_id', 'event_id']);
            $table->index(['organization_id', 'day', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_events');
    }
};
