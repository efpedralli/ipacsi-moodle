<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');

require_login();
require_sesskey();

if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$action = required_param('action', PARAM_ALPHANUMEXT);
$payloadraw = file_get_contents('php://input');
$payload = json_decode($payloadraw, true);
if (!is_array($payload)) {
    $payload = [];
}

@header('Content-Type: application/json; charset=utf-8');

/**
 * Return JSON and finish script.
 *
 * @param array $data
 * @return never
 */
function local_videoprogress_respond(array $data): never {
    echo json_encode($data);
    die();
}

/**
 * Remove URL fragment and trim.
 *
 * @param string $url
 * @return string
 */
function local_videoprogress_normalize_url(string $url): string {
    $url = trim($url);
    $hashpos = strpos($url, '#');
    if ($hashpos !== false) {
        $url = substr($url, 0, $hashpos);
    }
    return $url;
}

/**
 * Normalizes source list from payload.
 *
 * @param mixed $sources
 * @return array
 */
function local_videoprogress_normalize_sources(mixed $sources): array {
    if (!is_array($sources)) {
        return [];
    }

    $result = [];
    foreach ($sources as $source) {
        if (!is_string($source)) {
            continue;
        }
        $url = local_videoprogress_normalize_url($source);
        if ($url === '') {
            continue;
        }
        $result[] = $url;
    }
    return array_values(array_unique($result));
}

global $DB, $USER;

try {
    if ($action === 'get_page_progress') {
        $pageurl = local_videoprogress_normalize_url((string)($payload['pageurl'] ?? ''));
        if ($pageurl === '') {
            local_videoprogress_respond([
                'ok' => false,
                'error' => 'missing_pageurl',
            ]);
        }

        $sources = local_videoprogress_normalize_sources($payload['sources'] ?? []);
        if (!$sources) {
            local_videoprogress_respond([
                'ok' => true,
                'items' => [],
            ]);
        }

        $pagehash = sha1($pageurl);
        $records = $DB->get_records('local_videoprogress', [
            'userid' => $USER->id,
            'pagehash' => $pagehash,
        ]);

        $allowed = [];
        foreach ($sources as $sourceurl) {
            $allowed[sha1($sourceurl)] = true;
        }

        $items = [];
        foreach ($records as $record) {
            if (!isset($allowed[$record->sourcehash])) {
                continue;
            }
            $items[$record->sourceurl] = [
                'currenttime' => (float)$record->currenttime,
                'duration' => (float)$record->duration,
                'percent' => (float)$record->percent,
                'completed' => !empty($record->completed),
                'timemodified' => (int)$record->timemodified,
            ];
        }

        local_videoprogress_respond([
            'ok' => true,
            'items' => $items,
        ]);
    }

    if ($action === 'save_progress') {
        $pageurl = local_videoprogress_normalize_url((string)($payload['pageurl'] ?? ''));
        $sourceurl = local_videoprogress_normalize_url((string)($payload['sourceurl'] ?? ''));
        if ($pageurl === '' || $sourceurl === '') {
            local_videoprogress_respond([
                'ok' => false,
                'error' => 'missing_url',
            ]);
        }

        $currenttime = max(0.0, (float)($payload['currenttime'] ?? 0.0));
        $duration = max(0.0, (float)($payload['duration'] ?? 0.0));
        $completed = !empty($payload['completed']) ? 1 : 0;

        if ($duration > 0) {
            $currenttime = min($currenttime, $duration);
        }

        $percent = 0.0;
        if ($duration > 0.0) {
            $percent = min(100.0, ($currenttime / $duration) * 100.0);
        }
        if ($completed || $percent >= 95.0) {
            $completed = 1;
        }

        $courseid = max(0, (int)($payload['courseid'] ?? 0));
        $cmid = max(0, (int)($payload['cmid'] ?? 0));

        $pagehash = sha1($pageurl);
        $sourcehash = sha1($sourceurl);
        $now = time();

        $existing = $DB->get_record('local_videoprogress', [
            'userid' => $USER->id,
            'pagehash' => $pagehash,
            'sourcehash' => $sourcehash,
        ]);

        if ($existing) {
            $existing->pageurl = $pageurl;
            $existing->sourceurl = $sourceurl;
            $existing->currenttime = $currenttime;
            $existing->duration = $duration;
            $existing->percent = $percent;
            $existing->completed = ($existing->completed || $completed) ? 1 : 0;
            $existing->timemodified = $now;
            if ($courseid > 0) {
                $existing->courseid = $courseid;
            }
            if ($cmid > 0) {
                $existing->cmid = $cmid;
            }
            $DB->update_record('local_videoprogress', $existing);
        } else {
            $record = (object)[
                'userid' => $USER->id,
                'courseid' => $courseid,
                'cmid' => $cmid,
                'pagehash' => $pagehash,
                'sourcehash' => $sourcehash,
                'pageurl' => $pageurl,
                'sourceurl' => $sourceurl,
                'currenttime' => $currenttime,
                'duration' => $duration,
                'percent' => $percent,
                'completed' => $completed,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $DB->insert_record('local_videoprogress', $record);
        }

        local_videoprogress_respond([
            'ok' => true,
            'completed' => (bool)$completed,
            'percent' => $percent,
        ]);
    }

    local_videoprogress_respond([
        'ok' => false,
        'error' => 'unknown_action',
    ]);
} catch (Throwable $e) {
    local_videoprogress_respond([
        'ok' => false,
        'error' => 'exception',
        'message' => $e->getMessage(),
    ]);
}
