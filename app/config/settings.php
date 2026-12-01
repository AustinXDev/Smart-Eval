<?php

/**
 * Settings that a super admin can change in Settings > Evaluation / Security.
 *
 * Every default is the value the app used before the Settings page existed,
 * so nothing changes until someone saves. Values are stored in the `settings`
 * table and read with App\Services\Settings\Settings::get('key').
 *
 * type: int    (min, max, unit)
 *       labels (count, max_length): fixed-size list of short texts
 *       starters (max_items): list of ['label' => ..., 'text' => ...]
 */
return [

    /* ---------------- Evaluation ---------------- */

    'evaluation.rating_labels' => [
        'section' => 'evaluation', 'type' => 'labels', 'count' => 5, 'max_length' => 30,
        'default' => ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'],
        'label'   => 'Rating scale labels',
        'help'    => 'Words shown under each emote on the student evaluation form, from 1 (lowest) to 5 (highest).',
    ],
    'evaluation.comment_min' => [
        'section' => 'evaluation', 'type' => 'int', 'min' => 1, 'max' => 200, 'unit' => 'characters',
        'default' => 10,
        'label'   => 'Minimum comment length',
        'help'    => 'Students must write at least this many characters for each teacher.',
    ],
    'evaluation.comment_max' => [
        'section' => 'evaluation', 'type' => 'int', 'min' => 50, 'max' => 2000, 'unit' => 'characters',
        'default' => 500,
        'label'   => 'Maximum comment length',
        'help'    => 'Longest comment a student can submit.',
    ],
    'evaluation.starters' => [
        'section' => 'evaluation', 'type' => 'starters', 'max_items' => 6, 'label_length' => 30, 'text_length' => 200,
        'default' => [
            ['label' => 'Clear explanations',        'text' => 'Explains complex topics clearly and provides helpful examples during class.'],
            ['label' => 'Supportive & approachable', 'text' => 'Very approachable, patient, and responsive when students need guidance.'],
            ['label' => 'Organized & fair',          'text' => 'Well-organized lessons and fair grading criteria throughout the semester.'],
        ],
        'label'   => 'Comment quick starters',
        'help'    => 'Chips above the comment box. Picking one fills the comment with its text.',
    ],

    /* ---------------- Security: sign-in ---------------- */

    'security.admin_login_max_attempts' => [
        'section' => 'security', 'group' => 'Administrator sign-in', 'type' => 'int', 'min' => 3, 'max' => 10, 'unit' => 'attempts',
        'default' => 3,
        'label'   => 'Failed sign-ins before lockout',
        'help'    => 'Wrong passwords allowed per username and network before sign-in is paused.',
    ],
    'security.admin_login_lock_minutes' => [
        'section' => 'security', 'group' => 'Administrator sign-in', 'type' => 'int', 'min' => 1, 'max' => 120, 'unit' => 'minutes',
        'default' => 1,
        'label'   => 'Lockout duration',
        'help'    => 'How long sign-in stays paused after too many failed attempts.',
    ],
    'security.admin_otp_minutes' => [
        'section' => 'security', 'group' => 'Administrator sign-in', 'type' => 'int', 'min' => 1, 'max' => 15, 'unit' => 'minutes',
        'default' => 5,
        'label'   => 'Verification code expiry',
        'help'    => 'How long the emailed sign-in code stays valid.',
    ],
    'security.admin_otp_max_attempts' => [
        'section' => 'security', 'group' => 'Administrator sign-in', 'type' => 'int', 'min' => 3, 'max' => 10, 'unit' => 'attempts',
        'default' => 5,
        'label'   => 'Wrong codes allowed',
        'help'    => 'Incorrect verification codes allowed before a new code is needed.',
    ],

    'security.student_otp_minutes' => [
        'section' => 'security', 'group' => 'Student sign-in', 'type' => 'int', 'min' => 1, 'max' => 15, 'unit' => 'minutes',
        'default' => 5,
        'label'   => 'Verification code expiry',
        'help'    => 'How long the emailed sign-in code stays valid.',
    ],
    'security.student_otp_max_attempts' => [
        'section' => 'security', 'group' => 'Student sign-in', 'type' => 'int', 'min' => 3, 'max' => 10, 'unit' => 'attempts',
        'default' => 5,
        'label'   => 'Wrong codes allowed',
        'help'    => 'Incorrect verification codes allowed before a new code is needed.',
    ],

    /* ---------------- Security: sessions & devices ---------------- */

    'security.admin_idle_minutes' => [
        'section' => 'security', 'group' => 'Sessions', 'type' => 'int', 'min' => 1, 'max' => 60, 'unit' => 'minutes',
        'default' => 2,
        'label'   => 'Administrator auto-logout',
        'help'    => 'Inactivity before administrators are warned and signed out (30-second warning).',
    ],
    'security.student_idle_minutes' => [
        'section' => 'security', 'group' => 'Sessions', 'type' => 'int', 'min' => 1, 'max' => 60, 'unit' => 'minutes',
        'default' => 2,
        'label'   => 'Student auto-logout',
        'help'    => 'Inactivity before students are warned and signed out (30-second warning).',
    ],

    'security.admin_trust_days' => [
        'section' => 'security', 'group' => 'Trusted devices', 'type' => 'int', 'min' => 1, 'max' => 90, 'unit' => 'days',
        'default' => 7,
        'label'   => 'Administrator trusted-device duration',
        'help'    => 'How long a remembered browser skips the verification code. Applies to newly trusted devices.',
    ],
    'security.admin_max_devices' => [
        'section' => 'security', 'group' => 'Trusted devices', 'type' => 'int', 'min' => 1, 'max' => 10, 'unit' => 'devices',
        'default' => 2,
        'label'   => 'Trusted devices per administrator',
        'help'    => 'Trusting another device removes the oldest one.',
    ],
    'security.student_trust_days' => [
        'section' => 'security', 'group' => 'Trusted devices', 'type' => 'int', 'min' => 1, 'max' => 365, 'unit' => 'days',
        'default' => 365,
        'label'   => 'Student trusted-device duration',
        'help'    => 'How long a remembered browser skips the verification code. Applies to newly trusted devices.',
    ],
    'security.student_max_devices' => [
        'section' => 'security', 'group' => 'Trusted devices', 'type' => 'int', 'min' => 1, 'max' => 10, 'unit' => 'devices',
        'default' => 3,
        'label'   => 'Trusted devices per student',
        'help'    => 'Trusting another device removes the oldest one.',
    ],

    /* ---------------- Security: Account Management PIN ---------------- */

    'security.pin_max_attempts' => [
        'section' => 'security', 'group' => 'Account Management PIN', 'type' => 'int', 'min' => 3, 'max' => 10, 'unit' => 'attempts',
        'default' => 5,
        'label'   => 'Wrong PINs before lockout',
        'help'    => 'Counted per super admin; a correct PIN resets the count.',
    ],
    'security.pin_lock_minutes' => [
        'section' => 'security', 'group' => 'Account Management PIN', 'type' => 'int', 'min' => 1, 'max' => 120, 'unit' => 'minutes',
        'default' => 15,
        'label'   => 'PIN lockout duration',
        'help'    => 'How long Account Management stays locked after too many wrong PINs.',
    ],
    'security.pin_unlock_minutes' => [
        'section' => 'security', 'group' => 'Account Management PIN', 'type' => 'int', 'min' => 1, 'max' => 60, 'unit' => 'minutes',
        'default' => 15,
        'label'   => 'Stay unlocked for',
        'help'    => 'Account Management stays open this long after the last action, then asks for the PIN again.',
    ],
];
