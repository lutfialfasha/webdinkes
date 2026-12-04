<?php

/*
 * These status codes and labels are temporary prototype assumptions. The
 * Business Rules Decision Register still marks the application workflow as
 * pending approval, so this configuration is not a final business policy.
 */
return [
    /*
     * Upload limits are operational safeguards, not business requirements.
     * Keep them at or below the active PHP upload_max_filesize/post_max_size
     * and adjust through environment configuration for each deployment.
     */
    'uploads' => [
        'max_file_size_kilobytes' => (int) env('APPLICATION_UPLOAD_MAX_FILE_KILOBYTES', 2048),
        'max_total_size_kilobytes' => (int) env('APPLICATION_UPLOAD_MAX_TOTAL_KILOBYTES', 7168),
    ],

    'codes' => [
        'pending' => 'pending',
        'accepted' => 'accepted',
        'rejected' => 'rejected',
    ],

    'labels' => [
        'pending' => 'Menunggu Verifikasi',
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
    ],

    'decision_codes' => ['accepted', 'rejected'],
];
