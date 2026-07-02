<?php
/**
 * Valida a implementação real em lib.php (sem mock).
 * Executar: php public/local/ipacsi/tests/simulate_notification_recipients.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');

class testable_assign_for_ipacsi extends assign {
    public function expose_get_notifiable_users(int $userid): array {
        return parent::get_notifiable_users($userid);
    }
}

function format_user_list(array $users): string {
    if (empty($users)) {
        return '(vazio)';
    }
    $parts = [];
    foreach ($users as $u) {
        $parts[] = $u->id . ':' . fullname($u);
    }
    return implode(', ', $parts);
}

function run_case(string $label, assign $assign, int $studentid, ?callable $setup = null): void {
    if ($setup) {
        $setup();
    }

    $submission = (object)['userid' => $studentid, 'timemodified' => time()];
    $default = $assign->expose_get_notifiable_users($studentid);
    $filtered = local_ipacsi_get_assign_notification_recipients($assign, $submission, $default);

    echo "\n--- {$label} ---\n";
    echo "Aluno: {$studentid}\n";
    echo "Padrão: " . count($default) . " -> " . format_user_list($default) . "\n";
    echo "IPACSI: " . count($filtered) . " -> " . format_user_list($filtered) . "\n";
}

echo "VALIDAÇÃO — função real local_ipacsi_get_assign_notification_recipients()\n";
echo str_repeat('=', 70) . "\n";

$cm = get_coursemodule_from_instance('assign', 504, 0, false, MUST_EXIST);
$assign = new testable_assign_for_ipacsi(context_module::instance($cm->id), $cm, null);
$rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => 504]);
$backupmode = $rule->recipientmode;
$backuprecips = $DB->get_fieldset_select('local_ipacsi_assign_recips', 'teacherid', 'ruleid = :r', ['r' => $rule->id]);

// orientation + aluno com vínculo (10005 -> Nivalda).
run_case('orientation + Adriana (10005)', $assign, 10005);

// orientation + aluno sem vínculo.
run_case('orientation + Gleisi sem vínculo (10015)', $assign, 10015);

// manual com 1 professor (temporário no BD, restaurado ao final).
run_case('manual + Nivalda (10003)', $assign, 10005, function () use ($DB, $rule) {
    $rule->recipientmode = 'manual';
    $DB->update_record('local_ipacsi_assign_rules', $rule);
    $DB->delete_records('local_ipacsi_assign_recips', ['ruleid' => $rule->id]);
    $DB->insert_record('local_ipacsi_assign_recips', (object)['ruleid' => $rule->id, 'teacherid' => 10003]);
});

// creator.
run_case('creator', $assign, 10005, function () use ($DB, $rule) {
    $rule->recipientmode = 'creator';
    $DB->update_record('local_ipacsi_assign_rules', $rule);
    $DB->delete_records('local_ipacsi_assign_recips', ['ruleid' => $rule->id]);
});

// Restaurar estado original.
$rule->recipientmode = $backupmode;
$DB->update_record('local_ipacsi_assign_rules', $rule);
$DB->delete_records('local_ipacsi_assign_recips', ['ruleid' => $rule->id]);
foreach ($backuprecips as $teacherid) {
    $DB->insert_record('local_ipacsi_assign_recips', (object)['ruleid' => $rule->id, 'teacherid' => (int)$teacherid]);
}

echo "\n" . str_repeat('=', 70) . "\n";
echo "Estado da regra restaurado. Validação concluída.\n";
