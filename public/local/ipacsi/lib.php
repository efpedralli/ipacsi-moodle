<?php
defined('MOODLE_INTERNAL') || die();

function local_ipacsi_extend_assign_mod_form($mform, $courseid, $assignid = 0) {
    global $DB;

    $mform->addElement('header', 'ipacsi_settings', 'Configurações IPACSI');

    $modes = [
        'all_teachers' => 'Todos os professores',
        'creator' => 'Quem criou a tarefa',
        'orientation' => 'Professor orientador do aluno',
        'manual' => 'Professores selecionados',
    ];

    $teachers = [];
    if ($courseid) {
        $context = context_course::instance($courseid);
        $users = get_enrolled_users($context, '', 0, 'u.id, u.firstname, u.lastname, u.email');

        foreach ($users as $user) {
            if (has_capability('mod/assign:grade', $context, $user)) {
                $teachers[(int)$user->id] = fullname($user) . ' (' . $user->email . ')';
            }
        }
    }

    $currentmode = 'all_teachers';
    $selectedteachers = [];

    if ($assignid) {
        $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

        if ($rule) {
            $currentmode = $rule->recipientmode;

            $selectedteachers = $DB->get_fieldset_select(
                'local_ipacsi_assign_recips',
                'teacherid',
                'ruleid = :ruleid',
                ['ruleid' => $rule->id]
            );
        }
    }

    $mform->addElement('select', 'ipacsi_recipientmode', 'Quem recebe e-mail?', $modes);
    $mform->setType('ipacsi_recipientmode', PARAM_ALPHAEXT);
    $mform->setDefault('ipacsi_recipientmode', $currentmode);

    $mform->addElement('autocomplete', 'ipacsi_manualteachers', 'Professores selecionados', $teachers, [
        'multiple' => true,
        'noselectionstring' => 'Digite para buscar professores',
    ]);
    $mform->setType('ipacsi_manualteachers', PARAM_RAW);
    $mform->setDefault('ipacsi_manualteachers', array_map('intval', $selectedteachers));
    $mform->hideIf('ipacsi_manualteachers', 'ipacsi_recipientmode', 'neq', 'manual');
}

function local_ipacsi_save_assign_rule_from_form($data, $assignid) {
    global $DB, $USER;

    if (empty($assignid) || empty($data->course)) {
        return;
    }

    $courseid = (int)$data->course;

    $mode = optional_param('ipacsi_recipientmode', 'all_teachers', PARAM_ALPHAEXT);
    $manualteachers = optional_param_array('ipacsi_manualteachers', [], PARAM_INT);

    $validmodes = ['all_teachers', 'creator', 'orientation', 'manual'];
    if (!in_array($mode, $validmodes, true)) {
        $mode = 'all_teachers';
    }

    $now = time();

    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

    if ($rule) {
        $rule->courseid = $courseid;
        $rule->recipientmode = $mode;
        $rule->timemodified = $now;
        $DB->update_record('local_ipacsi_assign_rules', $rule);
        $ruleid = $rule->id;
    } else {
        $ruleid = $DB->insert_record('local_ipacsi_assign_rules', (object)[
            'assignid' => $assignid,
            'courseid' => $courseid,
            'recipientmode' => $mode,
            'createdby' => $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    $DB->delete_records('local_ipacsi_assign_recips', ['ruleid' => $ruleid]);

    if ($mode === 'manual' && !empty($manualteachers)) {
        foreach ($manualteachers as $teacherid) {
            $DB->insert_record('local_ipacsi_assign_recips', (object)[
                'ruleid' => $ruleid,
                'teacherid' => (int)$teacherid,
            ]);
        }
    }
}

/**
 * Resolve notification recipients for an assignment submission using IPACSI rules.
 *
 * @param assign $assign Assignment instance.
 * @param stdClass $submission Submission record.
 * @param array $defaultgraders Users from assign::get_notifiable_users(), keyed by id.
 * @return array Users to notify, keyed by id.
 */
function local_ipacsi_get_assign_notification_recipients(assign $assign, stdClass $submission, array $defaultgraders): array {
    global $DB, $USER;

    $instance = $assign->get_instance();
    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => (int)$instance->id]);
    if (!$rule) {
        return $defaultgraders;
    }

    if ($rule->recipientmode === 'all_teachers') {
        return $defaultgraders;
    }

    $candidateids = [];

    switch ($rule->recipientmode) {
        case 'creator':
            if (!empty($rule->createdby)) {
                $candidateids[] = (int)$rule->createdby;
            }
            break;

        case 'manual':
            $candidateids = array_map('intval', $DB->get_fieldset_select(
                'local_ipacsi_assign_recips',
                'teacherid',
                'ruleid = :ruleid',
                ['ruleid' => $rule->id]
            ));
            break;

        case 'orientation':
            $studentid = (int)($submission->userid ?? 0);
            if (!$studentid) {
                $studentid = (int)$USER->id;
            }
            if ($studentid > 0) {
                $orientation = $DB->get_record('local_ipacsi_orientation', [
                    'courseid' => (int)$instance->course,
                    'studentid' => $studentid,
                    'active' => 1,
                ]);
                if ($orientation) {
                    $candidateids[] = (int)$orientation->teacherid;
                }
            }
            break;
    }

    $recipients = local_ipacsi_get_active_users_by_ids($candidateids);
    if (empty($recipients)) {
        return $defaultgraders;
    }

    return $recipients;
}

/**
 * Load active (non-deleted, non-suspended) users for the given ids.
 *
 * @param int[] $userids
 * @return array<int, stdClass> Users keyed by id.
 */
function local_ipacsi_get_active_users_by_ids(array $userids): array {
    global $DB;

    $userids = array_values(array_unique(array_filter(array_map('intval', $userids))));
    if (empty($userids)) {
        return [];
    }

    [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
    $users = $DB->get_records_select(
        'user',
        "id $insql AND deleted = 0 AND suspended = 0",
        $params
    );

    return $users ?: [];
}