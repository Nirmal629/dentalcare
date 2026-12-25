<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('loyalty_accounts', function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('clinic_id');$t->unsignedBigInteger('patient_id');$t->unsignedInteger('points')->default(0);$t->timestamps();$t->unique(['organization_id','patient_id'],'loyalty_account_uq');$t->foreign(['organization_id','clinic_id','patient_id'])->references(['organization_id','clinic_id','id'])->on('patients')->restrictOnDelete();});
  Schema::create('loyalty_transactions', function(Blueprint $t){$t->id();$t->foreignId('organization_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('patient_id');$t->unsignedBigInteger('source_id');$t->string('source_type',40);$t->integer('points');$t->string('reason',80);$t->timestamps();$t->unique(['organization_id','source_type','source_id'],'loyalty_source_uq');$t->index(['organization_id','patient_id']);});
  foreach([['loyalty.view','View loyalty balances'],['loyalty.manage','Manage loyalty settings']] as $p){DB::table('permissions')->updateOrInsert(['key'=>$p[0]],['description'=>$p[1]]);$id=DB::table('permissions')->where('key',$p[0])->value('id');foreach(DB::table('roles')->whereIn('key',['super-admin','front-desk'])->pluck('id') as $role)DB::table('permission_role')->insertOrIgnore(['permission_id'=>$id,'role_id'=>$role]);}
 }
 public function down(): void {Schema::dropIfExists('loyalty_transactions');Schema::dropIfExists('loyalty_accounts');$ids=DB::table('permissions')->whereIn('key',['loyalty.view','loyalty.manage'])->pluck('id');DB::table('permission_role')->whereIn('permission_id',$ids)->delete();DB::table('permissions')->whereIn('id',$ids)->delete();}
};
