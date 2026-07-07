<?php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core_course\hook\after_form_definition::class,
        'callback' => \local_ipacsi\hook_callbacks::class . '::after_form_definition',
        'priority' => 0,
    ],
    [
        'hook' => \core_course\hook\after_form_definition_after_data::class,
        'callback' => \local_ipacsi\hook_callbacks::class . '::after_form_definition_after_data',
        'priority' => 0,
    ],
    [
        'hook' => \core_course\hook\after_form_validation::class,
        'callback' => \local_ipacsi\hook_callbacks::class . '::after_form_validation',
        'priority' => 0,
    ],
    [
        'hook' => \core_course\hook\after_form_submission::class,
        'callback' => \local_ipacsi\hook_callbacks::class . '::after_form_submission',
        'priority' => 0,
    ],
];
