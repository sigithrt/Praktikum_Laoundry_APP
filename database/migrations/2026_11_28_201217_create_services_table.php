<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('service_categories')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('unit', 20); // kg, pcs, pasang, m2
            $table->unsignedBigInteger('base_price');
            $table->decimal('minimum_quantity', 12, 3)->default(1.000);
            $table->decimal('quantity_step', 12, 3)->default(1.000);
            $table->unsignedInteger('estimated_hours')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
