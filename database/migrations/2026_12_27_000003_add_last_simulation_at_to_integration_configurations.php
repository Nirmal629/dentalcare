<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_configurations', function (Blueprint $table): void {
            $table->timestamp('last_simulation_at')->nullable()->after('last_success_at');
        });
    }

    public function down(): void
    {
        Schema::table('integration_configurations', function (Blueprint $table): void {
            $table->dropColumn('last_simulation_at');
        });
    }
};
