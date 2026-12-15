<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LeaveDocumentController extends Controller
{
    /**
     * View or download an uploaded leave document securely.
     */
    public function show(Request $request, LeaveRequest $leaveRequest): Response
    {
        $user = $request->user();

        // 1. Authorisation: Only the leave owner or an admin / approver can access the document
        if (! $user || ($user->id !== $leaveRequest->user_id && ! $user->isAdmin())) {
            abort(403, 'Anda tidak mempunyai kebenaran untuk mengakses dokumen sokongan ini.');
        }

        // 2. Validate document record
        if (empty($leaveRequest->document_path)) {
            abort(404, 'Tiada dokumen sokongan dilampirkan bagi permohonan ini.');
        }

        // 3. Resolve physical file path across supported disks (public and private/local)
        $relativePath = $leaveRequest->document_path;
        $filePath = null;

        if (Storage::disk('public')->exists($relativePath)) {
            $filePath = Storage::disk('public')->path($relativePath);
        } elseif (Storage::disk('local')->exists($relativePath)) {
            $filePath = Storage::disk('local')->path($relativePath);
        } elseif (file_exists(storage_path('app/public/'.$relativePath))) {
            $filePath = storage_path('app/public/'.$relativePath);
        } elseif (file_exists(storage_path('app/private/'.$relativePath))) {
            $filePath = storage_path('app/private/'.$relativePath);
        }

        if (! $filePath || ! file_exists($filePath)) {
            abort(404, 'Fail dokumen sokongan tidak dijumpai pada sistem storan.');
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $safeFilename = 'dokumen-cuti-'.$leaveRequest->id.($extension ? '.'.$extension : '');

        $extMimeMap = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];

        $mimeType = $extMimeMap[$extension] ?? (mime_content_type($filePath) ?: 'application/octet-stream');
        $fileSize = filesize($filePath);

        $disposition = 'inline';
        if ($request->boolean('download')) {
            $disposition = 'attachment';
        } else {
            $inlineMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            if (! in_array(strtolower($mimeType), $inlineMimes)) {
                $disposition = 'attachment';
            }
        }

        return response()->stream(function () use ($filePath) {
            $stream = fopen($filePath, 'rb');
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition.'; filename="'.$safeFilename.'"',
            'Content-Length' => $fileSize,
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }
}
