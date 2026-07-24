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
    [
        'eventname' => '\mod_forum\event\discussion_created',
        'callback' => '\local_ipacsi\observer::forum_discussion_created',
    ],
    [
        'eventname' => '\mod_forum\event\post_created',
        'callback' => '\local_ipacsi\observer::forum_post_created',
    ],
];