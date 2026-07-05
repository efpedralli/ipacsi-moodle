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
    $currentsubmissionmode = 'individual';
    $selectedteachers = [];

    if ($assignid) {
        $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

        if ($rule) {
            $currentmode = $rule->recipientmode;
            $currentsubmissionmode = $rule->submissionmode ?? 'individual';

            $selectedteachers = $DB->get_fieldset_select(
                'local_ipacsi_assign_recips',
                'teacherid',
                'ruleid = :ruleid',
                ['ruleid' => $rule->id]
            );
        }
    }

    $submissionmodes = [
        'individual' => 'Entrega individual',
        'group' => 'Entrega em grupo',
    ];

    $mform->addElement('select', 'ipacsi_submissionmode', 'Tipo de entrega IPACSI', $submissionmodes);
    $mform->setType('ipacsi_submissionmode', PARAM_ALPHAEXT);
    $mform->setDefault('ipacsi_submissionmode', $currentsubmissionmode);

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

/**
 * Extend the assignment submission form with IPACSI team fields when configured.
 *
 * @param MoodleQuickForm $mform Form instance.
 * @param assign $assign Assignment instance.
 * @param int $userid Submitting student id.
 */
function local_ipacsi_extend_assign_submission_form($mform, assign $assign, int $userid): void {
    global $DB;

    $assignid = (int)$assign->get_instance()->id;
    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

    if (!$rule || ($rule->submissionmode ?? 'individual') !== 'group') {
        return;
    }

    $students = [];
    $context = $assign->get_context();
    $users = get_enrolled_users($context, 'mod/assign:submit', 0, 'u.id, u.firstname, u.lastname, u.email');

    foreach ($users as $user) {
        if ((int)$user->id === (int)$userid) {
            continue;
        }
        $students[(int)$user->id] = fullname($user) . ' (' . $user->email . ')';
    }

    $mform->addElement('header', 'ipacsi_team', 'Grupo IPACSI');
    $mform->addElement('autocomplete', 'ipacsi_teammembers', 'Participantes do grupo', $students, [
        'multiple' => true,
        'noselectionstring' => 'Digite para buscar alunos',
    ]);
    $mform->setType('ipacsi_teammembers', PARAM_RAW);
}

/**
 * Persist IPACSI team members for a group-mode assignment submission.
 *
 * @param assign $assign Assignment instance.
 * @param stdClass $submission Saved assign_submission record.
 * @param int $userid Submitting student id.
 */
function local_ipacsi_save_team_submission(assign $assign, stdClass $submission, int $userid): void {
    global $DB;

    $assignid = (int)$assign->get_instance()->id;
    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

    if (!$rule || ($rule->submissionmode ?? 'individual') !== 'group') {
        return;
    }

    if (empty($submission->id)) {
        return;
    }

    $memberids = optional_param_array('ipacsi_teammembers', [], PARAM_INT);
    $memberids[] = $userid;
    $memberids = array_values(array_unique(array_filter(array_map('intval', $memberids))));

    $context = $assign->get_context();
    $validmembers = [];
    foreach ($memberids as $memberid) {
        if ($memberid <= 0) {
            continue;
        }
        if (is_enrolled($context, $memberid) && has_capability('mod/assign:submit', $context, $memberid)) {
            $validmembers[] = $memberid;
        }
    }
    $validmembers = array_values(array_unique($validmembers));

    if (empty($validmembers)) {
        return;
    }

    $now = time();
    $submissionid = (int)$submission->id;

    $transaction = $DB->start_delegated_transaction();

    try {
        $teamsubmission = $DB->get_record('local_ipacsi_team_submission', ['submissionid' => $submissionid]);

        if ($teamsubmission) {
            $teamsubmission->assignid = $assignid;
            $teamsubmission->submittedby = $userid;
            $teamsubmission->timemodified = $now;
            $DB->update_record('local_ipacsi_team_submission', $teamsubmission);
            $teamsubmissionid = (int)$teamsubmission->id;
        } else {
            $teamsubmissionid = $DB->insert_record('local_ipacsi_team_submission', (object)[
                'assignid' => $assignid,
                'submissionid' => $submissionid,
                'submittedby' => $userid,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        $DB->delete_records('local_ipacsi_team_members', ['teamsubmissionid' => $teamsubmissionid]);

        foreach ($validmembers as $memberid) {
            $DB->insert_record('local_ipacsi_team_members', (object)[
                'teamsubmissionid' => $teamsubmissionid,
                'userid' => $memberid,
            ]);
        }

        $transaction->allow_commit();
    } catch (Exception $e) {
        $transaction->rollback($e);
        throw $e;
    }

    error_log('local_ipacsi: save_team_submission assignid=' . $assignid
        . ' submissionid=' . $submissionid
        . ' submittedby=' . $userid
        . ' members=' . implode(',', $validmembers));
}

/**
 * Render IPACSI team members for graders viewing a student submission.
 *
 * @param assign $assign Assignment instance.
 * @param int $userid Student being viewed.
 * @return string Safe HTML, or empty string when nothing to show.
 */
function local_ipacsi_render_team_submission_info(assign $assign, int $userid): string {
    global $DB;

    $context = $assign->get_context();
    if (!has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades'], $context)) {
        return '';
    }

    $assignid = (int)$assign->get_instance()->id;
    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

    if (!$rule || ($rule->submissionmode ?? 'individual') !== 'group') {
        return '';
    }

    $teamsubmission = $DB->get_record_sql(
        "SELECT ts.*
           FROM {local_ipacsi_team_submission} ts
           JOIN {local_ipacsi_team_members} tm ON tm.teamsubmissionid = ts.id
          WHERE ts.assignid = :assignid
            AND tm.userid = :userid
       ORDER BY ts.timemodified DESC, ts.id DESC",
        ['assignid' => $assignid, 'userid' => $userid]
    );

    if (!$teamsubmission) {
        return '';
    }

    $memberids = array_map('intval', $DB->get_fieldset_select(
        'local_ipacsi_team_members',
        'userid',
        'teamsubmissionid = :teamsubmissionid',
        ['teamsubmissionid' => $teamsubmission->id]
    ));

    if (empty($memberids)) {
        return '';
    }

    $members = local_ipacsi_get_active_users_by_ids($memberids);
    if (empty($members)) {
        return '';
    }

    $leaderid = (int)$teamsubmission->submittedby;
    uasort($members, function(stdClass $a, stdClass $b) use ($leaderid): int {
        if ((int)$a->id === $leaderid) {
            return -1;
        }
        if ((int)$b->id === $leaderid) {
            return 1;
        }
        return strcasecmp(fullname($a), fullname($b));
    });

    $items = [];
    foreach ($members as $member) {
        $label = fullname($member);
        if ((int)$member->id === $leaderid) {
            $label .= ' (enviou)';
        }
        $items[] = html_writer::tag('li', s($label));
    }

    $list = html_writer::tag('ul', implode('', $items), ['class' => 'ipacsi-team-members']);
    $title = html_writer::tag('h4', s('Grupo IPACSI'), ['class' => 'ipacsi-team-title']);
    return html_writer::div($title . $list, 'ipacsi-team-info box py-3');
}

function local_ipacsi_save_assign_rule_from_form($data, $assignid) {
    global $DB, $USER;

    if (empty($assignid) || empty($data->course)) {
        return;
    }

    $courseid = (int)$data->course;

    $mode = optional_param('ipacsi_recipientmode', 'all_teachers', PARAM_ALPHAEXT);
    $submissionmode = optional_param('ipacsi_submissionmode', 'individual', PARAM_ALPHAEXT);
    $manualteachers = optional_param_array('ipacsi_manualteachers', [], PARAM_INT);

    $validmodes = ['all_teachers', 'creator', 'orientation', 'manual'];
    if (!in_array($mode, $validmodes, true)) {
        $mode = 'all_teachers';
    }

    $validsubmissionmodes = ['individual', 'group'];
    if (!in_array($submissionmode, $validsubmissionmodes, true)) {
        $submissionmode = 'individual';
    }

    $now = time();

    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

    if ($rule) {
        $rule->courseid = $courseid;
        $rule->recipientmode = $mode;
        $rule->submissionmode = $submissionmode;
        $rule->timemodified = $now;
        $DB->update_record('local_ipacsi_assign_rules', $rule);
        $ruleid = $rule->id;
    } else {
        $ruleid = $DB->insert_record('local_ipacsi_assign_rules', (object)[
            'assignid' => $assignid,
            'courseid' => $courseid,
            'recipientmode' => $mode,
            'submissionmode' => $submissionmode,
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

/**
 * Apply multipage course layout site-wide for formats that support it.
 *
 * Sets the default for new courses and updates existing topics/weeks courses.
 *
 * @return int Number of existing courses updated.
 */
function local_ipacsi_apply_multipage_course_layout(): int {
    global $DB;

    set_config('coursedisplay', COURSE_DISPLAY_MULTIPAGE, 'moodlecourse');

    $formats = ['topics', 'weeks'];
    [$insql, $params] = $DB->get_in_or_equal($formats, SQL_PARAMS_NAMED, 'fmt');
    $params['siteid'] = SITEID;

    $courses = $DB->get_records_select(
        'course',
        "id <> :siteid AND format $insql",
        $params,
        '',
        'id, format'
    );

    $updated = 0;
    foreach ($courses as $course) {
        $record = $DB->get_record('course_format_options', [
            'courseid' => $course->id,
            'format' => $course->format,
            'sectionid' => 0,
            'name' => 'coursedisplay',
        ]);

        if ($record) {
            if ((int) $record->value === COURSE_DISPLAY_MULTIPAGE) {
                continue;
            }
            $DB->set_field('course_format_options', 'value', (string) COURSE_DISPLAY_MULTIPAGE, ['id' => $record->id]);
        } else {
            $DB->insert_record('course_format_options', (object) [
                'courseid' => $course->id,
                'format' => $course->format,
                'sectionid' => 0,
                'name' => 'coursedisplay',
                'value' => (string) COURSE_DISPLAY_MULTIPAGE,
            ]);
        }
        $updated++;
    }

    if ($updated > 0) {
        course_modinfo::clear_instance_cache();
    }

    return $updated;
}
