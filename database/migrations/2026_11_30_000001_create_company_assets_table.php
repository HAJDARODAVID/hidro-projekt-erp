<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The company assets register: one row per asset, every category (vehicles, machinery, tools, IT, ...).
 * Type specific data lives in a 1:1 detail table (vehicles: company_cars.asset_id), small extras in custom_fields.
 * See App\Models\Assets\CompanyAsset.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_assets', function (Blueprint $table) {
            $table->id();
            $table->string('inventory_number', 50)->nullable()->unique();
            $table->string('category', 30)->index()->comment('CompanyAsset::CATEGORIES');
            $table->string('name')->nullable()->comment('vehicles: shown from company_cars when empty');
            $table->string('brand')->nullable()->comment('vehicles: company_cars.brand');
            $table->string('model')->nullable()->comment('vehicles: company_cars.model');
            $table->string('serial_number')->nullable()->comment('serial nr, VIN for vehicles');
            $table->string('status', 20)->nullable()->index()->comment('CompanyAsset::STATUSES; vehicles: company_cars.active');
            $table->string('location')->nullable()->comment('free text (storage, office, service) when not on a construction site');
            $table->foreignId('construction_site_id')->nullable()->constrained('construction_sites')->nullOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained('workers')->nullOnDelete()->comment('assigned to');
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 12, 2)->nullable()->comment('EUR; vehicles: company_cars.purchase_price');
            $table->unsignedTinyInteger('useful_life_years')->nullable()->comment('straight-line depreciation');
            $table->string('inspection_type')->nullable()->comment('vehicles: the registration (company_cars.valid_to)');
            $table->date('next_inspection')->nullable();
            $table->text('note')->nullable();
            $table->json('custom_fields')->nullable();
            $table->boolean('is_example')->default(FALSE)->index()->comment('example data, removed with the kill switch');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_assets');
    }
};
