<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for local_ipacsi.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_ipacsi_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026070400) {
        // Add submissionmode to local_ipacsi_assign_rules.
        $table = new xmldb_table('local_ipacsi_assign_rules');
        $field = new xmldb_field(
            'submissionmode',
            XMLDB_TYPE_CHAR,
            '20',
            null,
            XMLDB_NOTNULL,
            null,
            'individual',
            'recipientmode'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define table local_ipacsi_team_submission to be created.
        $table = new xmldb_table('local_ipacsi_team_submission');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('assignid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('submissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('submittedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        $table->add_index('assignid', XMLDB_INDEX_NOTUNIQUE, ['assignid']);
        $table->add_index('submissionid', XMLDB_INDEX_NOTUNIQUE, ['submissionid']);
        $table->add_index('submittedby', XMLDB_INDEX_NOTUNIQUE, ['submittedby']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table local_ipacsi_team_members to be created.
        $table = new xmldb_table('local_ipacsi_team_members');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('teamsubmissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        $table->add_index('teamsubmissionid', XMLDB_INDEX_NOTUNIQUE, ['teamsubmissionid']);
        $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        $table->add_index('teamsubmissionid_userid_unique', XMLDB_INDEX_UNIQUE, ['teamsubmissionid', 'userid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026070400, 'local', 'ipacsi');
    }

    if ($oldversion < 2026070401) {
        // Migrate legacy group_* table names from an earlier 2026070400 build.
        $oldsubmission = new xmldb_table('local_ipacsi_group_submission');
        $newsubmission = new xmldb_table('local_ipacsi_team_submission');
        if ($dbman->table_exists($oldsubmission) && !$dbman->table_exists($newsubmission)) {
            $dbman->rename_table($oldsubmission, 'local_ipacsi_team_submission');
        }

        $oldmembers = new xmldb_table('local_ipacsi_group_members');
        $newmembers = new xmldb_table('local_ipacsi_team_members');
        if ($dbman->table_exists($oldmembers) && !$dbman->table_exists($newmembers)) {
            $dbman->rename_table($oldmembers, 'local_ipacsi_team_members');
        }

        $table = new xmldb_table('local_ipacsi_team_members');
        if ($dbman->table_exists($table)) {
            $oldfield = new xmldb_field('groupsubmissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $newfield = new xmldb_field('teamsubmissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

            if ($dbman->field_exists($table, $oldfield) && !$dbman->field_exists($table, $newfield)) {
                $oldindexes = [
                    new xmldb_index('groupsubmissionid', XMLDB_INDEX_NOTUNIQUE, ['groupsubmissionid']),
                    new xmldb_index('groupsubmissionid_userid_unique', XMLDB_INDEX_UNIQUE, ['groupsubmissionid', 'userid']),
                ];
                foreach ($oldindexes as $index) {
                    if ($dbman->index_exists($table, $index)) {
                        $dbman->drop_index($table, $index);
                    }
                }

                $dbman->rename_field($table, $oldfield, 'teamsubmissionid');

                $newindexes = [
                    new xmldb_index('teamsubmissionid', XMLDB_INDEX_NOTUNIQUE, ['teamsubmissionid']),
                    new xmldb_index('teamsubmissionid_userid_unique', XMLDB_INDEX_UNIQUE, ['teamsubmissionid', 'userid']),
                ];
                foreach ($newindexes as $index) {
                    if (!$dbman->index_exists($table, $index)) {
                        $dbman->add_index($table, $index);
                    }
                }
            }
        }

        // Create team tables on environments that skipped the initial schema step.
        $table = new xmldb_table('local_ipacsi_team_submission');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('assignid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('submissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('submittedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('assignid', XMLDB_INDEX_NOTUNIQUE, ['assignid']);
            $table->add_index('submissionid', XMLDB_INDEX_NOTUNIQUE, ['submissionid']);
            $table->add_index('submittedby', XMLDB_INDEX_NOTUNIQUE, ['submittedby']);
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ipacsi_team_members');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('teamsubmissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('teamsubmissionid', XMLDB_INDEX_NOTUNIQUE, ['teamsubmissionid']);
            $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
            $table->add_index('teamsubmissionid_userid_unique', XMLDB_INDEX_UNIQUE, ['teamsubmissionid', 'userid']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026070401, 'local', 'ipacsi');
    }

    if ($oldversion < 2026070500) {
        require_once($CFG->dirroot . '/local/ipacsi/lib.php');
        local_ipacsi_apply_multipage_course_layout();
        upgrade_plugin_savepoint(true, 2026070500, 'local', 'ipacsi');
    }

    if ($oldversion < 2026070600) {
        // Table local_ipacsi_course_forms.
        $table = new xmldb_table('local_ipacsi_course_forms');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('formtype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'standard');
        $table->add_field('requiresapproval', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('requiresdocuments', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('autoenrol', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('publictoken', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, '');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('courseid_unique', XMLDB_INDEX_UNIQUE, ['courseid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Table local_ipacsi_applications.
        $table = new xmldb_table('local_ipacsi_applications');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('formtype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'standard');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pending');
        $table->add_field('fullname', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('birthdate', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('cpf', XMLDB_TYPE_CHAR, '14', null, null, null, null);
        $table->add_field('rg', XMLDB_TYPE_CHAR, '30', null, null, null, null);
        $table->add_field('email', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('phone', XMLDB_TYPE_CHAR, '30', null, null, null, null);
        $table->add_field('address_street', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('address_number', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('address_complement', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('address_district', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('city', XMLDB_TYPE_CHAR, '120', null, null, null, null);
        $table->add_field('uf', XMLDB_TYPE_CHAR, '2', null, null, null, null);
        $table->add_field('cep', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('professional_activity', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('course_modality', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('payment_option', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('invoice_responsible', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('financial_responsible_info', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('has_degree', XMLDB_TYPE_INTEGER, '1', null, null, null, null);
        $table->add_field('degree_area', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('approvedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('approvedat', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('rejectedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('rejectedat', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('cpf', XMLDB_INDEX_NOTUNIQUE, ['cpf']);
        $table->add_index('email', XMLDB_INDEX_NOTUNIQUE, ['email']);
        $table->add_index('courseid_status', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'status']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Table local_ipacsi_application_history.
        $table = new xmldb_table('local_ipacsi_application_history');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('applicationid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('observation', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('applicationid', XMLDB_INDEX_NOTUNIQUE, ['applicationid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026070600, 'local', 'ipacsi');
    }

    if ($oldversion < 2026070700) {
        // Phase 2: course edit form hooks (db/hooks.php) — no schema changes.
        upgrade_plugin_savepoint(true, 2026070700, 'local', 'ipacsi');
    }

    if ($oldversion < 2026070800) {
        // Phase 3: public application form — no schema changes.
        upgrade_plugin_savepoint(true, 2026070800, 'local', 'ipacsi');
    }

    if ($oldversion < 2026070900) {
        // Phase 4: admin approval panel — no schema changes.
        upgrade_plugin_savepoint(true, 2026070900, 'local', 'ipacsi');
    }

    if ($oldversion < 2026071000) {
        // Phase 5: CEPACH form — no schema changes in this step (field fix in 2026071001).
        upgrade_plugin_savepoint(true, 2026071000, 'local', 'ipacsi');
    }

    if ($oldversion < 2026071001) {
        // Store has_degree as option key (char), not int.
        $table = new xmldb_table('local_ipacsi_applications');
        $field = new xmldb_field('has_degree', XMLDB_TYPE_CHAR, '50', null, null, null, null);

        if ($dbman->table_exists($table)) {
            $dbman->change_field_type($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026071001, 'local', 'ipacsi');
    }

    if ($oldversion < 2026071100) {
        if (get_config('local_ipacsi', 'enable_notifications') === false) {
            set_config('enable_notifications', 1, 'local_ipacsi');
        }
        if (get_config('local_ipacsi', 'approval_notification_emails') === false) {
            set_config('approval_notification_emails', '', 'local_ipacsi');
        }

        upgrade_plugin_savepoint(true, 2026071100, 'local', 'ipacsi');
    }

    if ($oldversion < 2026072400) {
        // Q&A forum notification rules.
        $table = new xmldb_table('local_ipacsi_forum_rules');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('forumid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('recipientmode', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'all_teachers');
        $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('forumid_unique', XMLDB_INDEX_UNIQUE, ['forumid']);
        $table->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ipacsi_forum_recips');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('rule_teacher_unique', XMLDB_INDEX_UNIQUE, ['ruleid', 'teacherid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026072400, 'local', 'ipacsi');
    }

    return true;
}
