<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Serve enrollment application documents.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_ipacsi_pluginfile(
    $course,
    $cm,
    context $context,
    string $filearea,
    array $args,
    bool $forcedownload,
    array $options = []
) {
    global $DB;

    if ($context->contextlevel !== CONTEXT_SYSTEM) {
        return false;
    }

    if ($filearea !== 'applicationdocs') {
        return false;
    }

    require_login();
    if (!has_capability('local/ipacsi:manage', context_system::instance())) {
        return false;
    }

    $itemid = (int) array_shift($args);
    if (!$itemid || !$DB->record_exists('local_ipacsi_applications', ['id' => $itemid])) {
        return false;
    }

    $relativepath = implode('/', $args);
    $fullpath = '/' . $context->id . '/local_ipacsi/applicationdocs/' . $itemid . '/' . $relativepath;

    $fs = get_file_storage();
    if (!$file = $fs->get_file_by_hash(sha1($fullpath)) || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}
