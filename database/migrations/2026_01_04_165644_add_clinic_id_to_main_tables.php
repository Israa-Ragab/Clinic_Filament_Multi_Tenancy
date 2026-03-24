<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = ['patients', 'doctors', 'appointments', 'nurses', 'services', 'payments', 'prescriptions','specialties'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('clinic_id')->nullable()->constrained()->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
   public function down(): void
{
    $tables = ['patients', 'doctors', 'appointments', 'nurses', 'services', 'payments', 'prescriptions','specialties'];

    foreach ($tables as $tableName) {
        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
         
            $table->dropForeign(['clinic_id']); 
     
            $table->dropColumn('clinic_id');
        });
    }
}
};
