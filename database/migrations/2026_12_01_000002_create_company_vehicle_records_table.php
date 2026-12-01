<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The lists of Assets -> Vehicle info (VehicleFieldsConfigService::RECORDS): service history, deadlines,
 * documents, fuel, damage, fines, ... One row per entry; "type" says which list.
 * The values that are sorted, summed or shown in the overview have a column, the rest is in data (JSON).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_vehicle_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('company_cars')->cascadeOnDelete();
            $table->string('type', 30)->comment('VehicleFieldsConfigService::RECORDS');
            $table->date('date')->nullable()->comment('the main date of the entry');
            $table->date('due_at')->nullable()->comment('valid until / expires');
            $table->unsignedInteger('km')->nullable();
            $table->decimal('amount', 12, 2)->nullable()->comment('cost of the company, EUR');
            $table->string('state', 100)->nullable();
            $table->json('data')->nullable()->comment('the other fields of the entry');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'type', 'date']);
            $table->index(['type', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_vehicle_records');
    }
};
