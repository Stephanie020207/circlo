<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// User Review gets returnedConditionRating: the lender's rating (1 to 5) of the item's condition when it came back.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('reviews', 'returned_condition_rating')) {
            return;
        }

        Schema::table('reviews', function (Blueprint $table) {
            $table->unsignedSmallInteger('returned_condition_rating')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('reviews', 'returned_condition_rating')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropColumn('returned_condition_rating');
            });
        }
    }
};
