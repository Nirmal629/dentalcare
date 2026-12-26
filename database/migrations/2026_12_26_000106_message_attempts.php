<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('message_outbox', function (Blueprint $table) {
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('retry_at')->nullable();
            $table->string('outcome', 80)->nullable();
            $table->index(['status', 'retry_at']);
        });
    }

    public function down(): void
    {
        Schema::table('message_outbox', function (Blueprint $table) {
            $table->dropIndex(['status', 'retry_at']);
            $table->dropColumn(['attempts', 'retry_at', 'outcome']);
        });
    }
};
