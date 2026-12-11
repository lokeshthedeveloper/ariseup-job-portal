<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class QueryHelper
{
    /**
     * Return a driver-compatible case-insensitive LIKE operator.
     */
    public static function likeOperator(?string $connection = null): string
    {
        $driver = DB::connection($connection)->getDriverName();

        return $driver === 'pgsql' ? 'ilike' : 'like';
    }
}
