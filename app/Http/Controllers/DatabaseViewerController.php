<?php

namespace App\Http\Controllers;

use App\Services\DatabaseSchemaService;
use App\Formatters\DBSchemaToVueFlowFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Log;

class DatabaseViewerController extends Controller
{
    /**
     * Fetches database schema information and returns it in Vue Flow compatible format.
     *
     * @param DatabaseSchemaService $schemaService
     * @param DBSchemaToVueFlowFormatter $formatter
     * @return JsonResponse
     */
    public function getSchemaData(DatabaseSchemaService $schemaService, DBSchemaToVueFlowFormatter $formatter): JsonResponse
    {
        try {
            // Log database driver
            $schemaService->validateDriver();
            
            // Get database name for logging
            $databaseName = $schemaService->getDatabaseName();
            Log::info("Connected to database: {$databaseName}");
            
            // Fetch schema data
            $tables = $schemaService->getTables();
            $tableData = [];
            
            // Process each table to get its columns and foreign keys
            foreach ($tables as $tableName) {
                $columns = $schemaService->getColumns($tableName);
                $foreignKeys = $schemaService->getForeignKeys($tableName);
                $comment = $schemaService->getTableComment($tableName);
                
                $tableData[] = [
                    'name' => $tableName,
                    'columns' => $columns,
                    'foreignKeys' => $foreignKeys,
                    'comment' => $comment
                ];
            }
            
            // Format data for Vue Flow
            $formattedData = $formatter->format($tableData);
            
            // Return the database schema
            return response()->json($formattedData);
            
        } catch (Exception $e) {
            // Log the error
            Log::error('Database error: ' . $e->getMessage());
            
            // Return error in the response
            return response()->json([
                'error' => 'Database error',
                'message' => 'Could not fetch schema information: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Updates the comment for a specified table.
     *
     * @param Request $request
     * @param DatabaseSchemaService $schemaService
     * @return JsonResponse
     */
    public function updateTableComment(Request $request, DatabaseSchemaService $schemaService): JsonResponse
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'table' => 'required|string',
                'comment' => 'nullable|string'
            ]);
            
            // Update the table comment using the service
            $success = $schemaService->updateTableComment(
                $validated['table'],
                $validated['comment']
            );
            
            if (!$success) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to update table comment'
                ], 500);
            }
            
            // Log the action
            Log::info("Updated comment for table {$validated['table']}", [
                'table' => $validated['table'],
                'comment' => $validated['comment']
            ]);
            
            // Fetch the updated comment to ensure consistency
            $updatedComment = $schemaService->getTableComment($validated['table']);
            
            // Return success response
            return response()->json([
                'status' => 'success',
                'message' => 'Table comment updated successfully',
                'data' => [
                    'table' => $validated['table'],
                    'comment' => $updatedComment
                ]
            ]);
            
        } catch (Exception $e) {
            // Log the error
            Log::error('Error updating table comment: ' . $e->getMessage());
            
            // Return error response
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update table comment: ' . $e->getMessage()
            ], 500);
        }
    }
}
