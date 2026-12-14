<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE item_listings DROP CONSTRAINT item_listings_listing_status_check');
        DB::statement("ALTER TABLE item_listings ADD CONSTRAINT item_listings_listing_status_check CHECK (listing_status IN ('Draft', 'Published', 'Removed'))");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::table('item_listings')
            ->where('listing_status', 'Draft')
            ->update(['listing_status' => 'Removed']);

        DB::statement('ALTER TABLE item_listings DROP CONSTRAINT item_listings_listing_status_check');
        DB::statement("ALTER TABLE item_listings ADD CONSTRAINT item_listings_listing_status_check CHECK (listing_status IN ('Published', 'Removed'))");
    }
};
