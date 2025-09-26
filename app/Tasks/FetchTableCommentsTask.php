<?php

namespace App\Tasks;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Task for fetching table comments from the database
 */
class FetchTableCommentsTask
{
    /**
     * Execute the task to fetch a table's comment.
     *
     * @param string $tableName The name of the table
     * @param string $databaseName The name of the database
     * @return string|null The comment for the table or null if not found
     */
    public function execute(string $tableName, string $databaseName): ?string
    {
        try {
            // Get the database driver
            $driver = DB::connection()->getDriverName();
            
            // Different queries based on database type
            switch ($driver) {
                case 'mysql':
                    $result = DB::select("
                        SELECT table_comment 
                        FROM information_schema.tables 
                        WHERE table_schema = ? AND table_name = ?
                    ", [$databaseName, $tableName]);
                    
                    return $result[0]->table_comment ?? null;
                    
                case 'pgsql':
                    $result = DB::select("
                        SELECT obj_description(c.oid) as comment
                        FROM pg_catalog.pg_class c
                        JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
                        WHERE c.relname = ? AND n.nspname = ?
                    ", [$tableName, 'public']);
                    
                    return $result[0]->comment ?? null;
                    
                default:
                    Log::warning("Table comments not supported for driver: {$driver}");
                    return null;
            }
        } catch (\Exception $e) {
            Log::error("Error fetching comment for table {$tableName}: " . $e->getMessage());
            return null;
        }
    }
} 