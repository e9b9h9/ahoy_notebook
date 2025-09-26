<?php

namespace App\Tasks;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class FetchForeignKeysTask
{
    /**
     * Execute the task to fetch all foreign keys for a specific table.
     *
     * @param string $tableName
     * @param string $databaseName
     * @return array
     */
    public function execute(string $tableName, string $databaseName): array
    {
        try {
            $foreignKeys = [];
            
            // Query to get foreign key relationships
            $foreignKeysQuery = DB::select("
                SELECT
                    TABLE_NAME as table_name,
                    COLUMN_NAME as column_name,
                    REFERENCED_TABLE_NAME as referenced_table_name,
                    REFERENCED_COLUMN_NAME as referenced_column_name
                FROM
                    information_schema.KEY_COLUMN_USAGE
                WHERE
                    REFERENCED_TABLE_SCHEMA = '{$databaseName}'
                    AND TABLE_NAME = '{$tableName}'
                    AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            foreach ($foreignKeysQuery as $fk) {
                $foreignKeys[] = [
                    'sourceTable' => $tableName,
                    'sourceColumn' => $fk->column_name,
                    'targetTable' => $fk->referenced_table_name,
                    'targetColumn' => $fk->referenced_column_name,
                ];
            }
            
            return $foreignKeys;
            
        } catch (Exception $e) {
            Log::warning("Could not fetch foreign keys for {$tableName}: " . $e->getMessage());
            return [];
        }
    }
} 