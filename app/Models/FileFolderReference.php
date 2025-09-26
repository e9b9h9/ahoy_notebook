<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FileFolderReference extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'path',
        'name',
        'description',
        'editing',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'editing' => 'boolean',
    ];
    
    /**
     * Get the project folder name from the path.
     *
     * @return string|null
     */
    public function getProjectFolderNameAttribute()
    {
        // Extract the project folder name from the path
        // Assuming path format is: C:\Users\emmah\Herd\{project_folder}\...
        $pathParts = explode('\\', $this->path);
        
        // Check if we have enough parts to determine the project folder
        if (count($pathParts) >= 5) {
            return $pathParts[4]; // Index 4 should be the project folder name
        }
        
        return null;
    }
    
    /**
     * Determine if this reference is a file or folder.
     *
     * @return bool True if it's a file, false if it's a directory
     */
    public function getIsFileAttribute()
    {
        // Check if the path exists and is a file
        return file_exists($this->path) && is_file($this->path);
    }
} 