<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A vehicle (company_cars) is the detail of one company asset (company_assets), 1:1.
 * The existing vehicles are linked by the installer 2026_11_30_120003_link_vehicles_to_assets.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_cars', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->unique()->after('id')->constrained('company_assets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('company_cars', function (Blueprint $table) {
            $table->dropConstrainedForeignId('asset_id');
        });
    }
};
