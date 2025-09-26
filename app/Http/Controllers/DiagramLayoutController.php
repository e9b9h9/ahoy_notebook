<?php

namespace App\Http\Controllers;

use App\Models\JsonLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DiagramLayoutController extends Controller
{
    /**
     * Get a diagram layout.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLayout(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page_id' => 'required|string',
                'name' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $pageId = $request->input('page_id');
            $name = $request->input('name', 'Default');

            $layout = JsonLayout::where('page_id', $pageId)
                ->where('name', $name)
                ->first();

            if (!$layout) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Layout not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'layout' => $layout->layout_data,
                    'layout_type' => $layout->layout_type,
                    'name' => $layout->name
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching diagram layout: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch diagram layout: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all layouts for a specific page.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLayouts(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $pageId = $request->input('page_id');
            $layouts = JsonLayout::getLayoutsForPage($pageId);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'layouts' => $layouts
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching diagram layouts: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch diagram layouts: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save or update a diagram layout.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveLayout(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page_id' => 'required|string',
                'name' => 'nullable|string',
                'layout_type' => 'nullable|string',
                'layout_data' => 'required|array',
            ]);

            if ($validator->fails()) {
                // Log all validation errors for debugging
                Log::error('Diagram layout validation failed', [
                    'errors' => $validator->errors()->toArray(),
                    'request_data' => $request->all()
                ]);
                
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                    'all_errors' => $validator->errors()->toArray()
                ], 422);
            }

            $pageId = $request->input('page_id');
            $name = $request->input('name', 'Default');
            $layoutType = $request->input('layout_type', 'default_table_node_layout');
            $layoutData = $request->input('layout_data');

            // Log the layout data being saved
            Log::info("Attempting to save layout for {$pageId}", [
                'name' => $name,
                'type' => $layoutType,
                'layout_data_type' => gettype($layoutData)
            ]);

            // Find existing layout or create a new one
            // Force update using updateOrInsert to avoid unique constraint issues
            $exists = JsonLayout::where('page_id', $pageId)
                ->where('name', $name)
                ->exists();
                
            if ($exists) {
                // Update existing layout
                JsonLayout::where('page_id', $pageId)
                    ->where('name', $name)
                    ->update([
                        'layout_type' => $layoutType,
                        'layout_data' => $layoutData,
                        'updated_at' => now()
                    ]);
                    
                $layout = JsonLayout::where('page_id', $pageId)
                    ->where('name', $name)
                    ->first();
            } else {
                // Create new layout
                $layout = new JsonLayout();
                $layout->page_id = $pageId;
                $layout->name = $name;
                $layout->layout_type = $layoutType;
                $layout->layout_data = $layoutData;
                $layout->save();
            }

            Log::info("Saved layout for {$pageId}", [
                'layout_id' => $layout->id,
                'name' => $name,
                'type' => $layoutType,
                'node_count' => count($layoutData['nodes'] ?? [])
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Layout saved successfully',
                'data' => [
                    'layout_id' => $layout->id,
                    'name' => $layout->name,
                    'layout_type' => $layout->layout_type
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error saving layout: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save layout: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Delete a diagram layout.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteLayout(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'layout_id' => 'required|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $layoutId = $request->input('layout_id');
            $layout = JsonLayout::find($layoutId);

            if (!$layout) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Layout not found'
                ], 404);
            }

            // Don't allow deleting the default layout (any layout named 'Default' and with a layout type starting with 'default')
            if ($layout->name === 'Default' && strpos($layout->layout_type, 'default') === 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete the default layout'
                ], 400);
            }

            $layout->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Layout deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting layout: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete layout: ' . $e->getMessage()
            ], 500);
        }
    }
} 