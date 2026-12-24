<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private AttachmentService $attachments) {}

    /**
     * POST /l/{slug}/attachments/reservations
     */
    public function reserve(Request $request)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attachment = $this->attachments->createReservation($tenant, $user, $request->all());

        return response()->json([
            'attachment' => $attachment->toPublicArray(),
            'reservation_expires_at' => $attachment->reservation_expires_at->toIso8601String(),
            'upload_url' => route('tenant.attachments.upload', ['slug' => $tenant->slug, 'attachment' => $attachment->id]),
        ], 201);
    }

    /**
     * POST /l/{slug}/attachments/{attachment}/upload
     */
    public function upload(Request $request, string $slug, string $attachmentId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attachment = Attachment::where('tenant_id', $tenant->id)->where('id', $attachmentId)->firstOrFail();
        $request->validate(['file' => ['required', 'file']]);

        $ready = $this->attachments->processUpload($tenant, $user, $attachment, $request->file('file'));

        return response()->json([
            'attachment' => $ready->toPublicArray(),
            'sha256' => $ready->sha256,
            'ready_at' => $ready->ready_at?->toIso8601String(),
        ]);
    }

    /**
     * GET /l/{slug}/attachments/{attachment}/status
     */
    public function status(Request $request, string $slug, string $attachmentId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attachment = Attachment::where('tenant_id', $tenant->id)->where('id', $attachmentId)->firstOrFail();

        $canRead = $attachment->uploaded_by_user_id === $user->id
            || Gate::forUser($user)->allows('read', $attachment);
        abort_unless($canRead, 404);

        return response()->json([
            'attachment' => $attachment->toPublicArray(),
            'failure_code' => $attachment->failure_code,
        ]);
    }

    /**
     * DELETE /l/{slug}/attachments/{attachment}/reservation
     */
    public function cancelReservation(Request $request, string $slug, string $attachmentId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attachment = Attachment::where('tenant_id', $tenant->id)->where('id', $attachmentId)->firstOrFail();
        $this->attachments->cancelReservation($tenant, $user, $attachment);

        return response()->json(['ok' => true]);
    }

    /**
     * GET/HEAD /l/{slug}/attachments/{attachment}/content
     * Private streaming with HTTP Range (206/416) or Nginx X-Accel-Redirect (Rules R71).
     */
    public function content(Request $request, string $slug, string $attachmentId): Response
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attachment = Attachment::where('tenant_id', $tenant->id)->where('id', $attachmentId)->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('read', $attachment), 404);

        $absPath = $this->attachments->absolutePath($attachment);
        abort_unless(is_file($absPath), 404);

        $catConfig = config("exams.attachment_categories.{$attachment->category}");
        $disposition = ! empty($catConfig['inline']) ? 'inline' : 'attachment';
        $safeName = str_replace(['"', "\r", "\n"], '_', $attachment->original_name);
        $mime = $attachment->detected_mime ?: 'application/octet-stream';

        $commonHeaders = [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Accept-Ranges' => 'bytes',
        ];

        // Production Nginx X-Accel-Redirect
        if (config('exams.x_accel_redirect_enabled', false)) {
            $prefix = rtrim((string) config('exams.x_accel_internal_prefix', '/_private_attachments/'), '/') . '/';
            $commonHeaders['X-Accel-Redirect'] = $prefix . ltrim((string) $attachment->storage_path, '/');

            return response('', 200, $commonHeaders);
        }

        // PHP streaming fallback supporting Range (206 / 416) without loading whole file into RAM
        $fileSize = (int) filesize($absPath);
        $rangeHeader = $request->header('Range');

        if (! $rangeHeader) {
            $commonHeaders['Content-Length'] = (string) $fileSize;
            if ($request->isMethod('HEAD')) {
                return response('', 200, $commonHeaders);
            }

            return new StreamedResponse(function () use ($absPath) {
                $fp = fopen($absPath, 'rb');
                while ($fp && ! feof($fp)) {
                    echo fread($fp, 8192);
                    flush();
                }
                if ($fp) {
                    fclose($fp);
                }
            }, 200, $commonHeaders);
        }

        if (! preg_match('/^bytes=(\d*)-(\d*)$/', trim($rangeHeader), $matches)) {
            return response('', 416, array_merge($commonHeaders, ['Content-Range' => "bytes */{$fileSize}"]));
        }

        $start = $matches[1] !== '' ? (int) $matches[1] : 0;
        $end = $matches[2] !== '' ? (int) $matches[2] : ($fileSize - 1);
        if ($matches[1] === '' && $matches[2] !== '') {
            $start = max(0, $fileSize - (int) $matches[2]);
            $end = $fileSize - 1;
        }
        if ($start > $end || $start >= $fileSize || $end >= $fileSize) {
            return response('', 416, array_merge($commonHeaders, ['Content-Range' => "bytes */{$fileSize}"]));
        }

        $length = $end - $start + 1;
        $commonHeaders['Content-Length'] = (string) $length;
        $commonHeaders['Content-Range'] = "bytes {$start}-{$end}/{$fileSize}";

        if ($request->isMethod('HEAD')) {
            return response('', 206, $commonHeaders);
        }

        return new StreamedResponse(function () use ($absPath, $start, $length) {
            $fp = fopen($absPath, 'rb');
            if (! $fp) {
                return;
            }
            fseek($fp, $start);
            $remaining = $length;
            while ($remaining > 0 && ! feof($fp)) {
                $chunk = fread($fp, min(8192, $remaining));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                flush();
                $remaining -= strlen($chunk);
            }
            fclose($fp);
        }, 206, $commonHeaders);
    }
}
