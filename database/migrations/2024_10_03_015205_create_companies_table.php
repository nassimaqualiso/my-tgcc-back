<?php

use App\Enums\IsActiveEnum;
use App\Models\CompanyGroup;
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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('label', 150)->nullable();
            $table->string('abv')->nullable();
            $table->foreignIdFor(CompanyGroup::class)->nullable();
            $table->enum('is_active', IsActiveEnum::toArray())->default(IsActiveEnum::ACTIVE->value);
            $table->string('ice', 15)->nullable();
            $table->string('rc', 10)->nullable();
            $table->string('city_rc', 100)->nullable();
            $table->string('patente', 10)->nullable();
            $table->string('cnss', 10)->nullable();
            $table->string('idf', 10)->nullable();
            $table->string('capital', 10)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->softDeletes();
            $table->userActions();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
