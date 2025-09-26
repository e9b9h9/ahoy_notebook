<?php

namespace App\Tasks;

use Illuminate\Support\Facades\DB;

class FetchColumnsTask
{
    /**
     * Execute the task to fetch all columns for a specific table.
     *
     * @param string $tableName
     * @return array
     */
    public function execute(string $tableName): array
    {
        // Get columns for this table
        $columnsData = [];
        $columnsQuery = DB::select("SHOW COLUMNS FROM `{$tableName}`");
        
        foreach ($columnsQuery as $column) {
            $columnsData[] = [
                'name' => $column->Field,
                'type' => $column->Type,
            ];
        }
        
        return $columnsData;
    }
} 