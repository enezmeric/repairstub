<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('phone', 40)->index();
            $table->string('email')->nullable();
            $table->text('note')->nullable();
            // Kept by the model for searching: digits of the phone, and the folded name and email.
            $table->string('phone_key', 40)->default('')->index();
            $table->text('search_text')->nullable();
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('category', 20);
            $table->string('brand', 80);
            $table->string('model', 120);
            $table->string('serial', 120)->nullable()->index();
            $table->text('note')->nullable();
            $table->text('search_text')->nullable();
            $table->timestamps();
        });

        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('customer_text');
            $table->json('message');
            $table->string('color', 7);
            $table->string('stage', 20)->index();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Not "jobs": Laravel's queue owns that table name.
        Schema::create('repairs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->string('code', 10)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('status_id')->constrained()->restrictOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('locale', 5);
            $table->text('fault');
            $table->text('accessories')->nullable();
            // Encrypted by the model, so it must be text.
            $table->text('passcode')->nullable();
            $table->unsignedBigInteger('estimated_price')->nullable();
            // Taken from the settings when the job is opened and kept: amounts never change meaning.
            $table->string('currency', 3);
            $table->date('promised_on')->nullable();
            $table->text('public_note')->nullable();
            $table->text('internal_note')->nullable();
            $table->string('price_answer', 10)->default('none');
            $table->timestamp('price_answered_at')->nullable();
            $table->unsignedInteger('price_revision')->default(0);
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamps();
        });

        Schema::create('repair_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('name', 160);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->timestamps();
        });

        Schema::create('repair_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->json('data')->nullable();
            $table->boolean('public')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('repair_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['repair_photos', 'repair_events', 'repair_items', 'repairs', 'statuses', 'devices', 'customers', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
