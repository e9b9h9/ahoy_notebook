<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CodelineUploadController extends Controller
{
    /**
     * Handle file uploads for the codeline editor
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(Request $request)
    {
        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'files' => 'required',
            'files.*' => 'file|mimes:csv,txt,json,xml|max:10240', // 10MB max per file
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $uploadedFiles = [];
        $failedFiles = [];

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                try {
                    // Generate a unique filename to prevent overwriting
                    $originalName = $file->getClientOriginalName();
                    $extension = $file->getClientOriginalExtension();
                    $filename = pathinfo($originalName, PATHINFO_FILENAME);
                    $uniqueName = $filename . '_' . Str::random(8) . '.' . $extension;

                    // Store the file in a 'codeline' directory within the storage
                    $path = $file->storeAs('codeline', $uniqueName, 'public');

                    // Add the file details to our response
                    $uploadedFiles[] = [
                        'original_name' => $originalName,
                        'stored_name' => $uniqueName,
                        'path' => $path,
                        'size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'url' => Storage::url($path),
                    ];
                } catch (\Exception $e) {
                    // Log the error
                    \Log::error('File upload error: ' . $e->getMessage());

                    // Add to failed files list
                    $failedFiles[] = [
                        'name' => $file->getClientOriginalName(),
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        // Return appropriate response
        if (count($uploadedFiles) > 0) {
            return response()->json([
                'success' => true,
                'message' => count($failedFiles) > 0 
                    ? 'Some files were uploaded successfully, but ' . count($failedFiles) . ' files failed.' 
                    : 'All files uploaded successfully.',
                'data' => [
                    'uploaded_files' => $uploadedFiles,
                    'failed_files' => $failedFiles,
                ],
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No files were uploaded successfully.',
                'data' => [
                    'failed_files' => $failedFiles,
                ],
            ], 500);
        }
    }
} 