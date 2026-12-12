<?php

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
        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('user_id')->after('id')->constrained()->cascadeOnDelete();
            $table->string('cv_path')->after('job_offer_id');
            $table->text('cover_letter')->nullable()->after('cv_path');
            $table->string('status')->default('sent')->after('cover_letter');
            $table->unique(['user_id', 'job_offer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'job_offer_id']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['cv_path', 'cover_letter', 'status']);
        });
    }
};
