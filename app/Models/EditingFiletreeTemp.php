<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EditingFiletreeTemp extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'editing_filetrees_temp';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'file_name',
        'file_path',
        'parent_id',
        'project_folder_id',
        'file_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'file_id' => 'integer',
    ];

    /**
     * Mark file_id as nullable
     *
     * @var array<int, string>
     */
    protected $attributes = [
        'file_id' => null,
    ];

    /**
     * Get the file associated with the node.
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    /**
     * Get the parent node.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(EditingFiletreeTemp::class, 'parent_id');
    }

    /**
     * Get the project folder.
     */
    public function projectFolder(): BelongsTo
    {
        return $this->belongsTo(ProjectFolder::class);
    }
} 