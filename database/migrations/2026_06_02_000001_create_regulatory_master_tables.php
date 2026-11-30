<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strategies', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('official_number')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('source_page');
            $table->timestamps();
        });

        Schema::create('sub_strategies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('strategy_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('source_page')->nullable();
            $table->timestamps();
            $table->unique(['strategy_id', 'name']);
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('strategy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_strategy_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('source_page');
            $table->timestamps();
            $table->index(['strategy_id', 'sub_strategy_id']);
        });

        Schema::create('program_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('official_code')->nullable();
            $table->text('name');
            $table->unsignedSmallInteger('source_page');
            $table->timestamps();
            $table->index(['program_id', 'official_code']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_target_id')->nullable()->constrained()->nullOnDelete();
            $table->string('official_code');
            $table->text('name');
            $table->unsignedSmallInteger('source_page');
            $table->timestamps();
            $table->index(['program_id', 'official_code']);
        });

        Schema::create('outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->string('extraction_key')->unique();
            $table->text('name');
            $table->text('target_completion')->nullable();
            $table->text('institution_source_text')->nullable();
            $table->string('extraction_activity_code')->nullable();
            $table->text('extraction_note')->nullable();
            $table->unsignedSmallInteger('source_page');
            $table->timestamps();
            $table->index('target_completion');
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('output_institutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('output_id')->constrained()->cascadeOnDelete();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->text('source_text')->nullable();
            $table->string('review_status')->default('pending');
            $table->boolean('reporting_authorized')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['output_id', 'institution_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('output_institutions');
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('outputs');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('program_targets');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('sub_strategies');
        Schema::dropIfExists('strategies');
    }
};
