<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FullFiletree extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'filetree',
        'project_folder_id',
        'tree_type',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'filetree' => 'array',
    ];

    /**
     * Get the project folder that owns the file tree.
     */
    public function projectFolder()
    {
        return $this->belongsTo(ProjectFolder::class);
    }
} 