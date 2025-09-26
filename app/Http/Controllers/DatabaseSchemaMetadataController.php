<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DatabaseSchemaMetadataController extends Controller
{
    /**
     * Get the comment for a specific table.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTableComment(Request $request)
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'table' => 'required|string',
            ]);

            $tableName = $validated['table'];
            
            // Check if the table exists
            if (!Schema::hasTable($tableName)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Table '{$tableName}' does not exist"
                ], 404);
            }

            // Get the database driver
            $driver = DB::connection()->getDriverName();
            $databaseName = DB::connection()->getDatabaseName();
            
            // Only support MySQL
            if ($driver !== 'mysql') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Only MySQL is supported, current driver: {$driver}"
                ], 400);
            }
            
            // Get the table comment
            $result = DB::select("
                SELECT table_comment 
                FROM information_schema.tables 
                WHERE table_schema = ? AND table_name = ?
            ", [$databaseName, $tableName]);
            
            // Add debug logging for raw result
            Log::info("Table comment query for '{$tableName}'", [
                'result' => $result,
                'count' => count($result),
                'raw' => isset($result[0]) ? json_encode($result[0]) : 'No results'
            ]);
            
            $comment = $result[0]->table_comment ?? null;
            
            // Log the extracted comment
            Log::info("Comment for table '{$tableName}'", [
                'comment' => $comment,
                'type' => gettype($comment),
                'is_null' => $comment === null ? 'yes' : 'no',
                'is_empty' => $comment === '' ? 'yes' : 'no'
            ]);
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'table' => $tableName,
                    'comment' => $comment
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error fetching table comment: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch table comment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the comment for a specific table.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateTableComment(Request $request)
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'table' => 'required|string',
                'comment' => 'nullable|string'
            ]);
            
            $tableName = $validated['table'];
            $comment = $validated['comment'] ?? '';
            
            // Check if the table exists
            if (!Schema::hasTable($tableName)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Table '{$tableName}' does not exist"
                ], 404);
            }
            
            // Get the database driver
            $driver = DB::connection()->getDriverName();
            
            // Only support MySQL
            if ($driver !== 'mysql') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Only MySQL is supported, current driver: {$driver}"
                ], 400);
            }
            
            // Sanitize the comment to prevent SQL injection
            $safeComment = str_replace("'", "''", $comment);
            
            // Update the table comment
            DB::statement("ALTER TABLE `{$tableName}` COMMENT = '{$safeComment}'");
            
            // Log the action
            Log::info("Updated comment for table {$tableName}", [
                'table' => $tableName,
                'comment' => $comment
            ]);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Table comment updated successfully',
                'data' => [
                    'table' => $tableName,
                    'comment' => $comment
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error updating table comment: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update table comment: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get the comments for all columns in a specific table.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getColumnComments(Request $request)
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'table' => 'required|string',
            ]);

            $tableName = $validated['table'];
            
            // Check if the table exists
            if (!Schema::hasTable($tableName)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Table '{$tableName}' does not exist"
                ], 404);
            }

            // Get the database driver
            $driver = DB::connection()->getDriverName();
            $databaseName = DB::connection()->getDatabaseName();
            
            // Only support MySQL
            if ($driver !== 'mysql') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Only MySQL is supported, current driver: {$driver}"
                ], 400);
            }
            
            // Get column comments for the table - using lowercase column aliases
            $columns = DB::select("
                SELECT COLUMN_NAME as column_name, COLUMN_COMMENT as column_comment
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
            ", [$databaseName, $tableName]);
            
            // Format the response
            $columnComments = [];
            foreach ($columns as $column) {
                $columnComments[$column->column_name] = $column->column_comment;
            }
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'table' => $tableName,
                    'columnComments' => $columnComments
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error fetching column comments: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch column comments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the comment for a specific column in a table.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateColumnComment(Request $request)
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'table' => 'required|string',
                'column' => 'required|string',
                'comment' => 'nullable|string'
            ]);
            
            $tableName = $validated['table'];
            $columnName = $validated['column'];
            $comment = $validated['comment'] ?? '';
            
            // Check if the table exists
            if (!Schema::hasTable($tableName)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Table '{$tableName}' does not exist"
                ], 404);
            }
            
            // Check if the column exists in the table
            if (!Schema::hasColumn($tableName, $columnName)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Column '{$columnName}' does not exist in table '{$tableName}'"
                ], 404);
            }
            
            // Get the database driver
            $driver = DB::connection()->getDriverName();
            
            // Only support MySQL
            if ($driver !== 'mysql') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Only MySQL is supported, current driver: {$driver}"
                ], 400);
            }
            
            // Get the current column definition - using lowercase column aliases
            $columnInfo = DB::select("
                SELECT 
                    COLUMN_NAME as column_name,
                    COLUMN_TYPE as column_type,
                    IS_NULLABLE as is_nullable,
                    COLUMN_DEFAULT as column_default,
                    EXTRA as extra,
                    COLUMN_COMMENT as column_comment
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
            ", [DB::connection()->getDatabaseName(), $tableName, $columnName]);
            
            if (empty($columnInfo)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Column information could not be retrieved"
                ], 500);
            }
            
            $columnInfo = $columnInfo[0];
            
            // Sanitize the comment to prevent SQL injection
            $safeComment = str_replace("'", "''", $comment);
            
            // Build the ALTER TABLE statement
            $nullable = $columnInfo->is_nullable === 'YES' ? 'NULL' : 'NOT NULL';
            
            // Handle default value carefully
            $default = '';
            if ($columnInfo->column_default !== null) {
                if (is_numeric($columnInfo->column_default)) {
                    $default = "DEFAULT " . $columnInfo->column_default;
                } else {
                    $default = "DEFAULT '" . str_replace("'", "''", $columnInfo->column_default) . "'";
                }
            }
            
            $extra = $columnInfo->extra ? ' ' . strtoupper($columnInfo->extra) : '';
            
            // Execute the ALTER TABLE statement to update the column comment
            $sql = "ALTER TABLE `{$tableName}` MODIFY COLUMN `{$columnName}` {$columnInfo->column_type} {$nullable} {$default}{$extra} COMMENT '{$safeComment}'";

            Log::info("SQL to execute: {$sql}");
            
            DB::statement($sql);
            
            // Log the action
            Log::info("Updated comment for column {$columnName} in table {$tableName}", [
                'table' => $tableName,
                'column' => $columnName,
                'comment' => $comment
            ]);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Column comment updated successfully',
                'data' => [
                    'table' => $tableName,
                    'column' => $columnName,
                    'comment' => $comment
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error updating column comment: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update column comment: ' . $e->getMessage()
            ], 500);
        }
    }
}
