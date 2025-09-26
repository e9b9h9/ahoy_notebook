<?php

namespace App\Services;

use App\Tasks\FetchTablesTask;
use App\Tasks\FetchColumnsTask;
use App\Tasks\FetchForeignKeysTask;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseSchemaService
{
    /**
     * @var FetchTablesTask
     */
    protected $fetchTablesTask;
    
    /**
     * @var FetchColumnsTask
     */
    protected $fetchColumnsTask;
    
    /**
     * @var FetchForeignKeysTask
     */
    protected $fetchForeignKeysTask;
    
    /**
     * Create a new DatabaseSchemaService instance.
     *
     * @param FetchTablesTask $fetchTablesTask
     * @param FetchColumnsTask $fetchColumnsTask
     * @param FetchForeignKeysTask $fetchForeignKeysTask
     */
    public function __construct(
        FetchTablesTask $fetchTablesTask,
        FetchColumnsTask $fetchColumnsTask,
        FetchForeignKeysTask $fetchForeignKeysTask
    ) {
        $this->fetchTablesTask = $fetchTablesTask;
        $this->fetchColumnsTask = $fetchColumnsTask;
        $this->fetchForeignKeysTask = $fetchForeignKeysTask;
    }
    
    /**
     * Log the database driver being used.
     *
     * @return void
     */
    public function validateDriver(): void
    {
        $driver = DB::connection()->getDriverName();
        Log::info("Database driver: {$driver}");
    }
    
    /**
     * Get the current database name.
     *
     * @return string
     */
    public function getDatabaseName(): string
    {
        return DB::connection()->getDatabaseName();
    }
    
    /**
     * Get all tables from the database.
     *
     * @return array
     */
    public function getTables(): array
    {
        return $this->fetchTablesTask->execute($this->getDatabaseName());
    }
    
    /**
     * Get all columns for a specific table.
     *
     * @param string $tableName
     * @return array
     */
    public function getColumns(string $tableName): array
    {
        return $this->fetchColumnsTask->execute($tableName);
    }
    
    /**
     * Get all foreign keys for a specific table.
     *
     * @param string $tableName
     * @return array
     */
    public function getForeignKeys(string $tableName): array
    {
        return $this->fetchForeignKeysTask->execute($tableName, $this->getDatabaseName());
    }
    
    /**
     * Get the comment for a specific table.
     *
     * @param string $tableName
     * @return string|null
     */
    public function getTableComment(string $tableName): ?string
    {
        try {
            // Implementation depends on database driver
            $driver = DB::connection()->getDriverName();
            
            switch ($driver) {
                case 'mysql':
                    $result = DB::select("
                        SELECT table_comment 
                        FROM information_schema.tables 
                        WHERE table_schema = ? AND table_name = ?
                    ", [$this->getDatabaseName(), $tableName]);
                    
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
            Log::error("Error getting comment for table {$tableName}: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update the comment for a specific table.
     *
     * @param string $tableName
     * @param string|null $comment
     * @return bool
     */
    public function updateTableComment(string $tableName, ?string $comment): bool
    {
        try {
            // Implementation depends on database driver
            $driver = DB::connection()->getDriverName();
            
            // Sanitize the comment - escape quotes
            $safeComment = $comment !== null ? str_replace("'", "''", $comment) : '';
            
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
            
            return true;
        } catch (\Exception $e) {
            Log::error("Error updating comment for table {$tableName}: " . $e->getMessage());
            return false;
        }
    }
} 