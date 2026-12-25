<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void {Schema::table('consultations',function(Blueprint $t){$t->json('treatment_items')->nullable()->after('diagnosis');});} public function down(): void {Schema::table('consultations',function(Blueprint $t){$t->dropColumn('treatment_items');});} };
