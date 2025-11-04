<?php

use App\Enums\IsActiveEnum;
use App\Enums\isRequiredEnum;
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
        Schema::create('account_types', function (Blueprint $table) {
            $table->id();
            $table->string('label', 150)->nullable();
            $table->enum('is_active', IsActiveEnum::toArray())->default(IsActiveEnum::ACTIVE->value);
            $table->enum('is_required', isRequiredEnum::toArray())->default(isRequiredEnum::OUI->value);
            $table->softDeletes();
            $table->userActions();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_types');
    }
};
