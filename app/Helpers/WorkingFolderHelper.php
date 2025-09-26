<?php

namespace App\Helpers;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

/**
 * Helper class to manage the working_folder setting
 */
class WorkingFolderHelper
{
    /**
     * Key for the working folder setting
     */
    const WORKING_FOLDER_KEY = 'working_folder';

    /**
     * Get the current working folder from settings
     *
     * @return string|null The working folder value or null if not set
     */
    public static function getWorkingFolder()
    {
        $setting = Setting::where('key', self::WORKING_FOLDER_KEY)->first();
        return $setting ? $setting->value : null;
    }

    /**
     * Set or update the working folder setting
     *
     * @param string $folderName The folder name to set as the working folder
     * @return bool True if successful, false otherwise
     */
    public static function setWorkingFolder($folderName)
    {
        if (empty($folderName)) {
            Log::warning('Attempted to set empty working folder');
            return false;
        }

        try {
            // Check if the setting already exists
            $setting = Setting::where('key', self::WORKING_FOLDER_KEY)->first();

            if ($setting) {
                // Update existing setting if the value is different
                if ($setting->value !== $folderName) {
                    $setting->value = $folderName;
                    $setting->save();
                    Log::info("Updated working folder to: {$folderName}");
                }
            } else {
                // Create new setting
                Setting::create([
                    'key' => self::WORKING_FOLDER_KEY,
                    'value' => $folderName
                ]);
                Log::info("Created new working folder setting: {$folderName}");
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to set working folder: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Check if the working folder has changed from the current value
     *
     * @param string $newFolder The new folder to compare
     * @return bool True if different, false if same or if setting doesn't exist
     */
    public static function hasChanged($newFolder)
    {
        if (empty($newFolder)) {
            return false;
        }
        
        $currentFolder = self::getWorkingFolder();
        return $currentFolder && $currentFolder !== $newFolder;
    }
} 