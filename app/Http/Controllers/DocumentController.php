<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentFile;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * DOCUMENT DETAILS + PREVIEW PAGE SHOW
     */
    public function show($id)
    {
        $document = Document::with('files')->findOrFail($id);

        $type = request('type');
        $fileId = request('file_id');

        // Additional file selected
        if ($type == 'additional' && $fileId) {

            $file = DocumentFile::where('document_id', $id)
                                ->where('id', $fileId)
                                ->firstOrFail();
              
            $price = $file->price ;
            $filePath = $file->file_path;

           

        } else {
            // Primary file
            $price = $document->price;
            $filePath = $document->file_path;
        }

        // Convert file to preview Data URI for iframe loading
        $previewDataUri = null;

        if ($filePath && Storage::disk('private')->exists($filePath)) {
            $mime = Storage::disk('private')->mimeType($filePath);
            $fileContent = Storage::disk('private')->get($filePath);
            $base64 = base64_encode($fileContent);
            $previewDataUri = "data:$mime;base64,$base64";
        }

        return view('documents.preview', compact('document', 'price', 'filePath', 'previewDataUri'));
    }



    /**
     * DIRECT PDF/IMAGE VIEW (INLINE PREVIEW)
     */
    public function preview($id)
    {
        $document = Document::findOrFail($id);

        $filePath = $document->file_path;

        if (!Storage::disk('private')->exists($filePath)) {
            abort(404, 'File not found.');
        }

        $mimeType = Storage::disk('private')->mimeType($filePath);
        $absolutePath = storage_path('app/private/' . $filePath);

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"',
        ]);
    }
}
