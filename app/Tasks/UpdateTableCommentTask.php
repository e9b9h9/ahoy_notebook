<?php

namespace App\Tasks;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Task for updating table comments in the database
 */
class UpdateTableCommentTask
{
    /**
     * Execute the task to update a table's comment.
     *
     * @param string $tableName The name of the table to update
     * @param string|null $comment The comment to set on the table
     * @return bool True if the comment was updated successfully, false otherwise
     */
    public function execute(string $tableName, ?string $comment): bool
    {
        try {
            // Get the database driver
            $driver = DB::connection()->getDriverName();
            
            // Sanitize the comment - escape quotes
            $safeComment = $comment !== null ? str_replace("'", "''", $comment) : '';
            
            // Execute different statements based on database type
            switch ($driver) {
                case 'mysql':
                    DB::statement("ALTER TABLE `{$tableName}` COMMENT = '{$safeComment}'");
                    break;
                    
                case 'pgsql':
                    DB::statement("COMMENT ON TABLE {$tableName} IS '{$safeComment}'");
                    break;
                    
                default:
                    Log::warning("Table comments not supported for driver: {$driver}");
                    return false;
            }
            
            // Log the successful update
            Log::info("Updated comment for table {$tableName}");
            return true;
            
        } catch (\Exception $e) {
            // Log the error
            Log::error("Error updating comment for table {$tableName}: " . $e->getMessage());
            return false;
        }
    }
} 