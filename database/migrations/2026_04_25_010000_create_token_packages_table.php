<?php

use App\Models\TokenPackage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('token_amount');
            $table->unsignedBigInteger('price_amount');
            $table->string('price_currency', 3)->default('IDR');
            $table->unsignedInteger('display_order')->nullable();
            $table->string('status', 20)->default(TokenPackage::STATUS_DRAFT);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'updated_at']);
            $table->index(['display_order', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_packages');
    }
};
