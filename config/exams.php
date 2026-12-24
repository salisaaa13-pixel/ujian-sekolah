<?php

return [
    'max_questions_per_exam' => 200,
    'max_participants_per_exam' => 200,
    'max_csv_import_rows' => 500,
    'max_csv_import_bytes' => 2 * 1024 * 1024,
    'min_duration_minutes' => 5,
    'max_duration_minutes' => 240,
    'max_window_hours' => 7 * 24,
    'temp_password_ttl_hours' => 24,
    'session_lifetime_minutes' => 300,

    // Attachment limits (Rules R64-R66)
    'default_tenant_quota_bytes' => 10 * 1024 * 1024 * 1024, // 10 GiB
    'max_exam_material_bytes' => 1024 * 1024 * 1024, // 1 GiB
    'max_files_per_question' => 5,
    'max_bytes_per_question' => 100 * 1024 * 1024,
    'max_files_per_option' => 3,
    'max_bytes_per_option' => 100 * 1024 * 1024,
    'max_answer_files' => 5,
    'max_answer_file_bytes' => 100 * 1024 * 1024,
    'max_answer_total_bytes' => 100 * 1024 * 1024,
    'max_open_reservations_per_user' => 2,
    'reservation_ttl_minutes' => 30,
    'staged_ttl_hours' => 24,
    'disk_usage_reject_percent' => 85,
    'autosave_json_max_bytes' => 64 * 1024,
    'submit_json_max_bytes' => 10 * 1024 * 1024,
    'image_max_megapixels' => 16,

    // Antivirus (ClamAV local socket or clamdscan)
    'clamav_enabled' => env('CLAMAV_ENABLED', false),
    'clamav_socket' => env('CLAMAV_SOCKET', '/var/run/clamav/clamd.ctl'),
    'clamav_timeout_seconds' => (int) env('CLAMAV_TIMEOUT_SECONDS', 30),

    // Storage delivery (Nginx X-Accel-Redirect in production)
    'x_accel_redirect_enabled' => env('X_ACCEL_REDIRECT_ENABLED', false),
    'x_accel_internal_prefix' => env('X_ACCEL_INTERNAL_PREFIX', '/_private_attachments/'),
    'private_root' => env('EXAMS_PRIVATE_ROOT', storage_path('app/private')),

    // Scientific notation limits (Rules R78)
    'math_max_segments_per_field' => 20,
    'math_max_chars_per_segment' => 2000,
    'math_max_nesting_depth' => 32,

    // Categories & extensions (Rules R64)
    'attachment_categories' => [
        'image' => [
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_bytes' => 10 * 1024 * 1024,
            'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'inline' => true,
        ],
        'audio' => [
            'extensions' => ['mp3', 'm4a', 'wav', 'ogg'],
            'max_bytes' => 25 * 1024 * 1024,
            'mimes' => ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'application/ogg'],
            'inline' => true,
        ],
        'video' => [
            'extensions' => ['mp4', 'webm', 'mov'],
            'max_bytes' => 100 * 1024 * 1024,
            'mimes' => ['video/mp4', 'video/webm', 'video/quicktime'],
            'inline' => true,
        ],
        'document' => [
            'extensions' => ['pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv'],
            'max_bytes' => 20 * 1024 * 1024,
            'mimes' => [
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'application/vnd.oasis.opendocument.text',
                'application/vnd.oasis.opendocument.spreadsheet',
                'application/vnd.oasis.opendocument.presentation',
                'text/plain',
                'text/csv',
                'application/csv',
            ],
            'inline' => false,
        ],
        'archive' => [
            'extensions' => ['zip'],
            'max_bytes' => 50 * 1024 * 1024,
            'mimes' => ['application/zip', 'application/x-zip-compressed'],
            'inline' => false,
        ],
    ],
];
