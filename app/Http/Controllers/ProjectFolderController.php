<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProjectFolder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class ProjectFolderController extends Controller
{
    /**
     * Get all project folders
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            // Run the sync command to ensure folders are up to date
            Artisan::call('working-project:find');
            
            // Get folders sorted by name
            $folders = ProjectFolder::where('isCurrent', true)
                ->orderBy('name')
                ->get(['id', 'name', 'description', 'created_at']);
                
            return response()->json([
                'success' => true,
                'folders' => $folders
            ]);
        } catch (\Exception $e) {
            Log::error("Error fetching project folders: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error fetching project folders: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Create a new project folder
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:project_folders,name',
                'description' => 'nullable|string',
            ]);
            
            // Create the project folder
            $projectFolder = ProjectFolder::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'isCurrent' => true,
            ]);
            
            Log::info("Created new project folder: {$validated['name']}");
            
            return response()->json([
                'success' => true,
                'message' => 'Project folder created successfully',
                'folder' => $projectFolder
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error("Error creating project folder: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error creating project folder: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get a specific project folder
     * 
     * @param string $name
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($name)
    {
        try {
            $folder = ProjectFolder::where('name', $name)->first();
            
            if (!$folder) {
                return response()->json([
                    'success' => false,
                    'message' => 'Project folder not found'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'folder' => $folder
            ]);
            
        } catch (\Exception $e) {
            Log::error("Error getting project folder: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error getting project folder: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Update a project folder
     * 
     * @param Request $request
     * @param string $name
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $name)
    {
        try {
            $folder = ProjectFolder::where('name', $name)->first();
            
            if (!$folder) {
                return response()->json([
                    'success' => false,
                    'message' => 'Project folder not found'
                ], 404);
            }
            
            $validated = $request->validate([
                'description' => 'nullable|string',
            ]);
            
            $folder->description = $validated['description'] ?? $folder->description;
            $folder->save();
            
            return response()->json([
                'success' => true,
                'message' => 'Project folder updated successfully',
                'folder' => $folder
            ]);
            
        } catch (\Exception $e) {
            Log::error("Error updating project folder: {$e->getMessage()}");
            return response()->json([
                'success' => false,
                'message' => 'Error updating project folder: ' . $e->getMessage()
            ], 500);
        }
    }
} 