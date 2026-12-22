<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * A case-insensitive sort expression that orders rows the same way on every database.
 *
 * PostgreSQL's default collation (en_US.UTF-8) skips spaces and punctuation on its first pass, so it
 * put "AI Transparency Act (SB 942)" after "AI Transparency Act amendments (SB 1000)"; SQLite, which
 * the gating CI job uses, compares bytes. The "C" collation makes production order match: plain
 * code-point order of the lower-cased title.
 */
final class SortKey
{
    public static function lower(string $expression): string
    {
        return 'LOWER('.$expression.')'.(DB::connection()->getDriverName() === 'pgsql' ? ' COLLATE "C"' : '');
    }
}
