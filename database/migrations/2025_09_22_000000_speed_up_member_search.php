<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    // Important: allow non-transactional statements (needed for CONCURRENTLY)
    public $withinTransaction = false;

    public function up(): void
    {
        // Extensions can be inside a txn, but leaving them here is fine
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent;');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');

        // Create an immutable wrapper function for unaccent
        DB::statement("
            CREATE OR REPLACE FUNCTION immutable_unaccent(text)
            RETURNS text AS \$\$
                SELECT unaccent('unaccent', \$1)
            \$\$ LANGUAGE sql IMMUTABLE STRICT;
        ");

        // Create trigram indexes using the immutable wrapper
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_members_name_trgm
                       ON church_app.members USING gin ((immutable_unaccent(lower(name))) gin_trgm_ops)');

        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_members_nickname_trgm
                       ON church_app.members USING gin ((immutable_unaccent(lower(nickname))) gin_trgm_ops)');

        // Regular index for attendance records
        DB::statement('CREATE INDEX IF NOT EXISTS idx_attendance_sermon_member
                       ON church_app.attendance_records (sermon_id, member_id)');
    }

    public function down(): void
    {
        // Drop indexes
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS church_app.idx_attendance_sermon_member');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS church_app.idx_members_nickname_trgm');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS church_app.idx_members_name_trgm');
        
        // Drop the wrapper function
        DB::statement('DROP FUNCTION IF EXISTS immutable_unaccent(text)');
    }
};