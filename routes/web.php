<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ProgressLoggerController;
use Illuminate\Support\Facades\Artisan;
use App\Helpers\WorkingProjectCheckTableHelper;
use App\Http\Controllers\DatabaseViewerController;
use App\Http\Controllers\DatabaseSchemaMetadataController;
use App\Http\Controllers\DiagramLayoutController;
use App\Http\Controllers\FiletreeController;
use App\Http\Controllers\FileFolderReferenceController;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('database-viewer', function () {
    return Inertia::render('DatabaseViewer');
})->middleware(['auth', 'verified'])->name('database-viewer');

Route::get('codeline-editor', function () {
    return Inertia::render('CodelineEditor');
})->middleware(['auth', 'verified'])->name('codeline-editor');


Route::get('file-folder-settings', function () {
    return Inertia::render('FileFolderSettings');
})->middleware(['auth', 'verified'])->name('file-folder-settings');

// Route for Database Schema
Route::get('database-schema', function () {
    return Inertia::render('DatabaseSchema');
})->middleware(['auth', 'verified'])->name('database-schema');

// Progress Logger route
Route::get('progress-logger', [ProgressLoggerController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('progress-logger');

// Database schema data route - ensure it has leading slash for consistency
Route::get('/api/schema-data', [DatabaseViewerController::class, 'getSchemaData']);

// Table comment routes
Route::post('/api/update-table-comment', [DatabaseSchemaMetadataController::class, 'updateTableComment']);
Route::get('/api/get-table-comment', [DatabaseSchemaMetadataController::class, 'getTableComment']);

// Column comment routes
Route::get('/api/get-column-comments', [DatabaseSchemaMetadataController::class, 'getColumnComments']);
Route::post('/api/update-column-comment', [DatabaseSchemaMetadataController::class, 'updateColumnComment']);

// Diagram layout routes
Route::get('/api/get-diagram-layout', [DiagramLayoutController::class, 'getLayout']);
Route::get('/api/get-diagram-layouts', [DiagramLayoutController::class, 'getLayouts']);
Route::post('/api/save-diagram-layout', [DiagramLayoutController::class, 'saveLayout']);
Route::delete('/api/delete-diagram-layout', [DiagramLayoutController::class, 'deleteLayout']);

Route::get('/api/working-projects', function () {
    // Use the new helper to fetch project folders
    // This will run the command to sync folders and then get the results from the database
    $folders = \App\Helpers\ProjectFolderHelper::fetchProjectFolders(true, true);
    
    // Return as JSON
    return response()->json($folders);
});

// New route to set the working folder
Route::post('/api/set-working-folder', function (\Illuminate\Http\Request $request) {
    $folder = $request->input('folder');
    
    if (empty($folder)) {
        return response()->json(['success' => false, 'message' => 'Folder name is required'], 400);
    }
    
    $result = \App\Helpers\WorkingFolderHelper::setWorkingFolder($folder);
    
    return response()->json([
        'success' => $result, 
        'message' => $result ? 'Working folder updated successfully' : 'Failed to update working folder',
        'folder' => $folder
    ]);
});

// Route to get the current working folder
Route::get('/api/get-working-folder', function () {
    $folder = \App\Helpers\WorkingFolderHelper::getWorkingFolder();
    
    return response()->json([
        'success' => true,
        'folder' => $folder
    ]);
});


// Route for filetree explorer
Route::get('filetree-explorer', function () {
	return Inertia::render('FileTreeExplorer');
})->middleware(['auth', 'verified'])->name('filetree-explorer');

/* Route to check if a project has a tables table
Route::get('/api/check-project-table/{projectName}', function ($projectName) { 
	return WorkingProjectCheckTableHelper::getProjectTablesResponse($projectName);
});
*/

// Get project folder details
Route::get('/api/project-folder/{folderName}', function ($folderName) {
    $folder = \App\Helpers\ProjectFolderHelper::getProjectFolderDetails($folderName);
    
    if (!$folder) {
        return response()->json([
            'success' => false,
            'message' => 'Folder not found'
        ], 404);
    }
    
    return response()->json([
        'success' => true,
        'folder' => $folder
    ]);
});

// Update project folder description
Route::post('/api/update-project-folder', function (\Illuminate\Http\Request $request) {
    $folderName = $request->input('name');
    $description = $request->input('description');
    
    if (empty($folderName)) {
        return response()->json([
            'success' => false,
            'message' => 'Folder name is required'
        ], 400);
    }
    
    $success = \App\Helpers\ProjectFolderHelper::updateFolderDescription($folderName, $description);
    
    if (!$success) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to update folder description'
        ], 404);
    }
    
    return response()->json([
        'success' => true,
        'message' => 'Project folder updated successfully'
    ]);
});

// Add these file tree related routes

// File Folder References routes
Route::prefix('api/file-references')->group(function () {
    Route::get('/', [FileFolderReferenceController::class, 'index']);
    Route::post('/', [FileFolderReferenceController::class, 'store']);
    Route::get('/by-path', [FileFolderReferenceController::class, 'getByPath']);
    Route::get('/{id}', [FileFolderReferenceController::class, 'show']);
    Route::put('/{id}', [FileFolderReferenceController::class, 'update']);
    Route::delete('/{id}', [FileFolderReferenceController::class, 'destroy']);
    Route::post('/{id}/toggle-editing', [FileFolderReferenceController::class, 'toggleEditing']);
    Route::post('/update-folder-editing-recursively', [FileFolderReferenceController::class, 'updateFolderEditingRecursively']);
    Route::get('/debug/path-formats', [FileFolderReferenceController::class, 'debugPathFormats']);
});

// Generate and get a file tree for a project folder
Route::post('/api/filetree/generate', [FiletreeController::class, 'generate']);
Route::post('/api/filetree/generate-selective', [FiletreeController::class, 'generateSelective']);
Route::post('/api/filetree/check-changes', [FiletreeController::class, 'checkChanges']);
Route::get('/api/filetree/get', [FiletreeController::class, 'get']);
Route::delete('/api/filetree/delete', [FiletreeController::class, 'delete']);
Route::post('/api/filetree/delete-multiple', [FiletreeController::class, 'deleteMultiple']);
Route::get('/api/filetree/project/all', [FiletreeController::class, 'getAllForProject']);
Route::get('/api/filetree/id/{id}', [FiletreeController::class, 'getById']);

// Get count of entries in editing_filetrees_temp table for a project
Route::get('/api/editing-filetree-temp/count/{projectFolderId}', function ($projectFolderId) {
    try {
        // Validate project folder ID
        if (!is_numeric($projectFolderId)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid project folder ID'
            ], 400);
        }
        
        // Get count of entries in editing_filetrees_temp for this project
        $count = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolderId)->count();
        
        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error getting editing filetree temp count: {$e->getMessage()}");
        return response()->json([
            'success' => false,
            'message' => 'Error getting count: ' . $e->getMessage()
        ], 500);
    }
});

// Clear all entries from editing_filetrees_temp for a specific project
Route::post('/api/editing-filetree-temp/clear', function (\Illuminate\Http\Request $request) {
    try {
        $request->validate([
            'project_folder_id' => 'required|integer|exists:project_folders,id',
        ]);
        
        $projectFolderId = $request->input('project_folder_id');
        
        // Get the project folder for logging
        $projectFolder = \App\Models\ProjectFolder::find($projectFolderId);
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        \Illuminate\Support\Facades\Log::info("Clearing editing filetree temp entries for project: {$projectFolder->name}");
        
        // Use a more aggressive approach to clear the temporary entries
        // First try the simplest approach - disable foreign keys and delete
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Try three different approaches to ensure deletion succeeds
        // Approach 1: Direct delete
        $deletedCount = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolderId)->delete();
        
        // Approach 2: If that didn't work, try updating parent_id to null first
        if ($deletedCount == 0) {
            \Illuminate\Support\Facades\Log::info("Direct delete failed, trying to update parent_id to null first");
            
            // Set all parent_id references to null first
            \DB::table('editing_filetrees_temp')
                ->where('project_folder_id', $projectFolderId)
                ->update(['parent_id' => null]);
                
            // Then delete again
            $deletedCount = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolderId)->delete();
        }
        
        // Approach 3: If all else fails, truncate the entire table (use with caution!)
        if ($deletedCount == 0) {
            \Illuminate\Support\Facades\Log::warning("All delete approaches failed, truncating the entire temp table");
            \DB::statement('TRUNCATE TABLE editing_filetrees_temp');
            $deletedCount = -1; // Indicate truncation rather than counting
        }
        
        // Re-enable foreign key constraints
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        if ($deletedCount == -1) {
            \Illuminate\Support\Facades\Log::info("Truncated the entire editing_filetrees_temp table");
        } else {
            \Illuminate\Support\Facades\Log::info("Deleted {$deletedCount} entries from editing_filetrees_temp for project: {$projectFolder->name}");
        }
        
        return response()->json([
            'success' => true,
            'message' => $deletedCount == -1 ? 'Temporary filetree truncated' : 'Temporary filetree cleared successfully',
            'deleted_count' => $deletedCount == -1 ? 0 : $deletedCount,
            'truncated' => $deletedCount == -1
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error clearing editing filetree temp: {$e->getMessage()}");
        \Illuminate\Support\Facades\Log::error("Stack trace: {$e->getTraceAsString()}");
        
        return response()->json([
            'success' => false,
            'message' => 'Error clearing temp filetree: ' . $e->getMessage()
        ], 500);
    }
});

// Copy entries from editing_filetrees_temp to editing_filetrees
Route::post('/api/editing-filetree/copy-from-temp', function (\Illuminate\Http\Request $request) {
    try {
        $request->validate([
            'project_folder_id' => 'required|integer|exists:project_folders,id',
        ]);
        
        $projectFolderId = $request->input('project_folder_id');
        
        // Begin transaction to ensure all operations succeed or fail together
        \DB::beginTransaction();
        
        // Get the project folder for logging
        $projectFolder = \App\Models\ProjectFolder::find($projectFolderId);
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        \Illuminate\Support\Facades\Log::info("Copying editing filetree temp entries to permanent table for project: {$projectFolder->name}");
        
        // First, clear existing entries in the permanent table for this project
        // Do this with foreign key checks disabled to avoid issues
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $deletedCount = \App\Models\EditingFiletree::where('project_folder_id', $projectFolderId)->delete();
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        \Illuminate\Support\Facades\Log::info("Deleted {$deletedCount} existing entries from editing_filetrees");
        
        // Get all temp entries for this project
        $tempEntries = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolderId)->get();
        $copiedCount = 0;
        
        // Create a mapping of temp IDs to new permanent IDs for parent references
        $idMapping = [];
        
        // First pass: create all entries as independent copies (no relationships yet)
        foreach ($tempEntries as $tempEntry) {
            // Insert directly using query builder to bypass Eloquent relationships
            $newEntryId = \DB::table('editing_filetrees')->insertGetId([
                'file_name' => $tempEntry->file_name,
                'file_path' => $tempEntry->file_path,
                'project_folder_id' => $tempEntry->project_folder_id,
                'file_id' => $tempEntry->file_id,
                'is_file' => $tempEntry->is_file,
                'parent_id' => null, // Set to null initially
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // Store mapping from temp ID to new permanent ID
            $idMapping[$tempEntry->id] = $newEntryId;
            $copiedCount++;
        }
        
        // Second pass: update parent_id relationships using our mapping
        foreach ($tempEntries as $tempEntry) {
            if ($tempEntry->parent_id !== null && isset($idMapping[$tempEntry->parent_id])) {
                // Update using query builder to bypass Eloquent relationships
                \DB::table('editing_filetrees')
                    ->where('id', $idMapping[$tempEntry->id])
                    ->update([
                        'parent_id' => $idMapping[$tempEntry->parent_id],
                        'updated_at' => now()
                    ]);
            }
        }
        
        // Delete all entries from the temp table for this project
        // Disable foreign key constraints temporarily to avoid issues with parent_id references
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $deletedTempCount = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolderId)->delete();
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        \Illuminate\Support\Facades\Log::info("Deleted {$deletedTempCount} entries from temporary table after successful copy");
        
        \DB::commit();
        
        \Illuminate\Support\Facades\Log::info("Successfully copied {$copiedCount} entries to editing_filetrees for project: {$projectFolder->name}");
        
        return response()->json([
            'success' => true,
            'message' => 'Entries copied successfully',
            'copied_count' => $copiedCount,
            'deleted_temp_count' => $deletedTempCount
        ]);
    } catch (\Exception $e) {
        \DB::rollBack();
        \Illuminate\Support\Facades\Log::error("Error copying editing filetree temp entries: {$e->getMessage()}");
        \Illuminate\Support\Facades\Log::error("Stack trace: {$e->getTraceAsString()}");
        
        return response()->json([
            'success' => false,
            'message' => 'Error copying entries: ' . $e->getMessage()
        ], 500);
    }
});

// Refresh (force regenerate) a file tree for a project folder
Route::post('/api/filetree/refresh/{projectFolderName}', function ($projectFolderName) {
    // Generate a new file tree
    $fileTree = \App\Helpers\FiletreeHelper::generateFileTree($projectFolderName);
    
    if (!$fileTree) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to refresh file tree'
        ], 500);
    }
    
    return response()->json([
        'success' => true,
        'message' => 'File tree refreshed successfully',
        'filetree' => $fileTree
    ]);
});

// This catch-all route should come AFTER all the specific routes
Route::get('/api/filetree/{projectFolderName}', function ($projectFolderName) {
    // Get the file tree, generating it if it doesn't exist
    $fileTree = \App\Helpers\FiletreeHelper::getFileTree($projectFolderName, true);
    
    if (!$fileTree) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to generate file tree'
        ], 500);
    }
    
    return response()->json([
        'success' => true,
        'filetree' => $fileTree
    ]);
});

// API route to fetch files for a project
Route::get('/api/files', function (\Illuminate\Http\Request $request) {
    try {
        $projectFolderName = $request->query('project_folder');
        $paths = $request->query('paths', '');
        
        if (empty($projectFolderName)) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder name is required'
            ], 400);
        }
        
        // Get the project folder from the database
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        $query = \DB::table('files')
            ->where('project_folder_id', $projectFolder->id)
            ->where('deleted', false);
        
        // If paths is provided, split by comma and filter by those paths
        if (!empty($paths)) {
            $pathsArray = explode(',', $paths);
            $query->whereIn('path', $pathsArray);
        }
        
        $files = $query->get();
        
        return response()->json([
            'success' => true,
            'files' => $files
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error fetching files: {$e->getMessage()}");
        return response()->json([
            'success' => false,
            'message' => 'Error fetching files: ' . $e->getMessage()
        ], 500);
    }
});

// API route to create an action
Route::post('/api/actions', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'description' => 'required|string',
        'project_folder' => 'required|string'
    ]);
    
    $description = $request->input('description');
    $projectFolderName = $request->input('project_folder');
    
    try {
        // Get the project folder
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        // Begin a transaction to ensure all database operations succeed or fail as a unit
        \DB::beginTransaction();
        
        // Create the action - use name column for the description text
        $actionId = \DB::table('actions')->insertGetId([
            'name' => $description, // Store description in the name column
            'is_example' => false,  // Set is_example to false
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Create entry in project_action table to link action to project
        $projectActionId = \DB::table('project_action')->insertGetId([
            'project_folder_id' => $projectFolder->id,
            'action_id' => $actionId,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Create entry in progress_logs_ref table
        $progressLogRefId = \DB::table('progress_logs_ref')->insertGetId([
            'error_id' => null,              // Set to null as specified
            'project_action_id' => $projectActionId, // Link to the project_action we just created
            'note_id' => null,               // Set to null as specified
            'progress_log' => 'started action: ' . $description, // Add description to progress log
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Commit the transaction since all operations succeeded
        \DB::commit();
        
        return response()->json([
            'success' => true,
            'message' => 'Action created and progress tracking initiated',
            'action_id' => $actionId,
            'project_action_id' => $projectActionId,
            'progress_log_ref_id' => $progressLogRefId
        ]);
    } catch (\Exception $e) {
        // Rollback the transaction if any operation fails
        \DB::rollBack();
        
        \Illuminate\Support\Facades\Log::error("Error creating action: {$e->getMessage()}");
        \Illuminate\Support\Facades\Log::error("Stack trace: {$e->getTraceAsString()}");
        
        return response()->json([
            'success' => false,
            'message' => 'Error creating action: ' . $e->getMessage()
        ], 500);
    }
});

Route::delete('/api/filetree/{projectFolderName}', function ($projectFolderName) {
    $success = \App\Helpers\FiletreeHelper::deleteFileTree($projectFolderName);
    
    return response()->json([
        'success' => $success,
        'message' => $success ? 'File tree deleted successfully' : 'Failed to delete file tree'
    ]);
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

// Add this at the bottom of the web.php file
Route::post('/api/codeline-upload', [App\Http\Controllers\CodelineUploadController::class, 'upload'])->name('test.codeline.upload');


// Project folder routes
Route::get('/api/projects', [ProjectFolderController::class, 'index']);
Route::post('/api/projects', [ProjectFolderController::class, 'store']);
Route::get('/api/projects/{name}', [ProjectFolderController::class, 'show']);
Route::put('/api/projects/{name}', [ProjectFolderController::class, 'update']);

// API route to retrieve actions for a project
Route::get('/api/projects/{projectName}/actions', function ($projectName) {
    try {
        // Get the project folder
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        // Get project actions with their related data
        $actions = \DB::table('project_action')
            ->where('project_action.project_folder_id', $projectFolder->id)
            ->join('actions', 'project_action.action_id', '=', 'actions.id')
            ->leftJoin('progress_logs_ref', 'project_action.id', '=', 'progress_logs_ref.project_action_id')
            ->select(
                'project_action.id',
                'actions.name',
                'progress_logs_ref.progress_log',
                'progress_logs_ref.created_at'
            )
            ->orderBy('progress_logs_ref.created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'actions' => $actions
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error fetching project actions: {$e->getMessage()}");
        return response()->json([
            'success' => false,
            'message' => 'Error fetching project actions: ' . $e->getMessage()
        ], 500);
    }
});

// API route to process files and add their contents to the codelines table
Route::post('/api/codelines/process-files', function (\Illuminate\Http\Request $request) {
    $projectFolderName = $request->input('project_folder');
    $ruleIds = $request->input('rule_ids', []);
    $options = $request->input('options', []);
    
    // Default options
    $skipBinaryFiles = $options['skipBinaryFiles'] ?? true;
    $skipLargeFiles = $options['skipLargeFiles'] ?? true;
    $maxFileSize = $options['maxFileSize'] ?? 5000000; // 5MB default
    $applyRules = $options['applyRules'] ?? !empty($ruleIds);
    $detectLanguage = $options['detectLanguage'] ?? true;
    $enableLanguageDetectionByTags = $options['enableLanguageDetectionByTags'] ?? true;
    
    if (empty($projectFolderName)) {
        return response()->json([
            'success' => false,
            'message' => 'Project folder name is required'
        ], 400);
    }
    
    try {
        // Get the project folder
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        // Set high memory and execution time limits for processing many files
        ini_set('memory_limit', '1G');
        ini_set('max_execution_time', 300); // 5 minutes
        
        // Get the files for this project from the database
        $files = \DB::table('files')
            ->where('project_folder_id', $projectFolder->id)
            ->get();
            
        if ($files->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No files found for this project'
            ], 404);
        }
        
        // Get applicable rules if we're using them
        $rules = [];
        if ($applyRules && !empty($ruleIds)) {
            $rules = \DB::table('codeline_rules')
                ->whereIn('id', $ruleIds)
                ->where('is_active', true)
                ->get();
                
            \Illuminate\Support\Facades\Log::info("Using " . count($rules) . " rules for file processing");
        }
        
        // Get language rules for language detection
        $languageRules = [];
        if ($detectLanguage) {
            $languageRules = \DB::table('language_rules')
                ->join('languages', 'language_rules.language_id', '=', 'languages.id')
                ->select(
                    'language_rules.id',
                    'language_rules.language_id',
                    'language_rules.extension',
                    'language_rules.opening_tag',
                    'language_rules.closing_tag',
                    'languages.name as language_name'
                )
                ->get();
                
            \Illuminate\Support\Facades\Log::info("Loaded " . count($languageRules) . " language rules for detection");
        }
        
        // Base path for the project
        $basePath = 'C:\\Users\\emmah\\Herd\\' . $projectFolderName . '\\';
        $linesAdded = 0;
        $filesProcessed = 0;
        $rulesApplied = 0;
        $errors = [];
        
        // Binary file extensions to skip
        $binaryExtensions = ['exe', 'dll', 'bin', 'jpg', 'jpeg', 'png', 'gif', 'zip', 'pdf'];
        
        // Default unknown language ID
        $unknownLanguageId = 1;
        
        // Process each file
        foreach ($files as $file) {
            try {
                $filePath = $basePath . $file->path;
                $extension = pathinfo($filePath, PATHINFO_EXTENSION);
                
                // Skip binary files if option is enabled
                if ($skipBinaryFiles && in_array(strtolower($extension), $binaryExtensions)) {
                    continue;
                }
                
                // Skip if file doesn't exist or if it's too large
                if (!file_exists($filePath) || ($skipLargeFiles && filesize($filePath) > $maxFileSize)) {
                    continue;
                }
                
                // Read file contents
                $content = file_get_contents($filePath);
                
                if ($content === false) {
                    $errors[] = "Could not read file: {$file->path}";
                    continue;
                }
                
                // Detect language based on file extension
                $languageId = $unknownLanguageId; // Default to unknown
                
                if ($detectLanguage) {
                    // First try to match by file extension
                    foreach ($languageRules as $rule) {
                        if ($rule->extension && strtolower('.' . $extension) === strtolower($rule->extension)) {
                            $languageId = $rule->language_id;
                            \Illuminate\Support\Facades\Log::info("Detected language by extension: {$rule->language_name} for file {$file->path}");
                            break;
                        }
                    }
                    
                    // If we still have unknown language and tag detection is enabled, try to detect by tags
                    if ($languageId === $unknownLanguageId && $enableLanguageDetectionByTags) {
                        // Check for tag-based language detection
                        foreach ($languageRules as $rule) {
                            if ($rule->opening_tag && $rule->closing_tag && 
                                !empty($rule->opening_tag) && !empty($rule->closing_tag) &&
                                strpos($content, $rule->opening_tag) !== false && 
                                strpos($content, $rule->closing_tag) !== false) {
                                
                                $languageId = $rule->language_id;
                                \Illuminate\Support\Facades\Log::info("Detected language by tags: {$rule->language_name} for file {$file->path}");
                                break;
                            }
                        }
                        
                        // If still no match, check for rules with only opening tags
                        if ($languageId === $unknownLanguageId) {
                            foreach ($languageRules as $rule) {
                                if ($rule->opening_tag && !empty($rule->opening_tag) && 
                                    (empty($rule->closing_tag) || $rule->closing_tag === null) &&
                                    strpos($content, $rule->opening_tag) !== false) {
                                    
                                    $languageId = $rule->language_id;
                                    \Illuminate\Support\Facades\Log::info("Detected language by opening tag: {$rule->language_name} for file {$file->path}");
                                    break;
                                }
                            }
                        }
                    }
                }
                
                // Split into lines
                $lines = explode("\n", $content);
                
                // Add each line to the codelines table
                foreach ($lines as $lineNumber => $lineContent) {
                    // Apply rules if enabled
                    $comment = '';
                    
                    if ($applyRules && !empty($rules)) {
                        foreach ($rules as $rule) {
                            // Skip rules for other languages if we have a language-specific rule
                            if ($rule->language_id != null && $rule->language_id != $languageId) {
                                continue;
                            }
                            
                            // Apply rule pattern matching
                            if (preg_match('/' . $rule->pattern . '/i', $lineContent)) {
                                $comment .= ($comment ? ' | ' : '') . $rule->name;
                                $rulesApplied++;
                            }
                        }
                    }
                    
                    \DB::table('codelines')->insert([
                        'line_of_code' => $lineContent,
                        'comment' => $comment,
                        'language_id' => $languageId,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    
                    $linesAdded++;
                }
                
                $filesProcessed++;
                
                // Log progress for every 10 files
                if ($filesProcessed % 10 === 0) {
                    \Illuminate\Support\Facades\Log::info("Processed {$filesProcessed} files, {$linesAdded} lines added");
                }
            } catch (\Exception $e) {
                $errors[] = "Error processing file {$file->path}: {$e->getMessage()}";
                \Illuminate\Support\Facades\Log::error("Error processing file {$file->path}: {$e->getMessage()}");
            }
        }
        
        \Illuminate\Support\Facades\Log::info("Completed processing {$filesProcessed} files, added {$linesAdded} lines to codelines table");
        
        return response()->json([
            'success' => true,
            'filesProcessed' => $filesProcessed,
            'linesAdded' => $linesAdded,
            'rulesApplied' => $rulesApplied,
            'errors' => $errors
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error processing files: {$e->getMessage()}");
        
        return response()->json([
            'success' => false,
            'message' => 'Error processing files: ' . $e->getMessage()
        ], 500);
    }
});

// API routes for codeline rules
Route::prefix('api/codelines/rules')->group(function () {
    // Get all rules
    Route::get('/', function () {
        try {
            $rules = \DB::table('codeline_rules')
                ->select('id', 'name', 'description', 'pattern', 'language_id', 'is_active')
                ->orderBy('name')
                ->get();
                
            return response()->json([
                'success' => true,
                'rules' => $rules
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error fetching codeline rules: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error fetching rules: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Create a new rule
    Route::post('/', function (\Illuminate\Http\Request $request) {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'required|string',
                'pattern' => 'required|string',
                'language_id' => 'required|integer|exists:languages,id',
            ]);
            
            $ruleId = \DB::table('codeline_rules')->insertGetId([
                'name' => $request->name,
                'description' => $request->description,
                'pattern' => $request->pattern,
                'language_id' => $request->language_id,
                'is_active' => $request->input('is_active', true),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Rule created successfully',
                'rule_id' => $ruleId
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error creating codeline rule: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error creating rule: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Update a rule
    Route::put('/{id}', function (\Illuminate\Http\Request $request, $id) {
        try {
            $request->validate([
                'name' => 'sometimes|string|max:255',
                'description' => 'sometimes|string',
                'pattern' => 'sometimes|string',
                'language_id' => 'sometimes|integer|exists:languages,id',
                'is_active' => 'sometimes|boolean'
            ]);
            
            $data = $request->only(['name', 'description', 'pattern', 'language_id', 'is_active']);
            $data['updated_at'] = now();
            
            $updated = \DB::table('codeline_rules')
                ->where('id', $id)
                ->update($data);
                
            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Rule not found or no changes made'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Rule updated successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error updating codeline rule: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error updating rule: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Delete a rule
    Route::delete('/{id}', function ($id) {
        try {
            $deleted = \DB::table('codeline_rules')
                ->where('id', $id)
                ->delete();
                
            if (!$deleted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Rule not found'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Rule deleted successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error deleting codeline rule: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error deleting rule: ' . $e->getMessage()
            ], 500);
        }
    });
});

// API routes for languages
Route::prefix('api/languages')->group(function () {
    // Get all languages
    Route::get('/', function () {
        try {
            $languages = \DB::table('languages')
                ->select('id', 'name', 'created_at', 'updated_at')
                ->orderBy('name')
                ->get();
                
            return response()->json([
                'success' => true,
                'languages' => $languages
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error fetching languages: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error fetching languages: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Create a new language
    Route::post('/', function (\Illuminate\Http\Request $request) {
        try {
            $request->validate([
                'name' => 'required|string|max:255|unique:languages,name',
            ]);
            
            $languageId = \DB::table('languages')->insertGetId([
                'name' => $request->name,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Language created successfully',
                'language_id' => $languageId
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error creating language: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error creating language: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Update a language
    Route::put('/{id}', function (\Illuminate\Http\Request $request, $id) {
        try {
            $request->validate([
                'name' => 'required|string|max:255|unique:languages,name,' . $id,
            ]);
            
            $updated = \DB::table('languages')
                ->where('id', $id)
                ->update([
                    'name' => $request->name,
                    'updated_at' => now()
                ]);
                
            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Language not found'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Language updated successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error updating language: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error updating language: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Delete a language
    Route::delete('/{id}', function ($id) {
        try {
            // Check if language is used in language_rules
            $usedInRules = \DB::table('language_rules')
                ->where('language_id', $id)
                ->exists();
                
            if ($usedInRules) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete language that is used in language rules'
                ], 400);
            }
            
            // Check if language is used in codelines
            $usedInCodelines = \DB::table('codelines')
                ->where('language_id', $id)
                ->exists();
                
            if ($usedInCodelines) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete language that is used in codelines'
                ], 400);
            }
            
            $deleted = \DB::table('languages')
                ->where('id', $id)
                ->delete();
                
            if (!$deleted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Language not found'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Language deleted successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error deleting language: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error deleting language: ' . $e->getMessage()
            ], 500);
        }
    });
});

// API routes for language rules
Route::prefix('api/language-rules')->group(function () {
    // Get all language rules with language names
    Route::get('/', function () {
        try {
            $rules = \DB::table('language_rules')
                ->join('languages', 'language_rules.language_id', '=', 'languages.id')
                ->select(
                    'language_rules.id', 
                    'language_rules.language_id', 
                    'language_rules.extension', 
                    'language_rules.opening_tag', 
                    'language_rules.closing_tag', 
                    'language_rules.created_at', 
                    'language_rules.updated_at',
                    'languages.name as language_name'
                )
                ->orderBy('languages.name')
                ->orderBy('language_rules.extension')
                ->get();
                
            return response()->json([
                'success' => true,
                'rules' => $rules
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error fetching language rules: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error fetching language rules: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Create a new language rule
    Route::post('/', function (\Illuminate\Http\Request $request) {
        try {
            $request->validate([
                'language_id' => 'required|integer|exists:languages,id',
                'extension' => 'nullable|string|max:255',
                'opening_tag' => 'nullable|string|max:255',
                'closing_tag' => 'nullable|string|max:255',
            ]);
            
            // Check for duplicate extension for this language if provided
            if ($request->extension && $request->extension !== '') {
                $duplicate = \DB::table('language_rules')
                    ->where('language_id', $request->language_id)
                    ->where('extension', $request->extension)
                    ->exists();
                    
                if ($duplicate) {
                    return response()->json([
                        'success' => false,
                        'message' => 'A rule with this extension already exists for the selected language'
                    ], 400);
                }
            }
            
            // Convert empty string to null for extension
            $extension = ($request->extension === '' || $request->extension === null) ? null : $request->extension;
            
            $ruleId = \DB::table('language_rules')->insertGetId([
                'language_id' => $request->language_id,
                'extension' => $extension,
                'opening_tag' => $request->opening_tag ?? '',
                'closing_tag' => $request->closing_tag ?? '',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Language rule created successfully',
                'rule_id' => $ruleId
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error creating language rule: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error creating language rule: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Update a language rule
    Route::put('/{id}', function (\Illuminate\Http\Request $request, $id) {
        try {
            $request->validate([
                'language_id' => 'sometimes|integer|exists:languages,id',
                'extension' => 'nullable|string|max:255',
                'opening_tag' => 'nullable|string|max:255',
                'closing_tag' => 'nullable|string|max:255',
            ]);
            
            // If updating extension, check for duplicates
            if ($request->has('extension') && $request->extension && $request->has('language_id')) {
                $duplicate = \DB::table('language_rules')
                    ->where('id', '!=', $id)
                    ->where('language_id', $request->language_id)
                    ->where('extension', $request->extension)
                    ->exists();
                    
                if ($duplicate) {
                    return response()->json([
                        'success' => false,
                        'message' => 'A rule with this extension already exists for the selected language'
                    ], 400);
                }
            } else if ($request->has('extension') && $request->extension) {
                // Get current language_id
                $rule = \DB::table('language_rules')
                    ->where('id', $id)
                    ->first();
                    
                if ($rule) {
                    $duplicate = \DB::table('language_rules')
                        ->where('id', '!=', $id)
                        ->where('language_id', $rule->language_id)
                        ->where('extension', $request->extension)
                        ->exists();
                        
                    if ($duplicate) {
                        return response()->json([
                            'success' => false,
                            'message' => 'A rule with this extension already exists for the selected language'
                        ], 400);
                    }
                }
            }
            
            $data = $request->only(['language_id', 'extension', 'opening_tag', 'closing_tag']);
            
            // Explicitly set extension to null if it's empty
            if (isset($data['extension']) && $data['extension'] === '') {
                $data['extension'] = null;
            }
            
            $data['updated_at'] = now();
            
            $updated = \DB::table('language_rules')
                ->where('id', $id)
                ->update($data);
                
            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Language rule not found'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Language rule updated successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error updating language rule: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error updating language rule: ' . $e->getMessage()
            ], 500);
        }
    });
    
    // Delete a language rule
    Route::delete('/{id}', function ($id) {
        try {
            $deleted = \DB::table('language_rules')
                ->where('id', $id)
                ->delete();
                
            if (!$deleted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Language rule not found'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Language rule deleted successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error deleting language rule: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error deleting language rule: ' . $e->getMessage()
            ], 500);
        }
    });
});

// Check for changes in the project folder
Route::post('/api/filetree/check-changes', function (\Illuminate\Http\Request $request) {
    try {
        $projectFolderName = $request->input('project_folder');
        
        if (empty($projectFolderName)) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder name is required'
            ], 400);
        }
        
        \Illuminate\Support\Facades\Log::info("Checking for changes in project folder: {$projectFolderName}");
        
        // Get the project folder from the database
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        // Get the latest file tree from the database
        $fileTree = \App\Models\FullFiletree::where('project_folder_id', $projectFolder->id)
            ->orderBy('created_at', 'desc')
            ->first();
            
        if (!$fileTree) {
            return response()->json([
                'success' => false,
                'message' => 'No file tree found for this project. Generate a file tree first.'
            ], 404);
        }
        
        \Illuminate\Support\Facades\Log::info("Retrieved latest file tree for project: {$projectFolderName}");
        
        // Scan the project folder
        $basePath = 'C:\\Users\\emmah\\Herd\\' . $projectFolderName;
        
        if (!file_exists($basePath)) {
            \Illuminate\Support\Facades\Log::error("Project folder does not exist on disk: {$basePath}");
            return response()->json([
                'success' => false,
                'message' => 'Project folder does not exist on disk: ' . $basePath
            ], 404);
        }
        
        \Illuminate\Support\Facades\Log::info("Project folder exists at: {$basePath}");
        
        try {
            // Get current files from the database
            $dbFiles = \DB::table('files')
                ->where('project_folder_id', $projectFolder->id)
                ->where('deleted', false)
                ->pluck('path')
                ->toArray();
                
            \Illuminate\Support\Facades\Log::info("Retrieved " . count($dbFiles) . " files from database");
            
            // Get files from the disk - simplify this process to avoid potential errors
            $diskFiles = [];
            
            try {
                // Generate a temporary file tree but with more error handling
                \Illuminate\Support\Facades\Log::info("Generating temporary file tree for {$projectFolderName}");
                $tempTree = \App\Helpers\FiletreeHelper::generateFileTree($projectFolderName, false);
                
                if (!$tempTree) {
                    \Illuminate\Support\Facades\Log::error("Failed to generate temporary file tree");
                    throw new \Exception("Failed to generate temporary file tree");
                }
                
                \Illuminate\Support\Facades\Log::info("Temporary file tree generated successfully");
                
                // Extract paths with more logging
                \Illuminate\Support\Facades\Log::info("Extracting file paths from temporary tree");
                $controller = new \App\Http\Controllers\FiletreeController();
                $controller->extractNodePathsArray($tempTree, '', $diskFilePaths);
                
                \Illuminate\Support\Facades\Log::info("Extracted " . count($diskFilePaths) . " paths from tree");
                
                // Filter to just files, not directories (simplified version with more logging)
                $diskFiles = [];
                foreach ($diskFilePaths as $path) {
                    try {
                        $fullPath = $basePath . '\\' . $path;
                        $fullPath = str_replace('/', '\\', $fullPath); // Normalize path separators
                        
                        if (file_exists($fullPath) && is_file($fullPath)) {
                            $diskFiles[] = $path;
                        }
                    } catch (\Exception $pathEx) {
                        \Illuminate\Support\Facades\Log::warning("Error checking path {$path}: {$pathEx->getMessage()}");
                        // Continue to next path
                    }
                }
                
                \Illuminate\Support\Facades\Log::info("Filtered to " . count($diskFiles) . " actual files");
            } catch (\Exception $extractEx) {
                \Illuminate\Support\Facades\Log::error("Error extracting paths: {$extractEx->getMessage()}");
                \Illuminate\Support\Facades\Log::error("Stack trace: {$extractEx->getTraceAsString()}");
                throw new \Exception("Error extracting paths: {$extractEx->getMessage()}");
            }
            
            // Find new files (in disk but not in db)
            $newFiles = array_values(array_diff($diskFiles, $dbFiles));
            
            // Find deleted files (in db but not on disk)
            $deletedFiles = array_values(array_diff($dbFiles, $diskFiles));
            
            \Illuminate\Support\Facades\Log::info("Found " . count($newFiles) . " new files and " . count($deletedFiles) . " deleted files");
            
            return response()->json([
                'success' => true,
                'hasChanges' => !empty($newFiles) || !empty($deletedFiles),	
                'new_files' => $newFiles,
                'deleted_files' => $deletedFiles,
                'message' => (!empty($newFiles) || !empty($deletedFiles)) 
                    ? 'Changes detected in filesystem' 
                    : 'No changes detected'
            ]);
                
        } catch (\Exception $innerEx) {
            \Illuminate\Support\Facades\Log::error("Inner exception: {$innerEx->getMessage()}");
            \Illuminate\Support\Facades\Log::error("Inner stack trace: {$innerEx->getTraceAsString()}");
            throw $innerEx; // Rethrow to outer catch
        }
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error checking file changes: {$e->getMessage()}");
        \Illuminate\Support\Facades\Log::error("Stack trace: {$e->getTraceAsString()}");
        return response()->json([
            'success' => false,
            'message' => 'Error checking for changes: ' . $e->getMessage(),
            'stack_trace' => $e->getTraceAsString() // Include stack trace in development
        ], 500);
    }
});

// Get deleted files for a project
Route::get('/api/files/deleted', function (\Illuminate\Http\Request $request) {
    try {
        $projectFolderName = $request->query('project_folder');
        
        if (empty($projectFolderName)) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder name is required'
            ], 400);
        }
        
        // Get the project folder
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        // Get deleted files
        $deletedFiles = \DB::table('files')
            ->where('project_folder_id', $projectFolder->id)
            ->where('deleted', true)
            ->select('id', 'name', 'path', 'refactored', 'deleted', 'created_at', 'updated_at')
            ->get();
            
        return response()->json([
            'success' => true,
            'files' => $deletedFiles
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error getting deleted files: {$e->getMessage()}");
        
        return response()->json([
            'success' => false,
            'message' => 'Error getting deleted files: ' . $e->getMessage()
        ], 500);
    }
});

// Update file changes (add new files, mark deleted files, handle refactors)
Route::post('/api/filetree/update-changes', function (\Illuminate\Http\Request $request) {
    try {
        $projectFolderName = $request->input('project_folder');
        $newFiles = $request->input('new_files', []);
        $deletedFiles = $request->input('deleted_files', []);
        $refactorMappings = $request->input('refactor_mappings', []);
        
        if (empty($projectFolderName)) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder name is required'
            ], 400);
        }
        
        // Get the project folder
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        $basePath = 'C:\\Users\\emmah\\Herd\\' . $projectFolderName . '\\';
        $addedFiles = [];
        $markedDeleted = [];
        $refactored = [];
        
        \DB::beginTransaction();
        
        // Find or create the "file/folder changes" action for this project
        $filesAction = \DB::table('actions')
            ->join('project_action', 'actions.id', '=', 'project_action.action_id')
            ->where('actions.name', 'file/folder changes')
            ->where('project_action.project_folder_id', $projectFolder->id)
            ->select('actions.id as action_id', 'project_action.id as project_action_id')
            ->first();
            
        // If the action doesn't exist, create it
        if (!$filesAction) {
            \Illuminate\Support\Facades\Log::info("Creating 'file/folder changes' action for project: {$projectFolderName}");
            
            // Create the action entry
            $actionId = \DB::table('actions')->insertGetId([
                'name' => 'file/folder changes',
                'is_example' => false,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // Create project_action relationship
            $projectActionId = \DB::table('project_action')->insertGetId([
                'project_folder_id' => $projectFolder->id,
                'action_id' => $actionId,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } else {
            $projectActionId = $filesAction->project_action_id;
        }
        
        // Create change details message
        $changeDetails = [];
        
        if (count($newFiles) > 0) {
            $changeDetails[] = count($newFiles) . " new file(s) added";
        }
        
        if (count($deletedFiles) > 0) {
            $changeDetails[] = count($deletedFiles) . " file(s) deleted";
        }
        
        if (count($refactorMappings) > 0) {
            $changeDetails[] = count($refactorMappings) . " file(s) refactored";
        }
        
        $progressLog = "Files updated: " . implode(", ", $changeDetails);
        
        // Create a progress log entry for these changes
        $progressLogRefId = \DB::table('progress_logs_ref')->insertGetId([
            'error_id' => null,
            'project_action_id' => $projectActionId,
            'note_id' => null,
            'progress_log' => $progressLog,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Process new files
        foreach ($newFiles as $filePath) {
            $fullPath = $basePath . $filePath;
            
            // Skip if file doesn't exist
            if (!file_exists($fullPath)) {
                continue;
            }
            
            $fileName = basename($filePath);
            
            // Check if file already exists in the database
            $existingFile = \DB::table('files')
                ->where('project_folder_id', $projectFolder->id)
                ->where('path', $filePath)
                ->first();
            
            if (!$existingFile) {
                // Add new file to database
                $fileId = \DB::table('files')->insertGetId([
                    'name' => $fileName,
                    'path' => $filePath,
                    'project_folder_id' => $projectFolder->id,
                    'deleted' => false,
                    'refactored' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                $addedFiles[] = [
                    'id' => $fileId,
                    'path' => $filePath
                ];
            }
        }
        
        // Process deleted files
        foreach ($deletedFiles as $filePath) {
            // Find file in database
            $file = \DB::table('files')
                ->where('project_folder_id', $projectFolder->id)
                ->where('path', $filePath)
                ->first();
            
            if ($file && !$file->deleted) {
                // Mark file as deleted
                \DB::table('files')
                    ->where('id', $file->id)
                    ->update([
                        'deleted' => true,
                        'updated_at' => now()
                    ]);
                
                $markedDeleted[] = [
                    'id' => $file->id,
                    'path' => $filePath
                ];
            }
        }
        
        // Process refactor mappings
        foreach ($refactorMappings as $mapping) {
            $deletedFileId = $mapping['deletedFileId'];
            $refactoredToFileIds = $mapping['refactoredToFileIds'] ?? [];
            $refactoredToFilePaths = $mapping['refactoredToFilePaths'] ?? [];
            
            if ($mapping['isRefactored']) {
                // Mark deleted file as refactored
                \DB::table('files')
                    ->where('id', $deletedFileId)
                    ->update([
                        'refactored' => true,
                        'updated_at' => now()
                    ]);
                
                // Add refactor mappings for existing files (with IDs)
                foreach ($refactoredToFileIds as $refactoredToFileId) {
                    \DB::table('file_refactors')->insert([
                        'file_id' => $deletedFileId,
                        'refactored_to_file_id' => $refactoredToFileId,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
                
                // Handle refactoring to new files (by path)
                foreach ($refactoredToFilePaths as $refactoredToFilePath) {
                    // Skip if this path is already associated with an existing file ID that we processed
                    $isExistingFile = false;
                    foreach ($refactoredToFileIds as $fileId) {
                        $existingFile = \DB::table('files')->where('id', $fileId)->first();
                        if ($existingFile && $existingFile->path === $refactoredToFilePath) {
                            $isExistingFile = true;
                            break;
                        }
                    }
                    
                    if (!$isExistingFile) {
                        // Find the newly added file with this path
                        $newFile = \DB::table('files')
                            ->where('project_folder_id', $projectFolder->id)
                            ->where('path', $refactoredToFilePath)
                            ->where('deleted', false)
                            ->first();
                            
                        if ($newFile) {
                            \DB::table('file_refactors')->insert([
                                'file_id' => $deletedFileId,
                                'refactored_to_file_id' => $newFile->id,
                                'created_at' => now(),
                                'updated_at' => now()
                            ]);
                        }
                    }
                }
                
                $refactored[] = [
                    'deletedFileId' => $deletedFileId,
                    'refactoredToFileIds' => $refactoredToFileIds,
                    'refactoredToFilePaths' => $refactoredToFilePaths
                ];
            }
        }
        
        \DB::commit();
        
        \Illuminate\Support\Facades\Log::info("Updated file changes for project {$projectFolderName}: " . count($addedFiles) . " added, " . count($markedDeleted) . " deleted, " . count($refactored) . " refactored");
        
        return response()->json([
            'success' => true,
            'message' => 'File changes updated successfully',
            'added_files' => $addedFiles,
            'marked_deleted' => $markedDeleted,
            'refactored' => $refactored
        ]);
    } catch (\Exception $e) {
        \DB::rollBack();
        throw $e;
    }
});

// Add an endpoint to get deleted files for a project
Route::get('/api/files/deleted', function (\Illuminate\Http\Request $request) {
    try {
        $projectFolderName = $request->query('project_folder');
        
        if (empty($projectFolderName)) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder name is required'
            ], 400);
        }
        
        // Get the project folder from the database
        $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
        
        if (!$projectFolder) {
            return response()->json([
                'success' => false,
                'message' => 'Project folder not found'
            ], 404);
        }
        
        $files = \DB::table('files')
            ->where('project_folder_id', $projectFolder->id)
            ->where('deleted', true)
            ->get();
        
        return response()->json([
            'success' => true,
            'files' => $files
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Error fetching deleted files: {$e->getMessage()}");
        return response()->json([
            'success' => false,
            'message' => 'Error fetching deleted files: ' . $e->getMessage()
        ], 500);
    }
});
