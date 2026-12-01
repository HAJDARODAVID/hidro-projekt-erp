<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The fields of Assets -> Vehicle info (VehicleFieldsConfigService::CATALOG) that are saved on the vehicle.
 * Every column is nullable: a company shows only the fields it uses (customize/{company}/vehicle_fields.json).
 * The company's own fields are saved in custom_fields (JSON).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_cars', function (Blueprint $table) {
            // Identification
            $table->string('vin', 17)->nullable()->after('model')->comment('chassis number');
            $table->string('variant')->nullable()->after('vin');
            $table->string('category', 100)->nullable()->after('variant')->comment('M1, N1, ...');
            $table->string('body_type', 100)->nullable()->after('category');
            $table->string('colour')->nullable()->after('body_type');
            $table->date('first_registration')->nullable()->after('dop');
            $table->string('registration_doc_no', 50)->nullable()->after('valid_to')->comment('registration certificate (prometna dozvola)');
            $table->string('owner')->nullable()->after('registration_doc_no');
            $table->string('registered_user')->nullable()->after('owner');
            $table->string('gps_tracker', 100)->nullable()->after('registered_user');
            // Technical data
            $table->string('fuel_type', 100)->nullable()->after('gps_tracker');
            $table->unsignedSmallInteger('engine_cc')->nullable()->after('fuel_type');
            $table->unsignedSmallInteger('power_kw')->nullable()->after('engine_cc');
            $table->string('emission_class', 100)->nullable()->after('power_kw');
            $table->unsignedSmallInteger('co2')->nullable()->after('emission_class')->comment('g/km');
            $table->string('gearbox', 100)->nullable()->after('co2');
            $table->string('drive', 100)->nullable()->after('gearbox');
            $table->unsignedInteger('gross_weight')->nullable()->after('drive')->comment('kg');
            $table->unsignedInteger('kerb_weight')->nullable()->after('gross_weight')->comment('kg');
            $table->unsignedInteger('payload')->nullable()->after('kerb_weight')->comment('kg');
            $table->unsignedInteger('towing_braked')->nullable()->after('payload')->comment('kg');
            $table->unsignedInteger('towing_unbraked')->nullable()->after('towing_braked')->comment('kg');
            $table->unsignedTinyInteger('seats')->nullable()->after('towing_unbraked');
            $table->string('dimensions')->nullable()->after('seats')->comment('length x width x height, mm');
            $table->decimal('cargo_volume', 6, 2)->nullable()->after('dimensions')->comment('m3');
            $table->unsignedSmallInteger('fuel_tank')->nullable()->after('cargo_volume')->comment('L');
            $table->string('tyre_size')->nullable()->after('fuel_tank');
            $table->json('extras')->nullable()->after('tyre_size')->comment('equipment: towbar, roof rack, ...');
            // Assignment
            $table->foreignId('responsible_id')->nullable()->after('extras')->constrained('workers')->nullOnDelete();
            $table->string('cost_centre')->nullable()->after('responsible_id');
            $table->string('allowed_drivers')->nullable()->after('cost_centre');
            $table->string('licence', 100)->nullable()->after('allowed_drivers');
            $table->text('keys_info')->nullable()->after('licence');
            $table->string('fuel_card')->nullable()->after('keys_info');
            $table->string('toll_device')->nullable()->after('fuel_card');
            // Service plan
            $table->date('last_service_date')->nullable()->after('last_service_at');
            $table->unsignedTinyInteger('service_every_months')->nullable()->after('service_every');
            $table->decimal('consumption_norm', 5, 2)->nullable()->after('service_every_months')->comment('L/100 km');
            // Purchase and financing
            $table->string('supplier')->nullable()->after('purchase_price');
            $table->string('invoice_no')->nullable()->after('supplier');
            $table->string('financing', 100)->nullable()->after('invoice_no');
            $table->string('lessor')->nullable()->after('financing');
            $table->string('contract_no')->nullable()->after('lessor');
            $table->decimal('instalment', 12, 2)->nullable()->after('contract_no');
            $table->date('financing_ends')->nullable()->after('instalment');
            $table->string('planned_replacement')->nullable()->after('financing_ends');
            // The company's own fields
            $table->json('custom_fields')->nullable()->after('planned_replacement');
        });
    }

    public function down(): void
    {
        Schema::table('company_cars', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_id');
            $table->dropColumn([
                'vin', 'variant', 'category', 'body_type', 'colour', 'first_registration', 'registration_doc_no', 'owner',
                'registered_user', 'gps_tracker', 'fuel_type', 'engine_cc', 'power_kw', 'emission_class', 'co2', 'gearbox',
                'drive', 'gross_weight', 'kerb_weight', 'payload', 'towing_braked', 'towing_unbraked', 'seats', 'dimensions',
                'cargo_volume', 'fuel_tank', 'tyre_size', 'extras', 'cost_centre', 'allowed_drivers', 'licence', 'keys_info',
                'fuel_card', 'toll_device', 'last_service_date', 'service_every_months', 'consumption_norm', 'supplier',
                'invoice_no', 'financing', 'lessor', 'contract_no', 'instalment', 'financing_ends', 'planned_replacement',
                'custom_fields',
            ]);
        });
    }
};
