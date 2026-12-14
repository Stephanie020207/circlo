<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A lender's private list of borrowers who may not request their items.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_blacklists')) {
            return;
        }

        Schema::create('borrower_blacklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');          // the lender who blacklists
            $table->foreignId('blocked_user_id')->constrained('users');   // the blacklisted borrower
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->unique(['owner_id', 'blocked_user_id']);
        });

        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE borrower_blacklists ADD CONSTRAINT borrower_blacklists_not_self_check CHECK (owner_id <> blocked_user_id)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_blacklists');
    }
};
