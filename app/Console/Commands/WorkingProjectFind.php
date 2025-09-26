<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use App\Models\ProjectFolder;
use Illuminate\Support\Facades\Log;

class WorkingProjectFind extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'working-project:find';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get all folder names from the Herd directory and sync with project_folders table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Path to scan for folders
        $path = 'C:\\Users\\emmah\\Herd';

        // Get all directories in the path
        $directoryNames = [];
        
        if (File::isDirectory($path)) {
            $items = File::directories($path);
            
            foreach ($items as $item) {
                $directoryNames[] = basename($item);
            }
        }
        
        // Sync with database
        $this->syncFoldersWithDatabase($directoryNames);

        // Return clean JSON without additional newlines or whitespace
        // We're returning the array directly now since the API endpoint handles the JSON conversion
        return $directoryNames;
    }
    
    /**
     * Sync the actual folders with the project_folders table
     * 
     * @param array $directoryNames Array of actual folder names
     */
    private function syncFoldersWithDatabase(array $directoryNames)
    {
        try {
            // Get all folders from database
            $dbFolders = ProjectFolder::all();
            
            // Set of folders that exist on disk
            $existingFolderSet = collect($directoryNames);
            
            // Set of folders in the database
            $dbFolderSet = $dbFolders->pluck('name');
            
            // 1. Mark folders as not current if they don't exist on disk anymore
            ProjectFolder::whereNotIn('name', $directoryNames)
                ->update(['isCurrent' => false]);
            
            // 2. Add new folders to the database
            $newFolders = $existingFolderSet->diff($dbFolderSet);
            
            foreach ($newFolders as $newFolder) {
                ProjectFolder::create([
                    'name' => $newFolder,
                    'isCurrent' => true,
                    'description' => null
                ]);
                Log::info("Added new project folder: {$newFolder}");
            }
            
            // 3. Mark folders as current if they exist on disk but were previously marked as not current
            ProjectFolder::whereIn('name', $directoryNames)
                ->where('isCurrent', false)
                ->update(['isCurrent' => true]);
                
            if ($newFolders->count() > 0) {
                Log::info("Added {$newFolders->count()} new project folders to database");
            }
            
        } catch (\Exception $e) {
            Log::error("Error syncing folders with database: {$e->getMessage()}");
        }
    }
} 