<?php

namespace App\Helpers;

use App\Models\ProjectFolder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Helper class for project folder operations
 */
class ProjectFolderHelper
{
    /**
     * Fetch project folders from the database
     * 
     * @param bool $onlyCurrentFolders If true, only returns folders that are marked as current
     * @param bool $runSyncCommand If true, runs the working-project:find command first to sync folders
     * @return array Array of folder names
     */
    public static function fetchProjectFolders($onlyCurrentFolders = true, $runSyncCommand = false)
    {
        try {
            // First run the sync command if requested
            if ($runSyncCommand) {
                Log::info('Running working-project:find command to sync folders');
                Artisan::call('working-project:find');
            }
            
            // Query the database for project folders
            $query = ProjectFolder::query();
            
            // Filter by isCurrent if requested
            if ($onlyCurrentFolders) {
                $query->where('isCurrent', true);
            }
            
            // Get folder names and sort alphabetically
            $folders = $query->orderBy('name')->pluck('name')->toArray();
            
            Log::info('Fetched project folders from database', [
                'count' => count($folders),
                'onlyCurrentFolders' => $onlyCurrentFolders,
                'runSyncCommand' => $runSyncCommand
            ]);
            
            return $folders;
            
        } catch (\Exception $e) {
            Log::error("Error fetching project folders: {$e->getMessage()}");
            return [];
        }
    }
    
    /**
     * Get project folder details
     * 
     * @param string $folderName The name of the folder to get details for
     * @return array|null Folder details or null if not found
     */
    public static function getProjectFolderDetails($folderName)
    {
        try {
            $folder = ProjectFolder::where('name', $folderName)->first();
            
            if (!$folder) {
                return null;
            }
            
            return [
                'id' => $folder->id,
                'name' => $folder->name,
                'isCurrent' => $folder->isCurrent,
                'description' => $folder->description,
                'created_at' => $folder->created_at,
                'updated_at' => $folder->updated_at
            ];
            
        } catch (\Exception $e) {
            Log::error("Error getting project folder details: {$e->getMessage()}");
            return null;
        }
    }
    
    /**
     * Update project folder description
     * 
     * @param string $folderName The name of the folder to update
     * @param string $description The new description
     * @return bool True if successful, false otherwise
     */
    public static function updateFolderDescription($folderName, $description)
    {
        try {
            $folder = ProjectFolder::where('name', $folderName)->first();
            
            if (!$folder) {
                return false;
            }
            
            $folder->description = $description;
            $folder->save();
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Error updating project folder description: {$e->getMessage()}");
            return false;
        }
    }
} 