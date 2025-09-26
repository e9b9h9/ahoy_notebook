<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiagramLayout extends Model
{
    use HasFactory;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'page_id',
        'name',
        'layout_type',
        'layout_data',
    ];
    
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'layout_data' => 'array',
        'updated_at' => 'datetime',
        'created_at' => 'datetime',
    ];
    
    /**
     * Get the default layout for a page.
     *
     * @param string $pageId
     * @return static|null
     */
    public static function getDefaultLayout(string $pageId): ?self
    {
        return self::where('page_id', $pageId)
            ->where('name', 'Default')
            ->first();
    }
    
    /**
     * Get all layouts for a specific page.
     *
     * @param string $pageId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getLayoutsForPage(string $pageId)
    {
        return self::where('page_id', $pageId)
            ->orderBy('name')
            ->get();
    }
} 