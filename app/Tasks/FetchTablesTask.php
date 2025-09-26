<?php

namespace App\Tasks;

use Illuminate\Support\Facades\DB;

class FetchTablesTask
{
    /**
     * Execute the task to fetch all tables from the database.
     *
     * @param string $databaseName
     * @return array
     */
    public function execute(string $databaseName): array
    {
        // Get all tables from MySQL database
        $tablesQuery = DB::select('SHOW TABLES');
        $column = 'Tables_in_' . $databaseName;
        $tables = [];
        
        foreach ($tablesQuery as $table) {
            $tables[] = $table->$column;
        }
        
        return $tables;
    }
} 