<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_ipacsi', get_string('pluginname', 'local_ipacsi')));

    $ADMIN->add('local_ipacsi', new admin_externalpage(
        'local_ipacsi_orientations',
        'Vínculos aluno-professor',
        new moodle_url('/local/ipacsi/orientations.php'),
        'local/ipacsi:manage'
    ));

    $ADMIN->add('local_ipacsi', new admin_externalpage(
        'local_ipacsi_assign_rules',
        'Regras de tarefas',
        new moodle_url('/local/ipacsi/assign_rules.php'),
        'local/ipacsi:manage'
    ));
}