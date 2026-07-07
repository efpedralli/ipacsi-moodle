<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\course_module_created',
        'callback' => '\local_ipacsi\observer::course_module_saved',
    ],
    [
        'eventname' => '\core\event\course_module_updated',
        'callback' => '\local_ipacsi\observer::course_module_saved',
    ],
    [
        'eventname' => '\mod_assign\event\submission_graded',
        'callback' => '\local_ipacsi\observer::submission_graded',
    ],
];