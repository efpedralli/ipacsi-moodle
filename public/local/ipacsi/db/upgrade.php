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

    return true;
}
