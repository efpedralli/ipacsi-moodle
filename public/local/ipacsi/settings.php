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

    $ADMIN->add('local_ipacsi', new admin_externalpage(
        'local_ipacsi_applications',
        get_string('applications_menu', 'local_ipacsi'),
        new moodle_url('/local/ipacsi/applications.php'),
        'local/ipacsi:manage'
    ));

    $settings = new admin_settingpage('local_ipacsi_settings', get_string('settings', 'local_ipacsi'));

    $settings->add(new admin_setting_configcheckbox(
        'local_ipacsi/enable_notifications',
        get_string('settings_enable_notifications', 'local_ipacsi'),
        get_string('settings_enable_notifications_desc', 'local_ipacsi'),
        1
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_ipacsi/approval_notification_emails',
        get_string('settings_approval_notification_emails', 'local_ipacsi'),
        get_string('settings_approval_notification_emails_desc', 'local_ipacsi'),
        '',
        PARAM_TEXT
    ));

    $ADMIN->add('local_ipacsi', $settings);
}