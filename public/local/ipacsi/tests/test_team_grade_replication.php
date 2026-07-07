<?php
define('CLI_SCRIPT', true);

require __DIR__ . '/../../../../config.php';
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');

echo "=== IPACSI team grade replication test (via observer) ===\n\n";

$sql = "
    SELECT r.assignid, a.name, a.course, ts.id AS teamsubmissionid, ts.submittedby,
           GROUP_CONCAT(tm.userid ORDER BY tm.userid) AS memberids
      FROM {local_ipacsi_assign_rules} r
      JOIN {assign} a ON a.id = r.assignid
      JOIN {local_ipacsi_team_submission} ts ON ts.assignid = r.assignid
      JOIN {local_ipacsi_team_members} tm ON tm.teamsubmissionid = ts.id
     WHERE r.submissionmode = 'group'
  GROUP BY r.assignid, a.name, a.course, ts.id, ts.submittedby
    HAVING COUNT(tm.userid) >= 2
  ORDER BY ts.timemodified DESC
";

$teams = $DB->get_records_sql($sql, null, 0, 5);
if (empty($teams)) {
    echo "Nenhuma equipe IPACSI com 2+ membros encontrada.\n";
    exit(1);
}

$team = reset($teams);
$assignid = (int)$team->assignid;
$memberids = array_map('intval', explode(',', $team->memberids));
$sourceuserid = (int)$team->submittedby;
if (!in_array($sourceuserid, $memberids, true)) {
    $sourceuserid = $memberids[0];
}

echo "Assign: {$team->name} (id={$assignid})\n";
echo "Equipe: " . implode(',', $memberids) . "\n";
echo "Aluno origem: {$sourceuserid}\n\n";

$cm = get_coursemodule_from_instance('assign', $assignid, $team->course, false, MUST_EXIST);
$context = context_module::instance($cm->id);
$course = get_course($team->course);
$assign = new assign($context, $cm, $course);

$admin = get_admin();
\core\session\manager::set_user($admin);

$sourcegrade = $assign->get_user_grade($sourceuserid, true);
$attemptnumber = (int)($sourcegrade->attemptnumber ?? 0);

$testgrade = 6.0;
if ($sourcegrade->grade !== null && !grade_floats_different((float)$sourcegrade->grade, 6.0)) {
    $testgrade = 9.0;
}

$gradedata = new stdClass();
$gradedata->attemptnumber = $attemptnumber;
$gradedata->grade = $testgrade;
$gradedata->sendstudentnotifications = false;

echo "Aplicando nota {$testgrade} via save_grade() (observer deve replicar)...\n";
$assign->save_grade($sourceuserid, $gradedata);

echo "\nNotas após save_grade:\n";
$allmatch = true;
foreach ($memberids as $memberid) {
    $g = $assign->get_user_grade($memberid, false, $attemptnumber);
    $val = ($g && $g->grade !== null && (float)$g->grade != -1) ? $g->grade : '(sem nota)';
    echo "  userid={$memberid} grade={$val}\n";
    if (!$g || $g->grade === null || grade_floats_different((float)$g->grade, $testgrade)) {
        $allmatch = false;
    }
}

echo "\n";
if ($allmatch) {
    echo "RESULTADO: OK — observer replicou nota {$testgrade} para todos os membros.\n";
    exit(0);
}

echo "RESULTADO: FALHA — replicação via observer não funcionou.\n";
exit(1);
