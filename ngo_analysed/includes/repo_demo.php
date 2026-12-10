<?php
/*
 * repo_demo.php  -  gets every piece of data from the demo file data/store.json (NO database).
 * Used when DATA_MODE is 'demo'. It has the same function names as repo_mysql.php.
 * Instead of SQL, it uses normal PHP array code (foreach, filter, sort) that is easy to read.
 */
require_once __DIR__ . '/store.php';

// ---------------------------------------------------------------- small helpers
// S() = the whole demo data. It is read from the file once per page.
function S(bool $reload = false): array
{
    static $data = null;
    if ($data === null || $reload) {
        $data = storeLoad();
    }
    return $data;
}

// change the demo data: $change receives the data, edits it and returns it, then it is saved
function demoUpdate(callable $change): void
{
    $data = $change(S(true));
    storeSave($data);
    S(true);
}

// every screening joined with its child and its parent (like a SQL JOIN)
function demoScreenings(): array
{
    $data     = S();
    $children = [];
    $parents  = [];
    foreach ($data['children'] as $c) { $children[$c['ChildID']] = $c; }
    foreach ($data['parents']  as $p) { $parents[$p['Pemail']]   = $p; }
    $rows = [];
    foreach ($data['screenings'] as $s) {
        $c = $children[$s['SChildID']] ?? null;
        $p = $c ? ($parents[$c['CPemail']] ?? null) : null;
        if (!$c || !$p) {
            continue;
        }
        $rows[] = [
            'ScreeningID' => $s['ScreeningID'], 'SscreeningDate' => $s['SscreeningDate'],
            'ChildID' => $c['ChildID'], 'Cname' => $c['Cname'], 'Pname' => $p['Pname'], 'Pemail' => $p['Pemail'],
            'SRscore' => $s['SRscore'], 'SRriskLevel' => $s['SRriskLevel'],
        ];
    }
    return $rows;
}

// newest first (date, then ID)
function demoNewestFirst(array $rows): array
{
    usort($rows, function ($a, $b) {
        return [$b['SscreeningDate'], $b['ScreeningID']] <=> [$a['SscreeningDate'], $a['ScreeningID']];
    });
    return $rows;
}

function demoInRange(array $rows, string $start, string $end): array
{
    return array_values(array_filter($rows, function ($r) use ($start, $end) {
        return $r['SscreeningDate'] >= $start && $r['SscreeningDate'] <= $end;
    }));
}

// ============================ Statistics (dashboard) ============================

function repoCountParents(): int  { return count(S()['parents']); }
function repoCountChildren(): int { return count(S()['children']); }

function repoCountScreenings(string $start, string $end): int
{
    return count(demoInRange(demoScreenings(), $start, $end));
}

function repoRiskCounts(string $start, string $end): array
{
    $risk = ['Low' => 0, 'Moderate' => 0, 'High' => 0];
    foreach (demoInRange(demoScreenings(), $start, $end) as $s) {
        $risk[$s['SRriskLevel']]++;
    }
    return $risk;
}

function repoMonthlyStats(string $start, string $end): array
{
    $months = [];                                     // 'YYYY-MM' => [count, sum of scores]
    foreach (demoInRange(demoScreenings(), $start, $end) as $s) {
        $ym = substr($s['SscreeningDate'], 0, 7);
        $months[$ym] = $months[$ym] ?? [0, 0];
        $months[$ym][0]++;
        $months[$ym][1] += $s['SRscore'];
    }
    ksort($months);
    $rows = [];
    foreach ($months as $ym => [$count, $sum]) {
        $rows[] = ['ym' => $ym, 'total' => $count, 'avg_score' => round($sum / $count, 1)];
    }
    return $rows;
}

function repoHighRiskChildren(): array
{
    $all = demoScreenings();
    $latestDate = [];                                 // ChildID => date of the latest screening
    foreach ($all as $s) {
        $id = $s['ChildID'];
        if (!isset($latestDate[$id]) || $s['SscreeningDate'] > $latestDate[$id]) {
            $latestDate[$id] = $s['SscreeningDate'];
        }
    }
    $rows = [];
    foreach ($all as $s) {
        if ($s['SscreeningDate'] === $latestDate[$s['ChildID']] && $s['SRriskLevel'] === 'High') {
            $rows[] = ['ChildID' => $s['ChildID'], 'Cname' => $s['Cname'], 'Pname' => $s['Pname'],
                       'SscreeningDate' => $s['SscreeningDate'], 'SRscore' => $s['SRscore'], 'ScreeningID' => $s['ScreeningID']];
        }
    }
    usort($rows, fn($a, $b) => strcmp($b['SscreeningDate'], $a['SscreeningDate']));
    return $rows;
}

function repoNotScreened(string $start, string $end): array
{
    $screened = [];
    foreach (demoInRange(demoScreenings(), $start, $end) as $s) {
        $screened[$s['ChildID']] = true;
    }
    $parents = [];
    foreach (S()['parents'] as $p) { $parents[$p['Pemail']] = $p['Pname']; }
    $rows = [];
    foreach (S()['children'] as $c) {
        if (!isset($screened[$c['ChildID']])) {
            $rows[] = ['ChildID' => $c['ChildID'], 'Cname' => $c['Cname'], 'Pname' => $parents[$c['CPemail']] ?? ''];
        }
    }
    usort($rows, fn($a, $b) => strcasecmp($a['Cname'], $b['Cname']));
    return $rows;
}

function repoQuestionStats(string $start, string $end): array
{
    $dates = [];                                      // ScreeningID => date
    foreach (S()['screenings'] as $s) { $dates[$s['ScreeningID']] = $s['SscreeningDate']; }
    $counts = [];                                     // QuestionID => [yes, no]
    foreach (S()['answers'] as $a) {
        $date = $dates[$a['SAScreeningID']] ?? null;
        if ($date === null || $date < $start || $date > $end) {
            continue;
        }
        $q = $a['SAQuestionID'];
        $counts[$q] = $counts[$q] ?? [0, 0];
        $counts[$q][$a['SAanswerValue'] === 'Yes' ? 0 : 1]++;
    }
    $questions = S()['questions'];
    usort($questions, fn($a, $b) => $a['SQquestionNumber'] <=> $b['SQquestionNumber']);
    $rows = [];
    foreach ($questions as $q) {
        [$yes, $no] = $counts[$q['QuestionID']] ?? [0, 0];
        $rows[] = ['num' => $q['SQquestionNumber'], 'text' => $q['SQquestionText'], 'yes_count' => $yes, 'no_count' => $no];
    }
    return $rows;
}

function demoActivityCounts(?string $start, ?string $end): array
{
    $counts = [];
    foreach (S()['activity'] as $a) {
        $day = substr($a['UpdateDateTime'], 0, 10);
        if ($start !== null && ($day < $start || $day > $end)) {
            continue;
        }
        $counts[$a['ActivityStatus']] = ($counts[$a['ActivityStatus']] ?? 0) + 1;
    }
    ksort($counts);
    $rows = [];
    foreach ($counts as $status => $total) {
        $rows[] = ['status' => $status, 'total' => $total];
    }
    return $rows;
}

function repoActivityStats(): array { return demoActivityCounts(null, null); }
function repoActivityStatsInRange(string $start, string $end): array { return demoActivityCounts($start, $end); }

// ============================ Accounts ============================

function repoAccounts(string $role, string $q): array
{
    $data = S();
    $rows = [];
    foreach ($data['parents'] as $p) {
        $rows[] = ['acc_role' => 'Parent', 'acc_ref' => $p['Pemail'], 'acc_name' => $p['Pname'],
                   'acc_child_id' => null, 'acc_parent_email' => $p['Pemail']];
    }
    foreach ($data['children'] as $c) {
        $rows[] = ['acc_role' => 'Child', 'acc_ref' => (string)$c['ChildID'], 'acc_name' => $c['Cname'],
                   'acc_child_id' => $c['ChildID'], 'acc_parent_email' => $c['CPemail']];
    }
    if ($role !== '') {
        $rows = array_filter($rows, fn($r) => $r['acc_role'] === $role);
    }
    if ($q !== '') {
        $childParent = null;                          // parent email of the child with ID = $q
        if (ctype_digit($q)) {
            foreach ($data['children'] as $c) {
                if ($c['ChildID'] == (int)$q) { $childParent = $c['CPemail']; }
            }
        }
        $rows = array_filter($rows, function ($r) use ($q, $childParent) {
            if (stripos($r['acc_name'], $q) !== false) {
                return true;
            }
            if (ctype_digit($q)) {
                if ($r['acc_child_id'] !== null && $r['acc_child_id'] == (int)$q) {
                    return true;
                }
                if ($r['acc_role'] === 'Parent' && $childParent !== null && $r['acc_parent_email'] === $childParent) {
                    return true;
                }
            }
            return false;
        });
    }
    $rows = array_values($rows);
    usort($rows, fn($a, $b) => strcasecmp($a['acc_name'], $b['acc_name']));
    return array_slice($rows, 0, 300);
}

function repoParent(string $email)
{
    foreach (S()['parents'] as $p) {
        if ($p['Pemail'] === $email) { return $p; }
    }
    return null;
}

function repoChildrenOfParent(string $email): array
{
    $rows = [];
    foreach (S()['children'] as $c) {
        if ($c['CPemail'] !== $email) { continue; }
        $screenings = demoNewestFirst(array_values(array_filter(demoScreenings(), fn($s) => $s['ChildID'] == $c['ChildID'])));
        $rows[] = ['ChildID' => $c['ChildID'], 'Cname' => $c['Cname'], 'Cdateofbirth' => $c['Cdateofbirth'],
                   'Cgender' => $c['Cgender'], 'screenings' => count($screenings),
                   'latest_risk' => $screenings ? $screenings[0]['SRriskLevel'] : null];
    }
    usort($rows, fn($a, $b) => strcasecmp($a['Cname'], $b['Cname']));
    return $rows;
}

function repoChild(int $id)
{
    $parents = [];
    foreach (S()['parents'] as $p) { $parents[$p['Pemail']] = $p; }
    foreach (S()['children'] as $c) {
        if ($c['ChildID'] != $id || !isset($parents[$c['CPemail']])) { continue; }
        $count = count(array_filter(S()['screenings'], fn($s) => $s['SChildID'] == $id));
        return $c + ['Pname' => $parents[$c['CPemail']]['Pname'], 'Pemail' => $c['CPemail'], 'screenings' => $count];
    }
    return null;
}

function repoLatestScreening(int $childId)
{
    $rows = demoNewestFirst(array_values(array_filter(demoScreenings(), fn($s) => $s['ChildID'] == $childId)));
    if (!$rows) { return null; }
    $r = $rows[0];
    return ['ScreeningID' => $r['ScreeningID'], 'SscreeningDate' => $r['SscreeningDate'],
            'SRscore' => $r['SRscore'], 'SRriskLevel' => $r['SRriskLevel']];
}

// ============================ Screening records and history ============================

function repoScreeningRecords(string $start, string $end, string $risk): array
{
    $rows = demoInRange(demoScreenings(), $start, $end);
    if ($risk !== '') {
        $rows = array_values(array_filter($rows, fn($r) => $r['SRriskLevel'] === $risk));
    }
    return demoNewestFirst($rows);
}

function repoChildrenForSelect(): array
{
    $parents = [];
    foreach (S()['parents'] as $p) { $parents[$p['Pemail']] = $p['Pname']; }
    $rows = [];
    foreach (S()['children'] as $c) {
        $rows[] = ['ChildID' => $c['ChildID'], 'Cname' => $c['Cname'], 'Pname' => $parents[$c['CPemail']] ?? ''];
    }
    usort($rows, fn($a, $b) => strcasecmp($a['Cname'], $b['Cname']));
    return $rows;
}

function repoScreeningsOfChild(int $childId): array
{
    $rows = demoNewestFirst(array_values(array_filter(demoScreenings(), fn($s) => $s['ChildID'] == $childId)));
    return array_map(fn($r) => ['ScreeningID' => $r['ScreeningID'], 'SscreeningDate' => $r['SscreeningDate'],
                                'SRscore' => $r['SRscore'], 'SRriskLevel' => $r['SRriskLevel']], $rows);
}

function repoScreeningOfChild(int $screeningId, int $childId)
{
    foreach (repoScreeningsOfChild($childId) as $s) {
        if ($s['ScreeningID'] == $screeningId) { return $s; }
    }
    return null;
}

function repoAnswers(int $screeningId): array
{
    $questions = [];
    foreach (S()['questions'] as $q) { $questions[$q['QuestionID']] = $q; }
    $rows = [];
    foreach (S()['answers'] as $a) {
        if ($a['SAScreeningID'] != $screeningId || !isset($questions[$a['SAQuestionID']])) { continue; }
        $q = $questions[$a['SAQuestionID']];
        $rows[] = ['num' => $q['SQquestionNumber'], 'text' => $q['SQquestionText'], 'answer' => $a['SAanswerValue']];
    }
    usort($rows, fn($a, $b) => $a['num'] <=> $b['num']);
    return $rows;
}

// ============================ Recommendation notes ============================

function repoScreeningOptions(int $limit): array
{
    $rows = array_map(fn($r) => ['ScreeningID' => $r['ScreeningID'], 'SscreeningDate' => $r['SscreeningDate'],
                                 'Cname' => $r['Cname'], 'Pname' => $r['Pname'], 'SRriskLevel' => $r['SRriskLevel']],
                      demoNewestFirst(demoScreenings()));
    return array_slice($rows, 0, $limit);
}

function repoScreeningOwner(int $screeningId)
{
    foreach (demoScreenings() as $s) {
        if ($s['ScreeningID'] == $screeningId) {
            return ['ScreeningID' => $s['ScreeningID'], 'Cname' => $s['Cname'], 'CPemail' => $s['Pemail']];
        }
    }
    return null;
}

function repoParentsList(): array
{
    $rows = array_map(fn($p) => ['Pemail' => $p['Pemail'], 'Pname' => $p['Pname']], S()['parents']);
    usort($rows, fn($a, $b) => strcasecmp($a['Pname'], $b['Pname']));
    return $rows;
}

function repoNotes(string $status, string $parentEmail): array
{
    $screenings = [];
    foreach (demoScreenings() as $s) { $screenings[$s['ScreeningID']] = $s; }
    $rows = [];
    foreach (S()['notes'] as $n) {
        if ($status !== '' && $n['DeliveryStatus'] !== $status) { continue; }
        if ($parentEmail !== '' && $n['NPemail'] !== $parentEmail) { continue; }
        $s = $screenings[$n['NScreeningID']] ?? null;
        if (!$s) { continue; }
        $rows[] = ['NoteID' => $n['NoteID'], 'NoteMessage' => $n['NoteMessage'], 'SentDateTime' => $n['SentDateTime'],
                   'DeliveryStatus' => $n['DeliveryStatus'], 'NScreeningID' => $n['NScreeningID'],
                   'Pname' => $s['Pname'], 'NPemail' => $n['NPemail'], 'Cname' => $s['Cname'],
                   'SscreeningDate' => $s['SscreeningDate'], 'SRriskLevel' => $s['SRriskLevel']];
    }
    usort($rows, fn($a, $b) => [$b['SentDateTime'], $b['NoteID']] <=> [$a['SentDateTime'], $a['NoteID']]);
    return $rows;
}

function repoAddNote(string $admin, string $parentEmail, int $screeningId, string $message): void
{
    demoUpdate(function ($data) use ($admin, $parentEmail, $screeningId, $message) {
        $id = $data['next']['NoteID']++;
        $data['notes'][] = ['NoteID' => $id, 'NAusername' => $admin, 'NPemail' => $parentEmail,
                            'NScreeningID' => $screeningId, 'NoteMessage' => $message,
                            'SentDateTime' => date('Y-m-d H:i:s'), 'DeliveryStatus' => 'Sent'];
        return $data;
    });
}

function repoNoteStatus(int $noteId)
{
    foreach (S()['notes'] as $n) {
        if ($n['NoteID'] == $noteId) { return $n['DeliveryStatus']; }
    }
    return null;
}

function repoDeleteNote(int $noteId): void
{
    demoUpdate(function ($data) use ($noteId) {
        $data['notes'] = array_values(array_filter($data['notes'], fn($n) => $n['NoteID'] != $noteId));
        return $data;
    });
}

function repoNotesForParent(int $screeningId, string $parentEmail): array
{
    $rows = [];
    foreach (S()['notes'] as $n) {
        if ($n['NScreeningID'] == $screeningId && $n['NPemail'] === $parentEmail) {
            $rows[] = ['NoteID' => $n['NoteID'], 'NoteMessage' => $n['NoteMessage'], 'SentDateTime' => $n['SentDateTime']];
        }
    }
    usort($rows, fn($a, $b) => strcmp($b['SentDateTime'], $a['SentDateTime']));
    return $rows;
}

function repoMarkNotesRead(int $screeningId, string $parentEmail): void
{
    demoUpdate(function ($data) use ($screeningId, $parentEmail) {
        foreach ($data['notes'] as &$n) {
            if ($n['NScreeningID'] == $screeningId && $n['NPemail'] === $parentEmail && $n['DeliveryStatus'] === 'Sent') {
                $n['DeliveryStatus'] = 'Read';
            }
        }
        return $data;
    });
}

// ============================ Reports ============================

function repoReports(string $admin): array
{
    $rows = array_values(array_filter(S()['reports'], fn($r) => $r['RAusername'] === $admin));
    usort($rows, fn($a, $b) => [$b['GeneratedDateTime'], $b['ReportID']] <=> [$a['GeneratedDateTime'], $a['ReportID']]);
    return $rows;
}

function repoReport(int $id, string $admin)
{
    foreach (S()['reports'] as $r) {
        if ($r['ReportID'] == $id && $r['RAusername'] === $admin) { return $r; }
    }
    return null;
}

function repoAddReport(string $admin, string $type, string $format, string $start, string $end): int
{
    $newId = 0;
    demoUpdate(function ($data) use ($admin, $type, $format, $start, $end, &$newId) {
        $newId = $data['next']['ReportID']++;
        $data['reports'][] = ['ReportID' => $newId, 'RAusername' => $admin, 'ReportType' => $type, 'ReportFormat' => $format,
                              'StartDate' => $start, 'EndDate' => $end, 'GeneratedDateTime' => date('Y-m-d H:i:s')];
        return $data;
    });
    return $newId;
}

function repoDeleteReport(int $id, string $admin): void
{
    demoUpdate(function ($data) use ($id, $admin) {
        $data['reports'] = array_values(array_filter($data['reports'],
            fn($r) => !($r['ReportID'] == $id && $r['RAusername'] === $admin)));
        return $data;
    });
}

function repoReportScreeningRows(string $start, string $end): array
{
    $rows = demoInRange(demoScreenings(), $start, $end);
    usort($rows, fn($a, $b) => [$a['SscreeningDate'], $a['ScreeningID']] <=> [$b['SscreeningDate'], $b['ScreeningID']]);
    return array_map(fn($r) => ['ScreeningID' => $r['ScreeningID'], 'SscreeningDate' => $r['SscreeningDate'],
                                'Cname' => $r['Cname'], 'Pname' => $r['Pname'],
                                'SRscore' => $r['SRscore'], 'SRriskLevel' => $r['SRriskLevel']], $rows);
}

// ============================ Screening Questions ============================

function repoQuestions(): array
{
    $data = S();
    $usedCounts = [];
    foreach ($data['answers'] as $a) {
        $qid = (int)$a['SAQuestionID'];
        $usedCounts[$qid] = ($usedCounts[$qid] ?? 0) + 1;
    }

    $rows = [];
    foreach ($data['questions'] as $q) {
        $qid = (int)$q['QuestionID'];
        $rows[] = [
            'QuestionID'       => $qid,
            'SQquestionNumber' => (int)$q['SQquestionNumber'],
            'SQquestionText'   => $q['SQquestionText'],
            'SQactiveStatus'   => $q['SQactiveStatus'] ?? 'Active',
            'SQAusername'      => $q['SQAusername'] ?? 'admin',
            'used_count'       => $usedCounts[$qid] ?? 0,
        ];
    }

    usort($rows, fn($a, $b) => $a['SQquestionNumber'] <=> $b['SQquestionNumber']);
    return $rows;
}

function repoQuestion(int $id): ?array
{
    foreach (S()['questions'] as $q) {
        if ((int)$q['QuestionID'] === $id) {
            return [
                'QuestionID'       => (int)$q['QuestionID'],
                'SQquestionNumber' => (int)$q['SQquestionNumber'],
                'SQquestionText'   => $q['SQquestionText'],
                'SQactiveStatus'   => $q['SQactiveStatus'] ?? 'Active',
                'SQAusername'      => $q['SQAusername'] ?? 'admin',
            ];
        }
    }
    return null;
}

function repoQuestionNumberExists(int $number, int $excludeId = 0): bool
{
    foreach (S()['questions'] as $q) {
        if ((int)$q['SQquestionNumber'] === $number && (int)$q['QuestionID'] !== $excludeId) {
            return true;
        }
    }
    return false;
}

function repoSaveQuestion(int $id, int $number, string $text, string $status, string $admin): void
{
    demoUpdate(function ($data) use ($id, $number, $text, $status, $admin) {
        if ($id > 0) {
            foreach ($data['questions'] as &$q) {
                if ((int)$q['QuestionID'] === $id) {
                    $q['SQquestionNumber'] = $number;
                    $q['SQquestionText']   = $text;
                    $q['SQactiveStatus']   = $status;
                    $q['SQAusername']      = $admin;
                    break;
                }
            }
            unset($q);
        } else {
            if (isset($data['next']['QuestionID'])) {
                $newId = (int)$data['next']['QuestionID']++;
            } else {
                $maxId = 0;
                foreach ($data['questions'] as $item) {
                    if ((int)$item['QuestionID'] > $maxId) {
                        $maxId = (int)$item['QuestionID'];
                    }
                }
                $newId = $maxId + 1;
                $data['next']['QuestionID'] = $newId + 1;
            }

            $data['questions'][] = [
                'QuestionID'       => $newId,
                'SQquestionNumber' => $number,
                'SQquestionText'   => $text,
                'SQactiveStatus'   => $status,
                'SQAusername'      => $admin,
            ];
        }
        return $data;
    });
}

function repoToggleQuestion(int $id, string $admin): ?string
{
    $newStatus = null;
    demoUpdate(function ($data) use ($id, $admin, &$newStatus) {
        foreach ($data['questions'] as &$q) {
            if ((int)$q['QuestionID'] === $id) {
                $current = $q['SQactiveStatus'] ?? 'Active';
                $newStatus = ($current === 'Active') ? 'Inactive' : 'Active';
                $q['SQactiveStatus'] = $newStatus;
                $q['SQAusername']    = $admin;
                break;
            }
        }
        unset($q);
        return $data;
    });
    return $newStatus;
}

function repoDeleteQuestion(int $id): bool
{
    foreach (S()['answers'] as $a) {
        if ((int)$a['SAQuestionID'] === $id) {
            return false; // Business Rule 6: cannot delete a question already used in answers
        }
    }

    demoUpdate(function ($data) use ($id) {
        $data['questions'] = array_values(array_filter(
            $data['questions'],
            fn($q) => (int)$q['QuestionID'] !== $id
        ));
        return $data;
    });
    return true;
}