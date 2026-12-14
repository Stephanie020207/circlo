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
        Schema::table('reports', function (Blueprint $table) {
            $table->string('evidence_filename')->nullable();
            $table->string('evidence_mime_type', 100)->nullable();
            $table->unsignedBigInteger('evidence_size')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['evidence_filename', 'evidence_mime_type', 'evidence_size']);
        });
    }
};
