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
        $userfields = 'u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename, u.email';
        $users = get_enrolled_users($context, '', 0, $userfields);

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
    $userfields = 'u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename, u.email';
    $users = get_enrolled_users($context, 'mod/assign:submit', 0, $userfields);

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

/**
 * Return IPACSI team member user ids for a student on an assignment.
 *
 * @param int $assignid Assignment instance id.
 * @param int $userid Student id (any team member).
 * @return int[] Member user ids including the given student.
 */
function local_ipacsi_get_team_member_ids(int $assignid, int $userid): array {
    global $DB;

    $teamsubmission = $DB->get_record_sql(
        "SELECT ts.id
           FROM {local_ipacsi_team_submission} ts
           JOIN {local_ipacsi_team_members} tm ON tm.teamsubmissionid = ts.id
          WHERE ts.assignid = :assignid
            AND tm.userid = :userid
       ORDER BY ts.timemodified DESC, ts.id DESC",
        ['assignid' => $assignid, 'userid' => $userid],
        IGNORE_MULTIPLE
    );

    if (!$teamsubmission) {
        return [];
    }

    return array_values(array_unique(array_map('intval', $DB->get_fieldset_select(
        'local_ipacsi_team_members',
        'userid',
        'teamsubmissionid = :teamsubmissionid',
        ['teamsubmissionid' => $teamsubmission->id]
    ))));
}

/**
 * Replicate a graded submission to other IPACSI team members.
 *
 * Uses assign::update_grade() only (no direct SQL on grade tables).
 *
 * @param assign $assign Assignment instance.
 * @param stdClass $sourcegrade assign_grades record for the graded student.
 * @param int $gradeduserid Student who received the original grade.
 */
function local_ipacsi_replicate_team_grade(assign $assign, stdClass $sourcegrade, int $gradeduserid): void {
    global $DB;

    static $replicating = false;

    if ($replicating) {
        error_log('local_ipacsi: replicate_team_grade skipped (recursion guard) assignid='
            . (int)$assign->get_instance()->id . ' userid=' . $gradeduserid);
        return;
    }

    $assignid = (int)$assign->get_instance()->id;

    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);
    if (!$rule || ($rule->submissionmode ?? 'individual') !== 'group') {
        return;
    }

    if ($sourcegrade->grade === null || (float)$sourcegrade->grade == -1.0) {
        error_log('local_ipacsi: replicate_team_grade skipped (no final grade) assignid='
            . $assignid . ' userid=' . $gradeduserid);
        return;
    }

    $memberids = local_ipacsi_get_team_member_ids($assignid, $gradeduserid);
    error_log('local_ipacsi: replicate_team_grade assignid=' . $assignid
        . ' userid_origem=' . $gradeduserid
        . ' membros_encontrados=' . implode(',', $memberids));

    if (count($memberids) < 2) {
        return;
    }

    $attemptnumber = (int)($sourcegrade->attemptnumber ?? 0);
    $replicatedgrade = (float)$sourcegrade->grade;
    $updatedmembers = [];

    $replicating = true;
    try {
        foreach ($memberids as $memberid) {
            if ($memberid === $gradeduserid) {
                continue;
            }
            if ($assign->grading_disabled($memberid)) {
                continue;
            }

            $membergrade = $assign->get_user_grade($memberid, true, $attemptnumber);

            if (!local_ipacsi_assign_grade_needs_update($membergrade, $sourcegrade)) {
                continue;
            }

            $membergrade->grade = $sourcegrade->grade;
            $membergrade->grader = (int)$sourcegrade->grader;
            $membergrade->attemptnumber = $attemptnumber;
            if (property_exists($sourcegrade, 'penalty')) {
                $membergrade->penalty = $sourcegrade->penalty;
            }

            if ($assign->update_grade($membergrade)) {
                $updatedmembers[] = $memberid;
            }
        }
    } finally {
        $replicating = false;
    }

    error_log('local_ipacsi: replicate_team_grade assignid=' . $assignid
        . ' userid_origem=' . $gradeduserid
        . ' membros_atualizados=' . implode(',', $updatedmembers)
        . ' nota_replicada=' . $replicatedgrade);
}

/**
 * Whether a team member's assign_grades row should be updated from the source grade.
 *
 * @param stdClass $membergrade Current member grade record.
 * @param stdClass $sourcegrade Source assign_grades record.
 */
function local_ipacsi_assign_grade_needs_update(stdClass $membergrade, stdClass $sourcegrade): bool {
    require_once($GLOBALS['CFG']->libdir . '/gradelib.php');

    $membergradevalue = $membergrade->grade;
    $sourcegradevalue = $sourcegrade->grade;

    if ($membergradevalue === null || (float)$membergradevalue == -1.0) {
        return true;
    }

    if (grade_floats_different((float)$membergradevalue, (float)$sourcegradevalue)) {
        return true;
    }

    if ((int)$membergrade->grader !== (int)$sourcegrade->grader) {
        return true;
    }

    if (property_exists($sourcegrade, 'penalty') && property_exists($membergrade, 'penalty')) {
        if (grade_floats_different((float)$membergrade->penalty, (float)$sourcegrade->penalty)) {
            return true;
        }
    }

    return false;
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

// ---------------------------------------------------------------------------
// Enrollment — course edit form integration (Phase 2).
// ---------------------------------------------------------------------------

/**
 * Whether a course category (or any ancestor) is CEPACH.
 *
 * @param int $categoryid
 */
function local_ipacsi_is_cepach_category(int $categoryid): bool {
    global $DB;

    $category = $DB->get_record('course_categories', ['id' => $categoryid], 'id, path');
    if (!$category) {
        return false;
    }

    $pathids = array_filter(explode('/', trim($category->path, '/')));
    if (empty($pathids)) {
        return false;
    }

    [$insql, $params] = $DB->get_in_or_equal($pathids, SQL_PARAMS_NAMED, 'cat');
    $names = $DB->get_fieldset_select('course_categories', 'name', "id $insql", $params);

    foreach ($names as $name) {
        if (core_text::strtolower(trim($name)) === 'cepach') {
            return true;
        }
    }

    return false;
}

/**
 * Default enrollment settings for a course category.
 *
 * @param int $categoryid
 * @return array<string, int|string>
 */
function local_ipacsi_get_enrollment_defaults_for_category(int $categoryid): array {
    if (local_ipacsi_is_cepach_category($categoryid)) {
        return [
            'ipacsi_enrollment_enabled' => 1,
            'ipacsi_formtype' => \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL,
            'ipacsi_requiresapproval' => 1,
            'ipacsi_requiresdocuments' => 1,
            'ipacsi_autoenrol' => 0,
        ];
    }

    return [
        'ipacsi_enrollment_enabled' => 0,
        'ipacsi_formtype' => \local_ipacsi\enrollment\constants::FORM_STANDARD,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 0,
        'ipacsi_autoenrol' => 0,
    ];
}

/**
 * Map DB config row to course form field names.
 *
 * @param \stdClass $target
 * @param \stdClass $config
 */
function local_ipacsi_apply_config_to_course_form_data(\stdClass $target, \stdClass $config): void {
    $target->ipacsi_enrollment_enabled = (int) $config->enabled;
    $target->ipacsi_formtype = $config->formtype;
    $target->ipacsi_requiresapproval = (int) $config->requiresapproval;
    $target->ipacsi_requiresdocuments = (int) $config->requiresdocuments;
    $target->ipacsi_autoenrol = (int) $config->autoenrol;
    $target->ipacsi_publictoken = $config->publictoken ?? '';
}

/**
 * @param \stdClass $target
 * @param array<string, int|string> $defaults
 */
function local_ipacsi_apply_defaults_to_course_form_data(\stdClass $target, array $defaults): void {
    foreach ($defaults as $key => $value) {
        $target->{$key} = $value;
    }
}

/**
 * Resolve category for the course edit form without reading protected customdata.
 *
 * @param \course_edit_form $formwrapper
 * @return \stdClass|null
 */
function local_ipacsi_get_category_from_course_edit_form(\course_edit_form $formwrapper): ?\stdClass {
    global $DB;

    $course = $formwrapper->get_course();
    if (!empty($course->category)) {
        return $DB->get_record('course_categories', ['id' => (int) $course->category], '*', IGNORE_MISSING) ?: null;
    }

    $context = $formwrapper->get_context();
    if ($context instanceof \context_coursecat) {
        return $DB->get_record('course_categories', ['id' => (int) $context->instanceid], '*', IGNORE_MISSING) ?: null;
    }

    return null;
}

/**
 * Populate course form data with enrollment config before set_data().
 *
 * @param \stdClass|null $course
 * @param \stdClass|null $category
 */
function local_ipacsi_course_edit_form_set_data(?\stdClass $course, ?\stdClass $category): void {
    if ($course === null) {
        return;
    }

    $repo = new \local_ipacsi\enrollment\course_form_repository();

    if (!empty($course->id)) {
        $config = $repo->get_by_courseid((int) $course->id);
        if ($config) {
            local_ipacsi_apply_config_to_course_form_data($course, $config);
            return;
        }
        $categoryid = (int) ($course->category ?? 0);
    } else if ($category) {
        $categoryid = (int) $category->id;
    } else {
        return;
    }

    if ($categoryid > 0) {
        local_ipacsi_apply_defaults_to_course_form_data(
            $course,
            local_ipacsi_get_enrollment_defaults_for_category($categoryid)
        );
    }
}

/**
 * Ensure local_ipacsi language strings are loaded (required during early course form hooks).
 */
function local_ipacsi_load_language_strings(): void {
    $manager = get_string_manager();
    $manager->load_component_strings('local_ipacsi', 'en');
    $lang = current_language();
    if ($lang !== 'en') {
        $manager->load_component_strings('local_ipacsi', $lang);
    }
}

/**
 * Add IPACSI enrollment fields to the course edit form.
 *
 * @param \MoodleQuickForm $mform
 * @param \stdClass|null $course
 */
function local_ipacsi_extend_course_edit_form(\MoodleQuickForm $mform, ?\stdClass $course = null): void {
    local_ipacsi_load_language_strings();

    $formtypes = [
        \local_ipacsi\enrollment\constants::FORM_STANDARD => get_string('enrollment_formtype_standard', 'local_ipacsi'),
        \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL => get_string('enrollment_formtype_cepach', 'local_ipacsi'),
    ];

    $mform->addElement('header', 'ipacsi_enrollment', get_string('enrollment_header', 'local_ipacsi'));

    $mform->addElement('advcheckbox', 'ipacsi_enrollment_enabled', get_string('enrollment_enabled', 'local_ipacsi'));
    $mform->setType('ipacsi_enrollment_enabled', PARAM_INT);

    $mform->addElement('select', 'ipacsi_formtype', get_string('enrollment_formtype', 'local_ipacsi'), $formtypes);
    $mform->setType('ipacsi_formtype', PARAM_ALPHAEXT);

    $mform->addElement('advcheckbox', 'ipacsi_requiresapproval', get_string('enrollment_requiresapproval', 'local_ipacsi'));
    $mform->setType('ipacsi_requiresapproval', PARAM_INT);

    $mform->addElement('advcheckbox', 'ipacsi_requiresdocuments', get_string('enrollment_requiresdocuments', 'local_ipacsi'));
    $mform->setType('ipacsi_requiresdocuments', PARAM_INT);

    $mform->addElement('advcheckbox', 'ipacsi_autoenrol', get_string('enrollment_autoenrol', 'local_ipacsi'));
    $mform->setType('ipacsi_autoenrol', PARAM_INT);

    $mform->disabledIf('ipacsi_requiresdocuments', 'ipacsi_formtype', 'eq', \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL);
    $mform->disabledIf('ipacsi_requiresapproval', 'ipacsi_formtype', 'eq', \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL);
    $mform->disabledIf('ipacsi_autoenrol', 'ipacsi_formtype', 'eq', \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL);
    $mform->disabledIf('ipacsi_requiresapproval', 'ipacsi_autoenrol', 'eq', 1);

    if (!empty($course->id)) {
        $mform->addElement(
            'static',
            'ipacsi_publiclink',
            get_string('enrollment_publiclink', 'local_ipacsi'),
            get_string('enrollment_publiclink_pending', 'local_ipacsi')
        );
    }
}

/**
 * Update enrollment static elements after form data is loaded.
 *
 * @param \MoodleQuickForm $mform
 */
function local_ipacsi_course_edit_form_after_data(\MoodleQuickForm $mform): void {
    if (!$mform->elementExists('ipacsi_publiclink')) {
        return;
    }

    $courseid = (int) $mform->getElementValue('id');
    if (!$courseid) {
        return;
    }

    $config = (new \local_ipacsi\enrollment\course_form_repository())->get_by_courseid($courseid);
    if (!$config || empty($config->publictoken)) {
        return;
    }

    $url = new \moodle_url('/local/ipacsi/application.php', ['t' => $config->publictoken]);
    $link = \html_writer::link($url, $url->out(false));
    $mform->getElement('ipacsi_publiclink')->setText($link);
}

/**
 * Validate enrollment fields on the course edit form.
 *
 * @param array $data
 * @return array<string, string>
 */
function local_ipacsi_validate_course_enrollment_form(array $data): array {
    $errors = [];

    $formtype = $data['ipacsi_formtype'] ?? \local_ipacsi\enrollment\constants::FORM_STANDARD;
    $requiresapproval = !empty($data['ipacsi_requiresapproval']);
    $requiresdocuments = !empty($data['ipacsi_requiresdocuments']);
    $autoenrol = !empty($data['ipacsi_autoenrol']);

    if ($autoenrol && $requiresapproval) {
        $errors['ipacsi_autoenrol'] = get_string('enrollment_error_autoenrol_approval', 'local_ipacsi');
    }

    if ($formtype === \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL) {
        if (!$requiresdocuments) {
            $errors['ipacsi_requiresdocuments'] = get_string('enrollment_error_cepach_documents', 'local_ipacsi');
        }
        if (!$requiresapproval) {
            $errors['ipacsi_requiresapproval'] = get_string('enrollment_error_cepach_approval', 'local_ipacsi');
        }
        if ($autoenrol) {
            $errors['ipacsi_autoenrol'] = get_string('enrollment_error_cepach_autoenrol', 'local_ipacsi');
        }
    }

    return $errors;
}

/**
 * Normalize enrollment config applying business rules.
 *
 * @param \stdClass $config
 */
function local_ipacsi_normalize_enrollment_config(\stdClass $config): \stdClass {
    if (!in_array($config->formtype, \local_ipacsi\enrollment\constants::form_types(), true)) {
        $config->formtype = \local_ipacsi\enrollment\constants::FORM_STANDARD;
    }

    if ($config->formtype === \local_ipacsi\enrollment\constants::FORM_CEPACH_FULL) {
        $config->requiresdocuments = 1;
        $config->requiresapproval = 1;
        $config->autoenrol = 0;
    }

    if (!empty($config->autoenrol)) {
        $config->requiresapproval = 0;
    }

    $config->enabled = (int) !empty($config->enabled);
    $config->requiresapproval = (int) !empty($config->requiresapproval);
    $config->requiresdocuments = (int) !empty($config->requiresdocuments);
    $config->autoenrol = (int) !empty($config->autoenrol);

    return $config;
}

/**
 * Generate a unique public token for enrollment links.
 */
function local_ipacsi_generate_public_token(): string {
    global $DB;

    do {
        $token = random_string(32);
    } while ($DB->record_exists('local_ipacsi_course_forms', ['publictoken' => $token]));

    return $token;
}

/**
 * Persist enrollment configuration from the course edit form.
 *
 * @param \stdClass $course Course record (must include id).
 * @param \stdClass $data Form submission data.
 */
function local_ipacsi_save_course_form_config(\stdClass $course, \stdClass $data): void {
    if (empty($course->id)) {
        return;
    }

    $repo = new \local_ipacsi\enrollment\course_form_repository();
    $existing = $repo->get_by_courseid((int) $course->id);

    $config = (object) [
        'courseid' => (int) $course->id,
        'enabled' => $data->ipacsi_enrollment_enabled ?? 0,
        'formtype' => $data->ipacsi_formtype ?? \local_ipacsi\enrollment\constants::FORM_STANDARD,
        'requiresapproval' => $data->ipacsi_requiresapproval ?? 0,
        'requiresdocuments' => $data->ipacsi_requiresdocuments ?? 0,
        'autoenrol' => $data->ipacsi_autoenrol ?? 0,
        'publictoken' => $existing->publictoken ?? '',
    ];

    $config = local_ipacsi_normalize_enrollment_config($config);

    if (empty($config->publictoken)) {
        $config->publictoken = local_ipacsi_generate_public_token();
    }

    $repo->upsert_config($config);
}

/**
 * Queue a success notification with the public enrollment link after course save.
 *
 * @param int $courseid
 * @param \stdClass $data Course edit form submission data.
 */
function local_ipacsi_notify_enrollment_enabled(int $courseid, \stdClass $data): void {
    if (empty($data->ipacsi_enrollment_enabled)) {
        return;
    }

    if (!has_capability('local/ipacsi:manage', \context_system::instance())) {
        return;
    }

    local_ipacsi_load_language_strings();

    $config = (new \local_ipacsi\enrollment\course_form_repository())->get_by_courseid($courseid);
    if (!$config || empty($config->enabled) || empty($config->publictoken)) {
        return;
    }

    $publicurl = (new \moodle_url('/local/ipacsi/application.php', ['t' => $config->publictoken]))->out(false);
    $applicationsurl = new \moodle_url('/local/ipacsi/applications.php', ['courseid' => $courseid]);
    $inputid = 'ipacsi-enrollment-link-' . $courseid;
    $btnid = $inputid . '-copy';

    $html = \html_writer::tag('p', get_string('enrollment_saved_notice', 'local_ipacsi'));
    $html .= \html_writer::start_div('mb-2');
    $html .= \html_writer::tag('label', get_string('enrollment_publiclink', 'local_ipacsi'), [
        'for' => $inputid,
        'class' => 'form-label',
    ]);
    $html .= \html_writer::start_div('input-group');
    $html .= \html_writer::empty_tag('input', [
        'type' => 'text',
        'readonly' => 'readonly',
        'class' => 'form-control',
        'id' => $inputid,
        'value' => $publicurl,
    ]);
    $html .= \html_writer::tag('button', get_string('enrollment_copy_link', 'local_ipacsi'), [
        'type' => 'button',
        'class' => 'btn btn-secondary',
        'id' => $btnid,
    ]);
    $html .= \html_writer::end_div();
    $html .= \html_writer::end_div();
    $html .= \html_writer::link(
        $applicationsurl,
        get_string('enrollment_view_applications', 'local_ipacsi'),
        ['class' => 'btn btn-primary']
    );
    $html .= \html_writer::script(
        '(function(){var b=document.getElementById(' . json_encode($btnid) . ');' .
        'var i=document.getElementById(' . json_encode($inputid) . ');' .
        'if(!b||!i){return;}' .
        'b.addEventListener("click",function(){i.focus();i.select();' .
        'try{if(navigator.clipboard){navigator.clipboard.writeText(i.value);}' .
        'else{document.execCommand("copy");}}catch(e){}});})();'
    );

    \core\notification::add($html, \core\notification::SUCCESS);
}

/**
 * Add IPACSI enrollment link to the course navigation for managers.
 *
 * @param \navigation_node $navigation
 * @param \stdClass $course
 * @param \context $context
 */
function local_ipacsi_extend_navigation_course($navigation, $course, $context) {
    if (!has_capability('local/ipacsi:manage', \context_system::instance())) {
        return;
    }

    $config = (new \local_ipacsi\enrollment\course_form_repository())->get_by_courseid((int) $course->id);
    if (!$config || empty($config->enabled)) {
        return;
    }

    local_ipacsi_load_language_strings();

    $url = new \moodle_url('/local/ipacsi/applications.php', ['courseid' => (int) $course->id]);
    $navigation->add(
        get_string('course_nav_enrollment', 'local_ipacsi'),
        $url,
        \navigation_node::TYPE_SETTING,
        null,
        'ipacsi_enrollment',
        new \pix_icon('i/users', '')
    );
}

/**
 * Extend the forum activity form with IPACSI Q&A settings.
 *
 * @param MoodleQuickForm $mform
 * @param int $courseid
 * @param int $forumid
 */
function local_ipacsi_extend_forum_mod_form($mform, $courseid, $forumid = 0) {
    global $DB;

    local_ipacsi_load_language_strings();

    $mform->addElement('header', 'ipacsi_forum_settings', get_string('forum_qa_header', 'local_ipacsi'));

    $enabled = 0;
    $currentmode = 'orientation';
    $selectedteachers = [];

    if ($forumid) {
        $rule = $DB->get_record('local_ipacsi_forum_rules', ['forumid' => (int)$forumid]);
        if ($rule) {
            $enabled = 1;
            $currentmode = $rule->recipientmode;
            $selectedteachers = $DB->get_fieldset_select(
                'local_ipacsi_forum_recips',
                'teacherid',
                'ruleid = :ruleid',
                ['ruleid' => $rule->id]
            );
        }
    }

    $mform->addElement('selectyesno', 'ipacsi_qa_enabled', get_string('forum_qa_enabled', 'local_ipacsi'));
    $mform->setType('ipacsi_qa_enabled', PARAM_INT);
    $mform->setDefault('ipacsi_qa_enabled', $enabled);
    $mform->addHelpButton('ipacsi_qa_enabled', 'forum_qa_enabled', 'local_ipacsi');

    $modes = [
        'all_teachers' => get_string('forum_qa_mode_all_teachers', 'local_ipacsi'),
        'creator' => get_string('forum_qa_mode_creator', 'local_ipacsi'),
        'orientation' => get_string('forum_qa_mode_orientation', 'local_ipacsi'),
        'manual' => get_string('forum_qa_mode_manual', 'local_ipacsi'),
    ];

    $teachers = [];
    if ($courseid) {
        $context = context_course::instance($courseid);
        $userfields = 'u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename, u.email';
        $users = get_enrolled_users($context, '', 0, $userfields);
        foreach ($users as $user) {
            // Same teacher detection as assign/orientation: graders, not students.
            if (has_capability('mod/assign:grade', $context, $user)) {
                $teachers[(int)$user->id] = fullname($user) . ' (' . $user->email . ')';
            }
        }
    }

    $mform->addElement('select', 'ipacsi_forum_recipientmode', get_string('forum_qa_recipientmode', 'local_ipacsi'), $modes);
    $mform->setType('ipacsi_forum_recipientmode', PARAM_ALPHAEXT);
    $mform->setDefault('ipacsi_forum_recipientmode', $currentmode);
    $mform->hideIf('ipacsi_forum_recipientmode', 'ipacsi_qa_enabled', 'eq', 0);

    $mform->addElement('autocomplete', 'ipacsi_forum_manualteachers', get_string('forum_qa_manualteachers', 'local_ipacsi'), $teachers, [
        'multiple' => true,
        'noselectionstring' => get_string('forum_qa_manualteachers_noselection', 'local_ipacsi'),
    ]);
    $mform->setType('ipacsi_forum_manualteachers', PARAM_RAW);
    $mform->setDefault('ipacsi_forum_manualteachers', array_map('intval', $selectedteachers));
    $mform->hideIf('ipacsi_forum_manualteachers', 'ipacsi_qa_enabled', 'eq', 0);
    $mform->hideIf('ipacsi_forum_manualteachers', 'ipacsi_forum_recipientmode', 'neq', 'manual');
}

/**
 * Persist IPACSI Q&A forum rule from the activity form and apply capability overrides.
 *
 * @param stdClass $data Form data (must include course and coursemodule).
 * @param int $forumid Forum instance id.
 */
function local_ipacsi_save_forum_rule_from_form($data, $forumid) {
    global $DB, $USER;

    if (empty($forumid) || empty($data->course) || empty($data->coursemodule)) {
        return;
    }

    $courseid = (int)$data->course;
    $enabled = isset($data->ipacsi_qa_enabled)
        ? (int)$data->ipacsi_qa_enabled
        : (int)optional_param('ipacsi_qa_enabled', 0, PARAM_INT);
    $context = context_module::instance((int)$data->coursemodule);

    if (!$enabled) {
        local_ipacsi_delete_forum_rule((int)$forumid);
        local_ipacsi_apply_forum_qa_overrides($context, false);
        return;
    }

    $mode = isset($data->ipacsi_forum_recipientmode)
        ? (string)$data->ipacsi_forum_recipientmode
        : optional_param('ipacsi_forum_recipientmode', 'orientation', PARAM_ALPHAEXT);

    if (isset($data->ipacsi_forum_manualteachers)) {
        $manualteachers = array_map('intval', (array)$data->ipacsi_forum_manualteachers);
    } else {
        $manualteachers = optional_param_array('ipacsi_forum_manualteachers', [], PARAM_INT);
    }

    $validmodes = ['all_teachers', 'creator', 'orientation', 'manual'];
    if (!in_array($mode, $validmodes, true)) {
        $mode = 'orientation';
    }

    $now = time();
    $rule = $DB->get_record('local_ipacsi_forum_rules', ['forumid' => (int)$forumid]);

    if ($rule) {
        $rule->courseid = $courseid;
        $rule->recipientmode = $mode;
        $rule->timemodified = $now;
        $DB->update_record('local_ipacsi_forum_rules', $rule);
        $ruleid = (int)$rule->id;
    } else {
        $ruleid = (int)$DB->insert_record('local_ipacsi_forum_rules', (object)[
            'forumid' => (int)$forumid,
            'courseid' => $courseid,
            'recipientmode' => $mode,
            'createdby' => (int)$USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    $DB->delete_records('local_ipacsi_forum_recips', ['ruleid' => $ruleid]);

    if ($mode === 'manual' && !empty($manualteachers)) {
        foreach ($manualteachers as $teacherid) {
            $DB->insert_record('local_ipacsi_forum_recips', (object)[
                'ruleid' => $ruleid,
                'teacherid' => (int)$teacherid,
            ]);
        }
    }

    local_ipacsi_apply_forum_qa_overrides($context, true);
}

/**
 * Delete IPACSI Q&A rule and manual recipients for a forum.
 *
 * @param int $forumid
 */
function local_ipacsi_delete_forum_rule(int $forumid): void {
    global $DB;

    $rule = $DB->get_record('local_ipacsi_forum_rules', ['forumid' => $forumid]);
    if (!$rule) {
        return;
    }

    $DB->delete_records('local_ipacsi_forum_recips', ['ruleid' => $rule->id]);
    $DB->delete_records('local_ipacsi_forum_rules', ['id' => $rule->id]);
}

/**
 * Prevent students from replying in an IPACSI Q&A forum; allow starting discussions.
 *
 * @param context_module $context
 * @param bool $enabled
 */
function local_ipacsi_apply_forum_qa_overrides(context_module $context, bool $enabled): void {
    $studentroles = get_archetype_roles('student');
    if (empty($studentroles)) {
        return;
    }

    foreach ($studentroles as $role) {
        if ($enabled) {
            assign_capability('mod/forum:replypost', CAP_PREVENT, $role->id, $context->id, true);
            assign_capability('mod/forum:startdiscussion', CAP_ALLOW, $role->id, $context->id, true);
        } else {
            unassign_capability('mod/forum:replypost', $role->id, $context->id);
            unassign_capability('mod/forum:startdiscussion', $role->id, $context->id);
        }
    }

    // Clear capability caches for this context.
    $context->mark_dirty();
}

/**
 * Default notifiable users for a Q&A forum: course teachers (graders).
 *
 * @param context_module $context
 * @return array Users keyed by id.
 */
function local_ipacsi_get_forum_default_notifiable_users(context_module $context): array {
    $coursecontext = $context->get_course_context();
    $users = get_enrolled_users($coursecontext, 'mod/assign:grade', 0, 'u.*');
    $result = [];
    foreach ($users as $user) {
        if (!empty($user->deleted) || !empty($user->suspended)) {
            continue;
        }
        $result[(int)$user->id] = $user;
    }
    return $result;
}

/**
 * Resolve notification recipients for a student question in an IPACSI Q&A forum.
 *
 * @param stdClass $forum Forum record.
 * @param int $studentid Author of the question.
 * @param array $defaultteachers Fallback teachers keyed by id.
 * @return array Users keyed by id.
 */
function local_ipacsi_get_forum_notification_recipients(stdClass $forum, int $studentid, array $defaultteachers): array {
    global $DB;

    $rule = $DB->get_record('local_ipacsi_forum_rules', ['forumid' => (int)$forum->id]);
    if (!$rule) {
        return [];
    }

    if ($rule->recipientmode === 'all_teachers') {
        return $defaultteachers;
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
                'local_ipacsi_forum_recips',
                'teacherid',
                'ruleid = :ruleid',
                ['ruleid' => $rule->id]
            ));
            break;

        case 'orientation':
            if ($studentid > 0) {
                $orientation = $DB->get_record('local_ipacsi_orientation', [
                    'courseid' => (int)$forum->course,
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
        return $defaultteachers;
    }

    return $recipients;
}

/**
 * Notify designated teachers when a student posts a question in an IPACSI Q&A forum.
 *
 * @param \mod_forum\event\discussion_created $event
 */
function local_ipacsi_notify_forum_question(\mod_forum\event\discussion_created $event): void {
    global $CFG, $DB, $OUTPUT, $SITE;

    require_once($CFG->libdir . '/moodlelib.php');

    $forumid = (int)($event->other['forumid'] ?? 0);
    if (!$forumid) {
        return;
    }

    $rule = $DB->get_record('local_ipacsi_forum_rules', ['forumid' => $forumid]);
    if (!$rule) {
        return;
    }

    $enable = get_config('local_ipacsi', 'enable_notifications');
    if ($enable !== false && !(bool)$enable) {
        return;
    }

    $context = $event->get_context();
    if (!$context instanceof context_module) {
        return;
    }

    $userid = (int)$event->userid;
    // Teachers (graders) creating discussions are not student "questions".
    $coursecontext = $context->get_course_context();
    if (has_capability('mod/assign:grade', $coursecontext, $userid)) {
        return;
    }

    $forum = $DB->get_record('forum', ['id' => $forumid], '*', IGNORE_MISSING);
    if (!$forum) {
        return;
    }

    $discussion = $DB->get_record('forum_discussions', ['id' => (int)$event->objectid], '*', IGNORE_MISSING);
    if (!$discussion) {
        return;
    }

    $post = null;
    if (!empty($discussion->firstpost)) {
        $post = $DB->get_record('forum_posts', ['id' => (int)$discussion->firstpost], '*', IGNORE_MISSING);
    }

    $default = local_ipacsi_get_forum_default_notifiable_users($context);
    unset($default[$userid]);

    $recipients = local_ipacsi_get_forum_notification_recipients($forum, $userid, $default);
    unset($recipients[$userid]);

    if (empty($recipients)) {
        return;
    }

    $student = $DB->get_record('user', ['id' => $userid], '*', IGNORE_MISSING);
    if (!$student) {
        return;
    }

    local_ipacsi_load_language_strings();

    $course = $DB->get_record('course', ['id' => (int)$forum->course], 'id, fullname, shortname', IGNORE_MISSING);
    $coursename = $course ? format_string($course->fullname, true, ['context' => context_course::instance($course->id)]) : '';
    $forumname = format_string($forum->name, true, ['context' => $context]);
    $subjectquestion = format_string($discussion->name, true, ['context' => $context]);
    $discussurl = (new moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id]))->out(false);
    $subject = get_string('forum_qa_email_subject', 'local_ipacsi', $forumname);

    $templatecontext = [
        'sitefullname' => format_string($SITE->fullname ?? 'Moodle', true),
        'coursename' => $coursename,
        'forumname' => $forumname,
        'studentname' => fullname($student),
        'questionsubject' => $subjectquestion,
        'questionmessage' => $post ? format_text($post->message, $post->messageformat, ['context' => $context]) : '',
        'discussionurl' => $discussurl,
    ];

    try {
        $messagehtml = $OUTPUT->render_from_template('local_ipacsi/email_forum_question', $templatecontext);
        $messagetext = html_to_text($messagehtml);
    } catch (\Throwable $e) {
        $messagetext = get_string('forum_qa_email_body_text', 'local_ipacsi', (object)[
            'studentname' => fullname($student),
            'forumname' => $forumname,
            'coursename' => $coursename,
            'questionsubject' => $subjectquestion,
            'discussionurl' => $discussurl,
        ]);
        $messagehtml = nl2br(s($messagetext));
    }

    $from = core_user::get_noreply_user();
    foreach ($recipients as $recipient) {
        if (empty($recipient->email)) {
            continue;
        }
        email_to_user($recipient, $from, $subject, $messagetext, $messagehtml);
    }
}

/**
 * Notify the student when a teacher replies to their question in an IPACSI Q&A forum.
 *
 * @param \mod_forum\event\post_created $event
 */
function local_ipacsi_notify_forum_answer(\mod_forum\event\post_created $event): void {
    global $CFG, $DB, $OUTPUT, $SITE;

    require_once($CFG->libdir . '/moodlelib.php');

    $forumid = (int)($event->other['forumid'] ?? 0);
    $discussionid = (int)($event->other['discussionid'] ?? 0);
    if (!$forumid || !$discussionid) {
        return;
    }

    $rule = $DB->get_record('local_ipacsi_forum_rules', ['forumid' => $forumid]);
    if (!$rule) {
        return;
    }

    $enable = get_config('local_ipacsi', 'enable_notifications');
    if ($enable !== false && !(bool)$enable) {
        return;
    }

    $context = $event->get_context();
    if (!$context instanceof context_module) {
        return;
    }

    $post = $DB->get_record('forum_posts', ['id' => (int)$event->objectid], '*', IGNORE_MISSING);
    if (!$post) {
        return;
    }

    // First post of a discussion is the question itself — skip.
    if (empty($post->parent)) {
        return;
    }

    $teacherid = (int)$event->userid;
    $coursecontext = $context->get_course_context();

    // Only teacher replies trigger student notification.
    if (!has_capability('mod/assign:grade', $coursecontext, $teacherid)) {
        return;
    }

    $discussion = $DB->get_record('forum_discussions', ['id' => $discussionid], '*', IGNORE_MISSING);
    if (!$discussion) {
        return;
    }

    $studentid = (int)$discussion->userid;
    if (!$studentid || $studentid === $teacherid) {
        return;
    }

    // Do not e-mail teachers who started a discussion.
    if (has_capability('mod/assign:grade', $coursecontext, $studentid)) {
        return;
    }

    $student = local_ipacsi_get_active_users_by_ids([$studentid]);
    $student = $student[$studentid] ?? null;
    if (!$student || empty($student->email)) {
        return;
    }

    $forum = $DB->get_record('forum', ['id' => $forumid], '*', IGNORE_MISSING);
    if (!$forum) {
        return;
    }

    $teacher = $DB->get_record('user', ['id' => $teacherid], '*', IGNORE_MISSING);
    if (!$teacher) {
        return;
    }

    local_ipacsi_load_language_strings();

    $course = $DB->get_record('course', ['id' => (int)$forum->course], 'id, fullname, shortname', IGNORE_MISSING);
    $coursename = $course ? format_string($course->fullname, true, ['context' => context_course::instance($course->id)]) : '';
    $forumname = format_string($forum->name, true, ['context' => $context]);
    $questionsubject = format_string($discussion->name, true, ['context' => $context]);
    $discussurl = (new moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id]))->out(false)
        . '#p' . (int)$post->id;
    $subject = get_string('forum_qa_answer_email_subject', 'local_ipacsi', $forumname);

    $templatecontext = [
        'sitefullname' => format_string($SITE->fullname ?? 'Moodle', true),
        'coursename' => $coursename,
        'forumname' => $forumname,
        'studentname' => fullname($student),
        'teachername' => fullname($teacher),
        'questionsubject' => $questionsubject,
        'answermessage' => format_text($post->message, $post->messageformat, ['context' => $context]),
        'discussionurl' => $discussurl,
    ];

    try {
        $messagehtml = $OUTPUT->render_from_template('local_ipacsi/email_forum_answer', $templatecontext);
        $messagetext = html_to_text($messagehtml);
    } catch (\Throwable $e) {
        $messagetext = get_string('forum_qa_answer_email_body_text', 'local_ipacsi', (object)[
            'teachername' => fullname($teacher),
            'forumname' => $forumname,
            'coursename' => $coursename,
            'questionsubject' => $questionsubject,
            'discussionurl' => $discussurl,
        ]);
        $messagehtml = nl2br(s($messagetext));
    }

    email_to_user($student, core_user::get_noreply_user(), $subject, $messagetext, $messagehtml);
}
