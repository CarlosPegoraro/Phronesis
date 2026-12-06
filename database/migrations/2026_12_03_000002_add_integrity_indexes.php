<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX comments_one_accepted_per_post ON comments (post_id) WHERE accepted');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE book_listings ADD CONSTRAINT listings_positive_price CHECK (price_cents > 0)');
            DB::statement('ALTER TABLE user_follows ADD CONSTRAINT follows_not_self CHECK (user_id <> target_id)');
            DB::statement('ALTER TABLE user_blocks ADD CONSTRAINT blocks_not_self CHECK (user_id <> target_id)');
            DB::statement("CREATE INDEX posts_search_gin ON posts USING GIN (to_tsvector('portuguese', title || ' ' || search_text))");
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS comments_one_accepted_per_post');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS posts_search_gin');
            DB::statement('ALTER TABLE book_listings DROP CONSTRAINT IF EXISTS listings_positive_price');
            DB::statement('ALTER TABLE user_follows DROP CONSTRAINT IF EXISTS follows_not_self');
            DB::statement('ALTER TABLE user_blocks DROP CONSTRAINT IF EXISTS blocks_not_self');
        }
    }
};
