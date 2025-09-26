<?php

namespace App\Http\Controllers;

use App\Helpers\FiletreeHelper;
use App\Models\FullFiletree;
use App\Models\ProjectFolder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class FiletreeController extends Controller
{
    /**
     * Generate a file tree for a project folder
     */
    public function generate(Request $request)
    {
        // Set a longer maximum execution time (5 minutes)
        ini_set('max_execution_time', 300);
        
        $request->validate([
            'project_folder' => 'required|string',
        ]);
        
        $projectFolderName = $request->input('project_folder');
        
        try {
            // Log that we're starting the generation
            Log::info("Starting file tree generation for {$projectFolderName}");
            
            $fileTree = FiletreeHelper::generateFileTree($projectFolderName);
            
            if ($fileTree === null) {
                Log::error("Failed to generate file tree for {$projectFolderName}");
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate file tree for project folder: ' . $projectFolderName
                ], 500);
            }
            
            // Get count of file references
            $referencesCount = \App\Models\FileFolderReference::count();
            
            Log::info("File tree generation complete for {$projectFolderName} with {$referencesCount} references");
            
            return response()->json([
                'success' => true,
                'message' => 'File tree generated successfully and file references updated',
                'data' => $fileTree,
                'references_count' => $referencesCount
            ]);
        } catch (\Exception $e) {
            Log::error("Exception during file tree generation for {$projectFolderName}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error generating file tree: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get the file tree for a project folder
     */
    public function get(Request $request)
    {
        // Set a longer maximum execution time (5 minutes)
        ini_set('max_execution_time', 300);
        
        // Increase memory limit for large file trees
        ini_set('memory_limit', '512M');
        
        try {
            $request->validate([
                'project_folder' => 'required|string',
                'generate_if_missing' => 'sometimes',
            ]);
            
            $projectFolderName = $request->input('project_folder');
            
            // Convert the generate_if_missing to a proper boolean value
            $generateIfMissing = filter_var(
                $request->input('generate_if_missing', false), 
                FILTER_VALIDATE_BOOLEAN
            );
            
            Log::info("API request to get file tree for {$projectFolderName}, generate_if_missing={$generateIfMissing}");
            
            // Check if the project folder exists
            $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
            
            // If project folder doesn't exist, create it automatically
            if (!$projectFolder) {
                Log::info("Project folder not found in database: {$projectFolderName}, creating it");
                
                try {
                    // Run the project folder sync command to ensure it's properly registered
                    Artisan::call('working-project:find');
                    
                    // Check again after sync
                    $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
                    
                    // If still not found, create it manually
                    if (!$projectFolder) {
                        $projectFolder = \App\Models\ProjectFolder::create([
                            'name' => $projectFolderName,
                            'isCurrent' => true,
                            'description' => null,
                        ]);
                        
                        Log::info("Manually created project folder: {$projectFolderName}");
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to create project folder: {$e->getMessage()}");
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to create project folder: ' . $e->getMessage()
                    ], 500);
                }
            }
            
            // Now get the file tree
            $fileTree = \App\Helpers\FiletreeHelper::getFileTree($projectFolderName, $generateIfMissing);
            
            if ($fileTree === null) {
                Log::warning("File tree not found for {$projectFolderName}");
                
                if ($generateIfMissing) {
                    // Try to generate it once more explicitly
                    $fileTree = \App\Helpers\FiletreeHelper::generateFileTree($projectFolderName);
                    
                    if ($fileTree === null) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to generate file tree for project folder: ' . $projectFolderName
                        ], 500);
                    }
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'File tree not found for project folder: ' . $projectFolderName,
                        'should_generate' => true
                    ], 404);
                }
            }
            
            Log::info("Successfully retrieved file tree for {$projectFolderName}");
            return response()->json([
                'success' => true,
                'message' => 'File tree retrieved successfully',
                'data' => $fileTree
            ]);
        } catch (\Exception $e) {
            Log::error("Exception in get file tree: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving file tree: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Delete the file tree for a project folder
     */
    public function delete(Request $request)
    {
        $request->validate([
            'project_folder' => 'required|string',
        ]);
        
        $projectFolderName = $request->input('project_folder');
        
        $success = FiletreeHelper::deleteFileTree($projectFolderName);
        
        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete file tree for project folder: ' . $projectFolderName
            ], 500);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'All file trees deleted successfully for project folder: ' . $projectFolderName
        ]);
    }
    
    /**
     * Get all file trees for a project folder
     */
    public function getAllForProject(Request $request)
    {
        $request->validate([
            'project_folder' => 'required|string',
        ]);
        
        $projectFolderName = $request->input('project_folder');
        
        try {
            // Get the project folder
            $projectFolder = ProjectFolder::where('name', $projectFolderName)->first();
            
            if (!$projectFolder) {
                return response()->json([
                    'success' => false,
                    'message' => 'Project folder not found: ' . $projectFolderName
                ], 404);
            }
            
            // Get all file trees for this project folder
            $fileTrees = FullFiletree::where('project_folder_id', $projectFolder->id)
                                    ->orderBy('created_at', 'desc')
                                    ->get()
                                    ->map(function ($tree) {
                                        return [
                                            'id' => $tree->id,
                                            'created_at' => $tree->created_at,
                                            'updated_at' => $tree->updated_at,
                                        ];
                                    });
            
            return response()->json([
                'success' => true,
                'message' => 'File trees retrieved successfully',
                'data' => $fileTrees
            ]);
            
        } catch (\Exception $e) {
            Log::error("Error retrieving file trees: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving file trees: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get a specific file tree by ID
     */
    public function getById(Request $request, $id)
    {
        try {
            $fileTree = FullFiletree::findOrFail($id);
            
            return response()->json([
                'success' => true,
                'message' => 'File tree retrieved successfully',
                'data' => $fileTree->filetree
            ]);
            
        } catch (\Exception $e) {
            Log::error("Error retrieving file tree by ID: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'File tree not found'
            ], 404);
        }
    }

    /**
     * Check if the current filesystem has changes compared to the most recent file tree in the database
     */
    public function checkChanges(Request $request)
    {
        // Set a longer maximum execution time (5 minutes)
        ini_set('max_execution_time', 300);
        
        // Increase memory limit for large file trees
        ini_set('memory_limit', '512M');
        
        try {
            $request->validate([
                'project_folder' => 'required|string',
            ]);
            
            $projectFolderName = $request->input('project_folder');
            
            Log::info("API request to check changes for {$projectFolderName}");
            
            // Check if the project folder exists
            $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
            
            // If project folder doesn't exist, create it automatically
            if (!$projectFolder) {
                Log::info("Project folder not found in database: {$projectFolderName}, creating it");
                
                try {
                    // Run the project folder sync command to ensure it's properly registered
                    Artisan::call('working-project:find');
                    
                    // Check again after sync
                    $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
                    
                    // If still not found, create it manually
                    if (!$projectFolder) {
                        $projectFolder = \App\Models\ProjectFolder::create([
                            'name' => $projectFolderName,
                            'isCurrent' => true,
                            'description' => null,
                        ]);
                        
                        Log::info("Manually created project folder: {$projectFolderName}");
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to create project folder: {$e->getMessage()}");
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to create project folder: ' . $e->getMessage()
                    ], 500);
                }
            }
            
            // 1. Get the most recent file tree from the database
            $mostRecentTree = \App\Models\FullFiletree::where('project_folder_id', $projectFolder->id)
                ->orderBy('created_at', 'desc')
                ->first();
            
            // 2. Generate a temporary file tree from the current filesystem (don't save to DB)
            $tempTree = \App\Helpers\FiletreeHelper::generateFileTree($projectFolderName, false);
            
            if (!$tempTree) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate temporary file tree for comparison'
                ], 500);
            }
            
            // 3. If there's no existing tree in the database, consider it as having changes
            if (!$mostRecentTree) {
                return response()->json([
                    'success' => true,
                    'hasChanges' => true,
                    'tempTree' => $tempTree,
                    'message' => 'No existing file tree found in database, changes detected'
                ]);
            }
            
            // 4. Compare the trees to detect changes
            $existingTree = $mostRecentTree->filetree;
            $comparisonResult = $this->compareFileTreesExtended($existingTree, $tempTree);
            $hasChanges = !empty($comparisonResult['addedPaths']) || !empty($comparisonResult['deletedPaths']);
            
            // 5. If files were deleted, remove them from the file_folder_references table
            if (!empty($comparisonResult['deletedPaths']) && $comparisonResult['deletedFiles'] > 0) {
                $this->removeDeletedFilesFromReferences($comparisonResult['deletedPaths']);
            }
            
            return response()->json([
                'success' => true,
                'hasChanges' => $hasChanges,
                'tempTree' => $tempTree,
                'message' => $hasChanges ? 'Changes detected in filesystem' : 'No changes detected',
                'changes' => [
                    'added' => count($comparisonResult['addedPaths']),
                    'deleted' => count($comparisonResult['deletedPaths']),
                    'deletedFiles' => $comparisonResult['deletedFiles']
                ]
            ]);
        } catch (\Exception $e) {
            Log::error("Exception in check changes: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            return response()->json([
                'success' => false,
                'message' => 'Error checking for changes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove deleted files from the file_folder_references table
     * 
     * @param array $deletedPaths Array of deleted file paths
     * @return int Number of deleted references
     */
    private function removeDeletedFilesFromReferences($deletedPaths)
    {
        if (empty($deletedPaths)) {
            return 0;
        }
        
        try {
            // Only delete paths that are files (not directories)
            $deletedCount = 0;
            foreach ($deletedPaths as $path) {
                // Skip if this is a directory path
                if (substr($path, -1) === '/') {
                    continue;
                }
                
                // Delete the file reference
                $deleted = \App\Models\FileFolderReference::where('path', $path)->delete();
                $deletedCount += $deleted;
                
                if ($deleted) {
                    Log::info("Deleted file reference for removed file: {$path}");
                }
            }
            
            Log::info("Removed {$deletedCount} deleted files from file_folder_references table");
            return $deletedCount;
        } catch (\Exception $e) {
            Log::error("Error removing deleted files from references: {$e->getMessage()}");
            return 0;
        }
    }

    /**
     * Compare two file trees to detect differences with extended information
     * 
     * @param array $treeA First file tree
     * @param array $treeB Second file tree
     * @return array Detailed comparison results
     */
    private function compareFileTreesExtended($treeA, $treeB)
    {
        // Extract paths from both trees with type information
        $pathsA = $this->extractPathsWithTypes($treeA);
        $pathsB = $this->extractPathsWithTypes($treeB);
        
        // Get just the paths for simple comparison
        $pathKeysA = array_keys($pathsA);
        $pathKeysB = array_keys($pathsB);
        
        // Find differences
        $addedPaths = array_diff($pathKeysB, $pathKeysA);
        $deletedPaths = array_diff($pathKeysA, $pathKeysB);
        
        // Count deleted files (vs folders)
        $deletedFiles = 0;
        foreach ($deletedPaths as $path) {
            if ($pathsA[$path] === 'file') {
                $deletedFiles++;
            }
        }
        
        return [
            'addedPaths' => $addedPaths,
            'deletedPaths' => $deletedPaths,
            'deletedFiles' => $deletedFiles
        ];
    }

    /**
     * Extract all file and directory paths from a file tree with their types
     * 
     * @param array $tree File tree
     * @return array Associative array of paths and their types
     */
    private function extractPathsWithTypes($tree)
    {
        if (!is_array($tree)) {
            return [];
        }
        
        $paths = [];
        
        foreach ($tree as $node) {
            $this->extractNodePathsWithTypes($node, '', $paths);
        }
        
        return $paths;
    }

    /**
     * Recursively extract paths from a node and its children with type information
     * 
     * @param array $node Node to process
     * @param string $parentPath Parent path
     * @param array &$paths Array to store paths
     */
    private function extractNodePathsWithTypes($node, $parentPath, &$paths)
    {
        if (!is_array($node) || !isset($node['name'])) {
            return;
        }
        
        $path = $parentPath . $node['name'];
        
        // Add this node's path with its type
        if (isset($node['type'])) {
            $isDirectory = $node['type'] === 'directory';
            $paths[$path . ($isDirectory ? '/' : '')] = $node['type'];
        }
        
        // Process children if this is a directory
        if (isset($node['type']) && $node['type'] === 'directory' && isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                $this->extractNodePathsWithTypes($child, $path . '/', $paths);
            }
        }
    }
    
    /**
     * Compare two file trees to detect differences
     * 
     * @param array $treeA First file tree
     * @param array $treeB Second file tree
     * @return bool True if differences are found, false otherwise
     */
    private function compareFileTrees($treeA, $treeB)
    {
        // Extract paths from both trees
        $pathsA = $this->extractPaths($treeA);
        $pathsB = $this->extractPaths($treeB);
        
        // Check if there are paths in A that are not in B, or vice versa
        $diff1 = array_diff($pathsA, $pathsB);
        $diff2 = array_diff($pathsB, $pathsA);
        
        // If either diff is not empty, there are changes
        return !empty($diff1) || !empty($diff2);
    }
    
    /**
     * Extract all file and directory paths from a file tree
     * 
     * @param array $tree File tree
     * @return array Array of paths
     */
    private function extractPaths($tree)
    {
        if (!is_array($tree)) {
            return [];
        }
        
        $paths = [];
        
        foreach ($tree as $node) {
            $this->extractNodePaths($node, '', $paths);
        }
        
        return $paths;
    }

    /**
     * Recursively extract paths from a node and its children
     * 
     * @param array $node Node to process
     * @param string $parentPath Parent path
     * @param array &$paths Array to store paths
     */
    private function extractNodePaths($node, $parentPath, &$paths)
    {
        if (!is_array($node) || !isset($node['name'])) {
            return;
        }
        
        $path = $parentPath . $node['name'];
        
        // Add this node's path
        $paths[] = $path . (isset($node['type']) && $node['type'] === 'directory' ? '/' : '');
        
        // Process children if this is a directory
        if (isset($node['type']) && $node['type'] === 'directory' && isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                $this->extractNodePaths($child, $path . '/', $paths);
            }
        }
    }
    
    /**
     * Delete multiple file trees by their IDs
     * Used to clean up old file trees, keeping only the most recent ones for comparison
     */
    public function deleteMultiple(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:full_filetrees,id',
        ]);
        
        $ids = $request->input('ids');
        
        try {
            Log::info("Deleting multiple file trees with IDs: " . implode(', ', $ids));
            
            // Delete the file trees
            $deletedCount = FullFiletree::whereIn('id', $ids)->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'File trees deleted successfully',
                'deleted_count' => $deletedCount
            ]);
        } catch (\Exception $e) {
            Log::error("Error deleting multiple file trees: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Error deleting file trees: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a selective file tree for a project folder based on editing status
     */
    public function generateSelective(Request $request)
    {
        // Set a longer maximum execution time (5 minutes)
        ini_set('max_execution_time', 300);
        
        $request->validate([
            'project_folder' => 'required|string',
        ]);
        
        $projectFolderName = $request->input('project_folder');
        
        try {
            // Log that we're starting the generation
            Log::info("Starting selective file tree generation for {$projectFolderName}");
            
            // Check if the project folder exists
            $projectFolder = \App\Models\ProjectFolder::where('name', $projectFolderName)->first();
            
            // If project folder doesn't exist, create it automatically
            if (!$projectFolder) {
                Log::info("Project folder {$projectFolderName} not found in database, creating it now");
                
                $projectFolder = \App\Models\ProjectFolder::create([
                    'name' => $projectFolderName,
                    'description' => 'Auto-created during selective file tree generation',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                Log::info("Created project folder record for {$projectFolderName}");
            }
            
            // Quick validation - check that we have at least some editable paths
            $fullPathCount = \App\Models\FileFolderReference::where('editing', true)
                ->where(function($query) use ($projectFolderName) {
                    // Look for paths that include this project folder
                    $query->where('path', 'like', "C:\\Users\\emmah\\Herd\\{$projectFolderName}%")
                          ->orWhere('path', 'like', "/Users/emmah/Herd/{$projectFolderName}%")
                          ->orWhere('path', 'like', "C:%{$projectFolderName}%"); // For paths with drive letters
                })->count();
                
            $relativePathCount = \App\Models\FileFolderReference::where('editing', true);
            
            $relativePathCount = $relativePathCount->where(function($query) use ($projectFolderName) {
                // Look for paths without the project folder prefix
                $query->where('path', 'not like', "C:\\%")
                      ->where('path', 'not like', "/%")
                      ->where('path', 'not like', "%:{$projectFolderName}%"); // Avoid paths with drive letters
            })->count();
            
            $totalEditablePaths = $fullPathCount + $relativePathCount;
            
            Log::info("Found {$fullPathCount} full paths and {$relativePathCount} relative paths with editing=true for {$projectFolderName}");
            
            if ($totalEditablePaths === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No editable paths found for this project. Please mark folders as editable first.'
                ], 400);
            }
            
            // Generate the selective file tree
            $result = \App\Helpers\FiletreeHelper::generateSelectiveFileTree($projectFolderName);
            
            if ($result === null) {
                Log::error("Failed to generate selective file tree for {$projectFolderName}");
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate selective file tree for project folder: ' . $projectFolderName
                ], 500);
            }
            
            Log::info("Selective file tree generation complete for {$projectFolderName}");
            
            // Extract file tree and change information from the result
            $fileTree = isset($result['filetree']) ? $result['filetree'] : $result;
            $changes = isset($result['changes']) ? $result['changes'] : null;
            
            return response()->json([
                'success' => true,
                'message' => 'Selective file tree generated successfully',
                'filetree' => $fileTree,
                'changes' => $changes
            ]);
        } catch (\Exception $e) {
            Log::error("Exception during selective file tree generation for {$projectFolderName}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error generating selective file tree: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Extract paths from a node and its children
     * 
     * @param array $nodes Array of nodes to process
     * @param string $parentPath Parent path
     * @param array &$paths Array to store paths
     */
    public function extractNodePathsArray($nodes, $parentPath, &$paths)
    {
        if (!is_array($nodes)) {
            \Illuminate\Support\Facades\Log::warning("extractNodePathsArray called with non-array nodes");
            return;
        }
        
        foreach ($nodes as $index => $node) {
            try {
                if (!is_array($node)) {
                    \Illuminate\Support\Facades\Log::warning("Skipping non-array node at index {$index}");
                    continue;
                }
                
                if (!isset($node['name'])) {
                    \Illuminate\Support\Facades\Log::warning("Skipping node without name at index {$index}");
                    continue;
                }
                
                // Normalize the path separator to be consistent (use forward slash for paths)
                $nodeName = str_replace('\\', '/', $node['name']);
                $currentParentPath = $parentPath ? str_replace('\\', '/', $parentPath) : '';
                
                // Build the path with consistent separators
                $path = $currentParentPath ? $currentParentPath . '/' . $nodeName : $nodeName;
                
                // Only add file paths, not directory paths
                if (isset($node['type']) && $node['type'] === 'file') {
                    $paths[] = $path;
                }
                
                // Recursively process children if this is a directory
                if (isset($node['type']) && $node['type'] === 'directory' && 
                    isset($node['children'])) {
                    
                    if (!is_array($node['children'])) {
                        \Illuminate\Support\Facades\Log::warning("Node has non-array children: {$path}");
                        continue;
                    }
                    
                    $this->extractNodePathsArray($node['children'], $path, $paths);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("Error processing node at index {$index}: {$e->getMessage()}");
                // Continue to next node
            }
        }
    }
} 