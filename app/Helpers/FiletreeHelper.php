<?php

namespace App\Helpers;

use App\Models\FullFiletree;
use App\Models\ProjectFolder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Helper class for file tree operations
 */
class FiletreeHelper
{
    /**
     * Scan a project folder and generate a file tree structure
     * 
     * @param string $projectFolderName The name of the project folder
     * @param bool $saveToDatabase Whether to save the file tree to the database - deprecated
     * @param int $maxFiles Maximum number of files to scan (0 for unlimited)
     * @return array|null The file tree structure or null if an error occurred
     */
    public static function generateFileTree($projectFolderName, $saveToDatabase = true, $maxFiles = 0)
    {
        try {
            // Set a longer maximum execution time for this process
            ini_set('max_execution_time', 300);
            
            // Increase memory limit for large file trees
            ini_set('memory_limit', '512M');
            
            // Base path for scanning
            $basePath = 'C:\\Users\\emmah\\Herd\\' . $projectFolderName;
            
            // Check if the directory exists
            if (!File::isDirectory($basePath)) {
                Log::error("Project folder not found: {$projectFolderName}");
                return [
                    'success' => false,
                    'message' => "Project folder not found: {$projectFolderName}"
                ];
            }
            
            Log::info("Starting file tree scan for {$projectFolderName}");
            
            // Generate the file tree
            $fileTree = self::scanDirectory($basePath);
            
            Log::info("File tree scan completed for {$projectFolderName}");
            
            return [
                'success' => true,
                'filetree' => $fileTree,
                'message' => 'File tree generated successfully'
            ];
        } catch (\Exception $e) {
            Log::error("Error generating file tree: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            return [
                'success' => false,
                'message' => "Error generating file tree: {$e->getMessage()}"
            ];
        }
    }
    
    /**
     * Recursively scan a directory and build a file tree structure
     * 
     * @param string $path The path to scan
     * @param string $relativePath The relative path for nested calls
     * @return array The file tree structure
     */
    private static function scanDirectory($path, $relativePath = '')
    {
        $result = [];
        
        try {
            // Check if directory exists and is readable
            if (!is_dir($path) || !is_readable($path)) {
                Log::warning("Directory not accessible: {$path}");
                return $result;
            }
            
            // Get files in this directory
            $items = File::files($path);
            
            // Process files in batches to avoid memory issues
            foreach ($items as $item) {
                try {
                    $fileName = $item->getFilename();
                    
                    // Skip certain system files or very large files
                    if (in_array($fileName, ['.DS_Store', 'Thumbs.db']) || $item->getSize() > 50000000) {
                        continue;
                    }
                    
                    $result[] = [
                        'type' => 'file',
                        'name' => $fileName,
                        'path' => $relativePath ? $relativePath . '/' . $fileName : $fileName,
                        'size' => $item->getSize(),
                        'extension' => $item->getExtension(),
                        'last_modified' => $item->getMTime()
                    ];
                } catch (\Exception $e) {
                    Log::warning("Error processing file {$item->getPathname()}: {$e->getMessage()}");
                    // Continue with next file
                    continue;
                }
            }
            
            // Process directories
            $directories = File::directories($path);
            foreach ($directories as $directory) {
                try {
                    $dirName = basename($directory);
                    
                    // Skip certain directories like vendor, node_modules, etc.
                    if (in_array($dirName, ['vendor', 'node_modules', '.git', 'storage'])) {
                        continue;
                    }
                    
                    $newRelativePath = $relativePath ? $relativePath . '/' . $dirName : $dirName;
                    
                    // Recursively scan subdirectory
                    $children = self::scanDirectory($directory, $newRelativePath);
                    
                    $result[] = [
                        'type' => 'directory',
                        'name' => $dirName,
                        'path' => $newRelativePath,
                        'children' => $children
                    ];
                } catch (\Exception $e) {
                    Log::warning("Error processing directory {$directory}: {$e->getMessage()}");
                    // Continue with next directory
                    continue;
                }
            }
        } catch (\Exception $e) {
            Log::error("Error scanning directory {$path}: {$e->getMessage()}");
        }
        
        return $result;
    }
    
    /**
     * Save a file tree to the database
     * 
     * @param string $projectFolderName The name of the project folder
     * @param array $fileTree The file tree structure
     * @return bool True if successful, false otherwise
     */
    public static function saveFileTree($projectFolderName, $fileTree)
    {
        try {
            // Get the project folder
            $projectFolder = ProjectFolder::where('name', $projectFolderName)->first();
            
            if (!$projectFolder) {
                Log::error("Project folder not found in database: {$projectFolderName}");
                return false;
            }
            
            // We no longer store the full tree in a single JSON column in full_filetrees
            // Instead, we'll use the editing_filetrees_temp and editing_filetrees tables
            
            Log::info("Full tree saving is deprecated. Use generateSelectiveFileTree instead.");
            return true;
        } catch (\Exception $e) {
            Log::error("Error saving file tree: {$e->getMessage()}");
            return false;
        }
    }
    
    /**
     * Get a file tree from the database
     * 
     * @param string $projectFolderName The name of the project folder
     * @param bool $generateIfMissing Whether to generate and save the file tree if it's not in the database
     * @return array|null The file tree structure or null if not found
     */
    public static function getFileTree($projectFolderName, $generateIfMissing = false)
    {
        try {
            // Set longer timeout for large file trees
            ini_set('max_execution_time', 300);
            ini_set('memory_limit', '512M');
            
            Log::info("Getting file tree for project: {$projectFolderName}, generate_if_missing={$generateIfMissing}");
            
            // Get the project folder
            $projectFolder = ProjectFolder::where('name', $projectFolderName)->first();
            
            if (!$projectFolder) {
                Log::error("Project folder not found in database: {$projectFolderName}");
                return null;
            }
            
            // Build a tree from the editing_filetrees table
            $editingEntries = \App\Models\EditingFiletree::where('project_folder_id', $projectFolder->id)
                ->get();
                
            if ($editingEntries->isNotEmpty()) {
                Log::info("Building tree from editing_filetrees for {$projectFolderName}");
                
                // Build a tree structure from the flat entries
                $tree = [
                    'name' => $projectFolderName,
                    'type' => 'directory',
                    'path' => 'C:\\Users\\emmah\\Herd\\' . $projectFolderName,
                    'children' => []
                ];
                
                // Build a map of ID -> node for easy lookup
                $nodeMap = [
                    null => &$tree // Root node
                ];
                
                // First pass: create all nodes
                foreach ($editingEntries as $entry) {
                    $node = [
                        'name' => $entry->file_name,
                        'type' => $entry->file_id ? 'file' : 'directory',
                        'path' => 'C:\\Users\\emmah\\Herd\\' . $projectFolderName . '\\' . $entry->file_path,
                        'children' => []
                    ];
                    
                    if ($entry->file_id) {
                        $node['file_id'] = $entry->file_id;
                    }
                    
                    $nodeMap[$entry->id] = $node;
                }
                
                // Second pass: build the tree structure
                foreach ($editingEntries as $entry) {
                    $parentId = $entry->parent_id;
                    
                    // Add this node to its parent's children
                    if (isset($nodeMap[$parentId])) {
                        $nodeMap[$parentId]['children'][] = &$nodeMap[$entry->id];
                    } else {
                        // If parent is missing, add to root
                        $tree['children'][] = &$nodeMap[$entry->id];
                    }
                }
                
                return $tree;
            }
            
            // Generate if missing and requested
            if ($generateIfMissing) {
                Log::info("No file tree found for {$projectFolderName}, generating new one");
                $result = self::generateSelectiveFileTree($projectFolderName);
                return $result['success'] ? $result['filetree'] : null;
            }
            
            Log::warning("No file tree found for {$projectFolderName} and generation not requested");
            return null;
        } catch (\Exception $e) {
            Log::error("Error getting file tree: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            
            // If generation was requested and there was an error, we can still try to generate
            if ($generateIfMissing) {
                try {
                    Log::info("Attempting to generate file tree after error");
                    $result = self::generateSelectiveFileTree($projectFolderName);
                    return $result['success'] ? $result['filetree'] : null;
                } catch (\Exception $genEx) {
                    Log::error("Error generating file tree after get error: {$genEx->getMessage()}");
                    return null;
                }
            }
            
            return null;
        }
    }
    
    /**
     * Delete a file tree from the database
     * 
     * @param string $projectFolderName The name of the project folder
     * @return bool True if successful, false otherwise
     */
    public static function deleteFileTree($projectFolderName)
    {
        try {
            // Get the project folder
            $projectFolder = ProjectFolder::where('name', $projectFolderName)->first();
            
            if (!$projectFolder) {
                Log::error("Project folder not found in database: {$projectFolderName}");
                return false;
            }
            
            // Delete entries from both editing tables
            $tempDeleted = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolder->id)->delete();
            $deletedCount = \App\Models\EditingFiletree::where('project_folder_id', $projectFolder->id)->delete();
            
            Log::info("File tree deleted for project folder: {$projectFolderName}");
            return $deletedCount > 0 || $tempDeleted > 0;
        } catch (\Exception $e) {
            Log::error("Error deleting file tree: {$e->getMessage()}");
            return false;
        }
    }
    
    /**
     * Generate a selective file tree for a project folder based on editing status in file_folder_references
     * 
     * @param string $projectFolderName The name of the project folder
     * @return array|null The file tree structure or null if an error occurred
     */
    public static function generateSelectiveFileTree($projectFolderName)
    {
        try {
            // Set a longer maximum execution time for this process
            ini_set('max_execution_time', 300);
            
            // Increase memory limit for large file trees
            ini_set('memory_limit', '512M');
            
            // Base path for scanning
            $basePath = 'C:\\Users\\emmah\\Herd\\' . $projectFolderName;
            
            // Check if the directory exists
            if (!File::isDirectory($basePath)) {
                Log::error("Project folder not found for selective scan: {$projectFolderName}");
                return [
                    'success' => false,
                    'message' => "Project folder not found: {$projectFolderName}"
                ];
            }
            
            Log::info("Starting selective file tree generation for {$projectFolderName}");
            
            // Get the project folder from database
            $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
            
            if (!$projectFolder) {
                Log::error("Project folder not found in database: {$projectFolderName}");
                return [
                    'success' => false,
                    'message' => "Project folder not found in database: {$projectFolderName}"
                ];
            }
            
            // Get all directories marked as editing=true from file_folder_references
            $editingFolders = \App\Models\FileFolderReference::where('editing', true)
                ->get();
                
            // Log total editing paths
            $editingPaths = \App\Models\FileFolderReference::where('editing', true)
                ->pluck('path')
                ->toArray();
                
            $editingFullPaths = [];
            foreach ($editingPaths as $path) {
                if (preg_match('/^([a-zA-Z]:|\/)/', $path)) {
                    $editingFullPaths[] = $path;
                }
            }
                
            Log::info("Found " . count($editingFullPaths) . " full paths and " . count($editingPaths) . " relative paths with editing=true for {$projectFolderName}");
            Log::info("Starting selective file tree generation for {$projectFolderName}");
            Log::info("Found " . count($editingFolders) . " editing folders for {$projectFolderName}");
            
            // Create a tree structure starting at the base path
            $fileTree = [
                'name' => $projectFolderName,
                'type' => 'directory',
                'path' => $basePath,
                'children' => []
            ];
            
            // Keep track of all files we discover
            $discoveredFiles = [];
            // Keep track of file nodes to update with IDs later
            $fileNodes = [];
            
            // First, clear out the temporary table for this project
            \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolder->id)->delete();
            
            // Add the root entry to the temp table
            $rootEntry = \App\Models\EditingFiletreeTemp::create([
                'file_name' => $projectFolderName,
                'file_path' => '',
                'parent_id' => null,
                'project_folder_id' => $projectFolder->id,
                'file_id' => null // This is a directory, not a file
            ]);
            
            // For each editing folder, scan its contents
            foreach ($editingFolders as $folder) {
                $folderPath = $folder->path;
                
                // If the path is relative (doesn't start with a drive letter or slash)
                if (!preg_match('/^([a-zA-Z]:|\/)/', $folderPath)) {
                    // Convert to absolute path
                    $folderPath = $basePath . '\\' . $folderPath;
                }
                
                // Skip if folder doesn't exist
                if (!is_dir($folderPath)) {
                    Log::warning("Skipping non-existent directory: {$folderPath}");
                            continue;
                        }
                        
                Log::info("Scanning editing directory: {$folderPath}");
                
                // Get all files in this directory and its subdirectories
                $files = File::allFiles($folderPath);
                
                foreach ($files as $file) {
                    $fullPath = $file->getPathname();
                    // Get path relative to the project folder
                    $relativePath = str_replace($basePath . '\\', '', $fullPath);
                    $relativePath = str_replace('/', '\\', $relativePath); // Normalize path separators
                    
                    // Add to our discovered files list
                    $discoveredFiles[$relativePath] = $fullPath;
                    
                    // Add to the tree structure
                    self::addFileToTree($fileTree, $relativePath, $fullPath, $basePath, $fileNodes, $projectFolder->id);
                }
            }
            
            // Save files to the database and get their IDs
            $fileIds = self::saveFilesToDatabase($discoveredFiles, $projectFolderName);
            
            // Now update our file tree and temp table with the file IDs
            foreach ($fileIds as $relativePath => $fileId) {
                if (isset($fileNodes[$relativePath])) {
                    // Update the node in our tree structure
                    $fileNodes[$relativePath]['file_id'] = $fileId;
                    
                    // Find the temp entry for this file
                    $tempEntry = \App\Models\EditingFiletreeTemp::where('file_path', $relativePath)
                        ->where('project_folder_id', $projectFolder->id)
                        ->first();
                        
                    if ($tempEntry) {
                        $tempEntry->file_id = $fileId;
                        $tempEntry->save();
                    }
                }
            }
            
            // Get ALL entries from temp, not just files
            $allTempEntries = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolder->id)
                ->get();
            
            // Get ALL entries from permanent table
            $allPermanentEntries = \App\Models\EditingFiletree::where('project_folder_id', $projectFolder->id)
                ->get();
            
            // Create lookup maps for easier comparison
            $tempMap = [];
            foreach ($allTempEntries as $entry) {
                $tempMap[$entry->file_path] = $entry;
            }
            
            $permanentMap = [];
            foreach ($allPermanentEntries as $entry) {
                $permanentMap[$entry->file_path] = $entry;
            }
            
            // Find entries that exist in permanent but not in temp - these should be deleted
            $missingPaths = [];
            foreach ($allPermanentEntries as $permanentEntry) {
                if (!isset($tempMap[$permanentEntry->file_path])) {
                    $missingPaths[] = $permanentEntry->file_path;
                }
            }
            
            // Find entries that exist in temp but not in permanent - these should be added
            $newPaths = [];
            foreach ($allTempEntries as $tempEntry) {
                if (!isset($permanentMap[$tempEntry->file_path])) {
                    $newPaths[] = $tempEntry->file_path;
                }
            }
            
            // Find entries that exist in both - these need to be updated
            $updatedPaths = [];
            foreach ($allTempEntries as $tempEntry) {
                if (isset($permanentMap[$tempEntry->file_path])) {
                    // If the file ID has changed, it means the file was replaced or updated
                    $permanentEntry = $permanentMap[$tempEntry->file_path];
                    if ($tempEntry->file_id != $permanentEntry->file_id) {
                        $updatedPaths[] = $tempEntry->file_path;
                    }
                }
            }
            
            // Mark files as deleted for missing paths (only if they're actually files, not directories)
            $filesToDelete = [];
            if (!empty($missingPaths)) {
                // Get only entries with non-null file_id (actual files, not directories)
                $filesToDelete = \App\Models\EditingFiletree::where('project_folder_id', $projectFolder->id)
                    ->whereIn('file_path', $missingPaths)
                    ->whereNotNull('file_id')
                    ->pluck('file_id')
                    ->toArray();
                    
                if (!empty($filesToDelete)) {
                    \DB::table('files')
                        ->whereIn('id', $filesToDelete)
                        ->update(['deleted' => true, 'updated_at' => now()]);
                        
                    Log::info("Marked " . count($filesToDelete) . " files as deleted");
                }
                
                // Remove all missing entries from permanent table (both files and directories)
                \App\Models\EditingFiletree::where('project_folder_id', $projectFolder->id)
                    ->whereIn('file_path', $missingPaths)
                    ->delete();
                    
                Log::info("Removed " . count($missingPaths) . " missing entries from permanent table");
            }
            
            // Add new entries to permanent table
            if (!empty($newPaths)) {
                $newEntries = \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolder->id)
                    ->whereIn('file_path', $newPaths)
                    ->get();
                    
                $newFilesAdded = 0;
                $newDirsAdded = 0;
                
                foreach ($newEntries as $entry) {
                    \App\Models\EditingFiletree::create([
                        'file_name' => $entry->file_name,
                        'file_path' => $entry->file_path,
                        'parent_id' => $entry->parent_id,
                        'project_folder_id' => $entry->project_folder_id,
                        'file_id' => $entry->file_id,
                    ]);
                    
                    if ($entry->file_id) {
                        $newFilesAdded++;
                    } else {
                        $newDirsAdded++;
                    }
                }
                
                Log::info("Added " . count($newEntries) . " new entries to permanent editing filetree (" . 
                          $newFilesAdded . " files, " . $newDirsAdded . " directories)");
            }
            
            // Update existing entries with new information
            if (!empty($updatedPaths)) {
                $updatedCount = 0;
                
                foreach ($updatedPaths as $path) {
                    $tempEntry = $tempMap[$path];
                    $permanentEntry = $permanentMap[$path];
                    
                    $permanentEntry->file_id = $tempEntry->file_id;
                    $permanentEntry->file_name = $tempEntry->file_name;
                    $permanentEntry->parent_id = $tempEntry->parent_id;
                    $permanentEntry->save();
                    
                    $updatedCount++;
                }
                
                Log::info("Updated " . $updatedCount . " existing entries in permanent editing filetree");
            }
            
            // Clean up the temp table
            \App\Models\EditingFiletreeTemp::where('project_folder_id', $projectFolder->id)->delete();
            
            Log::info("Selective file tree generation complete for {$projectFolderName}");
            
            return [
                'filetree' => $fileTree,
                'success' => true,
                'changes' => [
                    'newFiles' => count($newPaths) > 0 ? $newPaths : null,
                    'deletedFiles' => count($missingPaths) > 0 ? $missingPaths : null,
                    'updatedFiles' => count($updatedPaths) > 0 ? $updatedPaths : null
                ]
            ];
        } catch (\Exception $e) {
            Log::error("Error generating selective file tree: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            return [
                'success' => false,
                'message' => "Error generating selective file tree: {$e->getMessage()}"
            ];
        }
    }
    
    /**
     * Helper method to add a file to the tree structure
     * 
     * @param array &$tree The tree structure to add the file to
     * @param string $relativePath The file path relative to the project folder
     * @param string $fullPath The full path to the file
     * @param string $basePath The base path of the project folder
     * @param array &$fileNodes Reference to track file nodes
     * @param int $projectFolderId The project folder ID
     */
    private static function addFileToTree(&$tree, $relativePath, $fullPath, $basePath, &$fileNodes, $projectFolderId)
    {
        // Split the path into parts
        $pathParts = explode('\\', $relativePath);
        
        // Start at the root level
        $currentLevel = &$tree['children'];
        $currentPath = $basePath;
        $parentId = null; // Root parent ID is null
        
        // Track parent nodes at each level
        $parents = [];
        $parents[0] = null; // Root level parent ID is null
        
        // Find or create the path to this file
        for ($i = 0; $i < count($pathParts); $i++) {
            $part = $pathParts[$i];
            if (empty($part)) continue;
            
            $currentPath .= '\\' . $part;
            $isLastPart = ($i === count($pathParts) - 1);
            $isFile = $isLastPart && is_file($fullPath);
            
            // Check if this node already exists
            $existingIndex = -1;
            foreach ($currentLevel as $index => $node) {
                if ($node['name'] === $part) {
                    $existingIndex = $index;
                    break;
                }
            }
            
            // If node doesn't exist, create it
            if ($existingIndex === -1) {
                $newNode = [
                    'name' => $part,
                    'type' => $isFile ? 'file' : 'directory',
                    'path' => $currentPath
                ];
                
                // For directories, add a children array
                if (!$isFile) {
                    $newNode['children'] = [];
                }
                
                // Calculate the path for storing in the database
                $partialPath = implode('\\', array_slice($pathParts, 0, $i + 1));
                
                // Add to temp table
                $tempEntry = \App\Models\EditingFiletreeTemp::create([
                    'file_name' => $part,
                    'file_path' => $partialPath,
                    'parent_id' => $parents[$i],
                    'project_folder_id' => $projectFolderId,
                ]);
                
                // Set the temp ID for parent references
                $newNode['temp_id'] = $tempEntry->id;
                $parents[$i + 1] = $tempEntry->id;
                
                // For files, add size and extension
                if ($isFile) {
                    $newNode['size'] = filesize($fullPath);
                    $newNode['extension'] = pathinfo($part, PATHINFO_EXTENSION);
                    
                    // Store a reference to update with file_id later
                    $fileNodes[$relativePath] = &$newNode;
                }
                
                // Add the node to the current level
                $currentLevel[] = $newNode;
                
                // Update current level reference for next iteration
                if (!$isFile && !$isLastPart) {
                    end($currentLevel);
                    $currentIndex = key($currentLevel);
                    $currentLevel = &$currentLevel[$currentIndex]['children'];
                }
            } else {
                // Node exists, just update the reference for the next level
                $parents[$i + 1] = $currentLevel[$existingIndex]['temp_id'] ?? null;
                
                if (!$isFile && !$isLastPart) {
                    $currentLevel = &$currentLevel[$existingIndex]['children'];
                }
            }
        }
    }
    
    /**
     * Detect possible file refactors by looking for files marked as deleted and new files with similar names
     * 
     * @param int $projectFolderId The project folder ID
     * @return array Information about detected refactors
     */
    private static function detectFileRefactors($projectFolderId)
    {
        $refactors = [];
        
        try {
            // Get recently deleted files
            $deletedFiles = \DB::table('files')
                ->where('project_folder_id', $projectFolderId)
                ->where('deleted', true)
                ->where('refactored', false)
                ->get();
                
            // Get recently added files
            $newFiles = \DB::table('files')
                ->where('project_folder_id', $projectFolderId)
                ->where('deleted', false)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->get();
                
            if (count($deletedFiles) === 0 || count($newFiles) === 0) {
                return [];
            }
            
            // Simple algorithm to match possible refactors
            // This could be improved with more sophisticated matching
            foreach ($deletedFiles as $deletedFile) {
                $deletedExt = pathinfo($deletedFile->name, PATHINFO_EXTENSION);
                $deletedBaseName = pathinfo($deletedFile->name, PATHINFO_FILENAME);
                
                foreach ($newFiles as $newFile) {
                    $newExt = pathinfo($newFile->name, PATHINFO_EXTENSION);
                    $newBaseName = pathinfo($newFile->name, PATHINFO_FILENAME);
                    
                    // If extensions match and file names are similar enough (using Levenshtein distance)
                    if ($deletedExt === $newExt && levenshtein($deletedBaseName, $newBaseName) < 5) {
                        // Record the refactor
                        $refactorId = \DB::table('file_refactors')->insertGetId([
                            'file_id' => $deletedFile->id,
                            'refactored_to_file_id' => $newFile->id,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                        
                        // Mark the deleted file as refactored
                        \DB::table('files')
                            ->where('id', $deletedFile->id)
                            ->update([
                                'refactored' => true,
                                'updated_at' => now()
                            ]);
                            
                        // Add to our results
                        $refactors[] = [
                            'id' => $refactorId,
                            'original_id' => $deletedFile->id,
                            'original_name' => $deletedFile->name,
                            'new_id' => $newFile->id,
                            'new_name' => $newFile->name
                        ];
                        
                        Log::info("Detected file refactor: {$deletedFile->name} → {$newFile->name}");
                        break; // Only match a new file once
                    }
                }
            }
            
            return $refactors;
        } catch (\Exception $e) {
            Log::error("Error detecting file refactors: {$e->getMessage()}");
            return [];
        }
    }
    
    /**
     * Save discovered files to the files table
     * 
     * @param array $fileNames Array of file names to save
     * @param string $projectFolderName The name of the project folder
     * @return array Array of file IDs indexed by file names
     */
    private static function saveFilesToDatabase($fileNames, $projectFolderName)
    {
        if (empty($fileNames)) {
            Log::info("No files to save to database");
            return [];
        }
        
        try {
            $savedCount = 0;
            $duplicateCount = 0;
            $fileIds = [];
            
            Log::info("Saving " . count($fileNames) . " files to database");
            
            // Get the project folder ID
            $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
            
            if (!$projectFolder) {
                Log::error("Project folder not found in database: {$projectFolderName}");
                return [];
            }
            
            $projectFolderId = $projectFolder->id;
            $basePath = 'C:\\Users\\emmah\\Herd\\' . $projectFolderName;
            
            foreach ($fileNames as $relativePath => $fullPath) {
                // Get just the filename from the relative path
                $fileName = basename($relativePath);
                
                // Check if the file already exists in the database for this project
                $existingFile = \DB::table('files')
                    ->where('path', $relativePath)
                    ->where('project_folder_id', $projectFolderId)
                    ->where('deleted', false)  // Only check non-deleted files
                    ->first();
                
                if (!$existingFile) {
                    // Check if we have a deleted version of this file we can reactivate
                    $deletedFile = \DB::table('files')
                        ->where('path', $relativePath)
                        ->where('project_folder_id', $projectFolderId)
                        ->where('deleted', true)
                        ->first();
                        
                    if ($deletedFile) {
                        // Reactivate the deleted file
                        \DB::table('files')
                            ->where('id', $deletedFile->id)
                            ->update([
                                'deleted' => false,
                                'updated_at' => now()
                            ]);
                            
                        Log::info("Reactivated previously deleted file: {$fileName}");
                        $fileIds[$relativePath] = $deletedFile->id;
                        $savedCount++;
                    } else {
                        // Insert the file into the database
                        $fileId = \DB::table('files')->insertGetId([
                            'name' => $fileName,
                'path' => $relativePath,
                            'project_folder_id' => $projectFolderId,
                            'deleted' => false,
                            'refactored' => false,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                        
                        // Create a progress log entry for the new file
                        \DB::table('progress_logs_ref')->insert([
                            'project_folder_id' => $projectFolderId,
                            'action_id' => null,
                            'error_id' => null,
                            'note_id' => null,
                            'progress_log' => "file added: {$fileName}",
                            'file_id' => $fileId,
                            'file_refactor_id' => null,
                            'start_stop' => null,
                            'is_auto_logger' => true,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                        
                        $savedCount++;
                        $fileIds[$relativePath] = $fileId;
                    }
                } else {
                    // Update the existing record with the latest path
                    \DB::table('files')
                        ->where('id', $existingFile->id)
                        ->update([
                            'path' => $relativePath,
                            'updated_at' => now()
                        ]);
                    $duplicateCount++;
                    $fileIds[$relativePath] = $existingFile->id;
                }
            }
            
            Log::info("Saved {$savedCount} new/reactivated files to database, updated {$duplicateCount} existing files");
            return $fileIds;
        } catch (\Exception $e) {
            Log::error("Error saving files to database: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            return [];
        }
    }
} 