<?php

namespace App\Http\Controllers;

use App\Models\FileFolderReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class FileFolderReferenceController extends Controller
{
    /**
     * Display a listing of the references.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $references = FileFolderReference::all();
            
            return response()->json([
                'success' => true,
                'data' => $references
            ]);
        } catch (\Exception $e) {
            Log::error("Error fetching file folder references: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch file folder references'
            ], 500);
        }
    }

    /**
     * Store a newly created reference in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'path' => 'required|string|max:255',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'editing' => 'boolean'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $reference = FileFolderReference::create($request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'File folder reference created successfully',
                'data' => $reference
            ], 201);
        } catch (\Exception $e) {
            Log::error("Error creating file folder reference: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create file folder reference'
            ], 500);
        }
    }

    /**
     * Display the specified reference.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $reference = FileFolderReference::findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $reference
            ]);
        } catch (\Exception $e) {
            Log::error("Error fetching file folder reference: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'File folder reference not found'
            ], 404);
        }
    }

    /**
     * Update the specified reference in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'path' => 'string|max:255',
                'name' => 'string|max:255',
                'description' => 'nullable|string',
                'editing' => 'boolean'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $reference = FileFolderReference::findOrFail($id);
            $reference->update($request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'File folder reference updated successfully',
                'data' => $reference
            ]);
        } catch (\Exception $e) {
            Log::error("Error updating file folder reference: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update file folder reference'
            ], 500);
        }
    }

    /**
     * Remove the specified reference from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $reference = FileFolderReference::findOrFail($id);
            $reference->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'File folder reference deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error("Error deleting file folder reference: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete file folder reference'
            ], 500);
        }
    }
    
    /**
     * Toggle the editing status of a reference.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleEditing($id)
    {
        try {
            $reference = FileFolderReference::findOrFail($id);
            $reference->editing = !$reference->editing;
            $reference->save();
            
            return response()->json([
                'success' => true,
                'message' => 'Editing status toggled successfully',
                'data' => [
                    'id' => $reference->id,
                    'editing' => $reference->editing
                ]
            ]);
        } catch (\Exception $e) {
            Log::error("Error toggling editing status: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle editing status'
            ], 500);
        }
    }

    /**
     * Update editing status of a folder and all its contents recursively.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateFolderEditingRecursively(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'folder_path' => 'required|string|max:255',
                'editing' => 'required|boolean',
            ]);
            
            if ($validator->fails()) {
                Log::error('Validation failed for updateFolderEditingRecursively', $validator->errors()->toArray());
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $folderPath = $request->input('folder_path');
            $editingStatus = $request->input('editing');
            
            // Log the operation
            Log::info("Updating editing status recursively for folder: {$folderPath} to " . ($editingStatus ? 'true' : 'false'));
            
            // First update the folder itself
            $folder = FileFolderReference::where('path', $folderPath)->first();
            
            if (!$folder) {
                Log::error("Folder reference not found for path: {$folderPath}");
                return response()->json([
                    'success' => false,
                    'message' => 'Folder reference not found'
                ], 404);
            }
            
            // Let's use the most direct approach to update the folder and all its contents
            // 1. Update the folder itself
            $folder->editing = $editingStatus;
            $folder->save();
            
            // 2. Use direct SQL for updating children to ensure compatibility with all DB systems
            $likePattern = $folderPath . '/%';
            
            // Log the pattern we're using to find children
            Log::info("Looking for children with SQL pattern: path LIKE '{$likePattern}'");
            
            // Use direct query builder to avoid any potential model-related issues
            $updated = DB::table('file_folder_references')
                ->where('path', 'like', $likePattern)
                ->update(['editing' => $editingStatus]);
            
            Log::info("Updated {$updated} child items for folder: {$folderPath}");
            
            return response()->json([
                'success' => true,
                'message' => "Editing status updated for folder and all contents ({$updated} items updated)",
                'data' => [
                    'folder_id' => $folder->id,
                    'folder_path' => $folderPath,
                    'editing' => $editingStatus,
                    'updated_items_count' => $updated,
                    'like_pattern_used' => $likePattern
                ]
            ]);
        } catch (\Exception $e) {
            Log::error("Error updating folder editing status recursively: {$e->getMessage()}");
            Log::error("Stack trace: {$e->getTraceAsString()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update editing status recursively: ' . $e->getMessage(),
                'error_details' => [
                    'message' => $e->getMessage(),
                    'line' => $e->getLine(),
                    'file' => $e->getFile()
                ]
            ], 500);
        }
    }

    /**
     * Get a reference by path.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getByPath(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'path' => 'required|string|max:255',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $path = $request->input('path');
            $reference = FileFolderReference::where('path', $path)->first();
            
            if (!$reference) {
                return response()->json([
                    'success' => false,
                    'message' => 'File folder reference not found for path: ' . $path
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $reference
            ]);
        } catch (\Exception $e) {
            Log::error("Error fetching file folder reference by path: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch file folder reference'
            ], 500);
        }
    }
    
    /**
     * Debug endpoint to check path formats in the database
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function debugPathFormats(Request $request)
    {
        try {
            // Get count of all references
            $totalCount = FileFolderReference::count();
            
            // Get sample paths starting with common folders
            $appPaths = FileFolderReference::where('path', 'like', 'app/%')
                ->orWhere('path', '=', 'app')
                ->orderBy('path')
                ->limit(20)
                ->get(['id', 'path', 'editing']);
                
            $resourcesPaths = FileFolderReference::where('path', 'like', 'resources/%')
                ->orWhere('path', '=', 'resources')
                ->orderBy('path')
                ->limit(20)
                ->get(['id', 'path', 'editing']);
            
            // Get paths for a specific folder - useful for debugging specific cases
            $specificFolder = $request->input('folder', 'app/Http');
            $specificFolderPaths = FileFolderReference::where('path', 'like', $specificFolder . '/%')
                ->orWhere('path', '=', $specificFolder)
                ->orderBy('path')
                ->get(['id', 'path', 'editing']);
                
            // Get parent-child relationship test
            $parentPath = $request->input('parent_path', 'app');
            $likePattern = $parentPath . '/%';
            $childCount = FileFolderReference::where('path', 'like', $likePattern)->count();
            
            return response()->json([
                'success' => true,
                'total_references' => $totalCount,
                'app_paths_sample' => $appPaths,
                'resources_paths_sample' => $resourcesPaths,
                'specific_folder_paths' => [
                    'folder' => $specificFolder,
                    'paths' => $specificFolderPaths
                ],
                'parent_child_test' => [
                    'parent_path' => $parentPath,
                    'like_pattern' => $likePattern,
                    'child_count' => $childCount
                ]
            ]);
        } catch (\Exception $e) {
            Log::error("Error in debug path formats: {$e->getMessage()}");
            
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving path formats: ' . $e->getMessage()
            ], 500);
        }
    }
} 