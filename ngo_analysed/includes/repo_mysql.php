<?php
/*
 * repo_mysql.php  -  gets every piece of data from the MySQL database.
 * Used when DATA_MODE is 'mysql'. Each function has ONE job and contains its SQL query.
 * Table and column names follow the Local ERD (Parent, Child, Screening, ...).
 */
require_once __DIR__ . '/db.php';          // creates the database connection $pdo

// ============================ Statistics (dashboard) ============================

function repoCountParents(): int
{
    global $pdo;
    return (int)dbValue($pdo, 'SELECT COUNT(*) FROM Parent');
}

function repoCountChildren(): int
{
    global $pdo;
    return (int)dbValue($pdo, 'SELECT COUNT(*) FROM Child');
}

// (f) number of screenings in a date range
function repoCountScreenings(string $start, string $end): int
{
    global $pdo;
    return (int)dbValue($pdo,
        'SELECT COUNT(*) FROM Screening WHERE SscreeningDate BETWEEN :start AND :end',
        [':start' => $start, ':end' => $end]);
}

// (g) number of screenings for each risk level
function repoRiskCounts(string $start, string $end): array
{
    global $pdo;
    $rows = dbRows($pdo,
        'SELECT r.SRriskLevel AS risk, COUNT(*) AS total
           FROM Screening s
           JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SscreeningDate BETWEEN :start AND :end
          GROUP BY r.SRriskLevel', [':start' => $start, ':end' => $end]);
    $risk = ['Low' => 0, 'Moderate' => 0, 'High' => 0];
    foreach ($rows as $row) {
        $risk[$row['risk']] = (int)$row['total'];
    }
    return $risk;
}

// (j) screenings and average score for each month
function repoMonthlyStats(string $start, string $end): array
{
    global $pdo;
    $rows = dbRows($pdo,
        "SELECT DATE_FORMAT(s.SscreeningDate, '%Y-%m') AS ym,
                COUNT(*)                 AS total,
                ROUND(AVG(r.SRscore), 1) AS avg_score
           FROM Screening s
           JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SscreeningDate BETWEEN :start AND :end
          GROUP BY ym
          ORDER BY ym", [':start' => $start, ':end' => $end]);
    foreach ($rows as &$row) {
        $row['total']     = (int)$row['total'];
        $row['avg_score'] = (float)$row['avg_score'];
    }
    return $rows;
}

// (i) children whose LATEST screening is High risk
function repoHighRiskChildren(): array
{
    global $pdo;
    return dbRows($pdo,
        "SELECT c.ChildID, c.Cname, p.Pname, s.SscreeningDate, r.SRscore, s.ScreeningID
           FROM Child c
           JOIN Parent p           ON p.Pemail = c.CPemail
           JOIN Screening s        ON s.SChildID = c.ChildID
           JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SscreeningDate = (SELECT MAX(s2.SscreeningDate) FROM Screening s2 WHERE s2.SChildID = c.ChildID)
            AND r.SRriskLevel = 'High'
          ORDER BY s.SscreeningDate DESC");
}

// (l) children with no screening in the date range
function repoNotScreened(string $start, string $end): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT c.ChildID, c.Cname, p.Pname
           FROM Child c
           JOIN Parent p ON p.Pemail = c.CPemail
          WHERE c.ChildID NOT IN (SELECT SChildID FROM Screening WHERE SscreeningDate BETWEEN :start AND :end)
          ORDER BY c.Cname', [':start' => $start, ':end' => $end]);
}

// (k) Yes / No answers for each question
function repoQuestionStats(string $start, string $end): array
{
    global $pdo;
    return dbRows($pdo,
        "SELECT q.SQquestionNumber AS num, q.SQquestionText AS text,
                SUM(CASE WHEN a.SAanswerValue = 'Yes' THEN 1 ELSE 0 END) AS yes_count,
                SUM(CASE WHEN a.SAanswerValue = 'No'  THEN 1 ELSE 0 END) AS no_count
           FROM Screening_Question q
           LEFT JOIN (SELECT a2.*
                        FROM Screening_Answer a2
                        JOIN Screening s ON s.ScreeningID = a2.SAScreeningID
                       WHERE s.SscreeningDate BETWEEN :start AND :end) a
                  ON a.SAQuestionID = q.QuestionID
          GROUP BY q.QuestionID, q.SQquestionNumber, q.SQquestionText
          ORDER BY q.SQquestionNumber", [':start' => $start, ':end' => $end]);
}

// (o) activities by status (data of the Daily Routine module)
function repoActivityStats(): array
{
    global $pdo;
    return dbRows($pdo, 'SELECT ActivityStatus AS status, COUNT(*) AS total FROM Activity_Progress GROUP BY ActivityStatus ORDER BY ActivityStatus');
}

// activities by status, only inside a date range (for the Activity Summary report)
function repoActivityStatsInRange(string $start, string $end): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT ActivityStatus AS status, COUNT(*) AS total
           FROM Activity_Progress
          WHERE DATE(UpdateDateTime) BETWEEN :start AND :end
          GROUP BY ActivityStatus ORDER BY ActivityStatus', [':start' => $start, ':end' => $end]);
}

// ============================ Accounts ============================

// one list with every parent AND every child. $role: '' / 'Parent' / 'Child'. $q: name or Child ID
function repoAccounts(string $role, string $q): array
{
    global $pdo;
    // CONVERT ... COLLATE: the Parent and Child tables may use different collations, and MySQL
    // refuses to UNION text with different collations (error 1271).
    $sql = "SELECT * FROM (
                SELECT 'Parent' AS acc_role,
                       CONVERT(p.Pemail USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_ref,
                       CONVERT(p.Pname  USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_name,
                       NULL AS acc_child_id,
                       CONVERT(p.Pemail USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_parent_email
                  FROM Parent p
                UNION ALL
                SELECT 'Child',
                       CONVERT(CAST(c.ChildID AS CHAR) USING utf8mb4) COLLATE utf8mb4_general_ci,
                       CONVERT(c.Cname   USING utf8mb4) COLLATE utf8mb4_general_ci,
                       c.ChildID,
                       CONVERT(c.CPemail USING utf8mb4) COLLATE utf8mb4_general_ci
                  FROM Child c
            ) AS accounts";
    $conditions = [];
    $params     = [];
    if ($role !== '') {
        $conditions[]    = 'acc_role = :role';
        $params[':role'] = $role;
    }
    if ($q !== '') {
        $text = 'acc_name LIKE :like';
        $params[':like'] = '%' . $q . '%';
        if (ctype_digit($q)) {
            $text .= " OR acc_child_id = :cid1
                       OR (acc_role = 'Parent' AND acc_parent_email IN (SELECT CPemail FROM Child WHERE ChildID = :cid2))";
            $params[':cid1'] = (int)$q;
            $params[':cid2'] = (int)$q;
        }
        $conditions[] = '(' . $text . ')';
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY acc_name LIMIT 300';
    return dbRows($pdo, $sql, $params);
}

function repoParent(string $email)
{
    global $pdo;
    return dbRow($pdo, 'SELECT * FROM Parent WHERE Pemail = :id', [':id' => $email]);
}

// children of one parent + number of screenings + latest risk level
function repoChildrenOfParent(string $email): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT c.ChildID, c.Cname, c.Cdateofbirth, c.Cgender,
                (SELECT COUNT(*) FROM Screening s WHERE s.SChildID = c.ChildID) AS screenings,
                (SELECT r.SRriskLevel
                   FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
                  WHERE s.SChildID = c.ChildID
                  ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC LIMIT 1) AS latest_risk
           FROM Child c WHERE c.CPemail = :id ORDER BY c.Cname', [':id' => $email]);
}

// one child + the parent's name and email + number of screenings
function repoChild(int $id)
{
    global $pdo;
    return dbRow($pdo,
        'SELECT c.*, p.Pname, p.Pemail,
                (SELECT COUNT(*) FROM Screening s WHERE s.SChildID = c.ChildID) AS screenings
           FROM Child c JOIN Parent p ON p.Pemail = c.CPemail
          WHERE c.ChildID = :id', [':id' => $id]);
}

function repoLatestScreening(int $childId)
{
    global $pdo;
    return dbRow($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, r.SRscore, r.SRriskLevel
           FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SChildID = :id ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC LIMIT 1',
        [':id' => $childId]);
}

// ============================ Screening records and history ============================

// (c) screening records in a date range, optional risk level ('' = all)
function repoScreeningRecords(string $start, string $end, string $risk): array
{
    global $pdo;
    $sql = 'SELECT s.ScreeningID, s.SscreeningDate, c.ChildID, c.Cname, p.Pname, p.Pemail,
                   r.SRscore, r.SRriskLevel
              FROM Screening s
              JOIN Child c            ON c.ChildID = s.SChildID
              JOIN Parent p           ON p.Pemail  = c.CPemail
              JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
             WHERE s.SscreeningDate BETWEEN :start AND :end';
    $params = [':start' => $start, ':end' => $end];
    if ($risk !== '') {
        $sql .= ' AND r.SRriskLevel = :risk';
        $params[':risk'] = $risk;
    }
    $sql .= ' ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC';
    return dbRows($pdo, $sql, $params);
}

function repoChildrenForSelect(): array
{
    global $pdo;
    return dbRows($pdo, 'SELECT c.ChildID, c.Cname, p.Pname FROM Child c JOIN Parent p ON p.Pemail = c.CPemail ORDER BY c.Cname');
}

// (d) screening history of one child, newest first
function repoScreeningsOfChild(int $childId): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, r.SRscore, r.SRriskLevel
           FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SChildID = :id ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC', [':id' => $childId]);
}

function repoScreeningOfChild(int $screeningId, int $childId)
{
    global $pdo;
    return dbRow($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, r.SRscore, r.SRriskLevel
           FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.ScreeningID = :sid AND s.SChildID = :cid', [':sid' => $screeningId, ':cid' => $childId]);
}

// (e) every answer of a screening with its question
function repoAnswers(int $screeningId): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT q.SQquestionNumber AS num, q.SQquestionText AS text, a.SAanswerValue AS answer
           FROM Screening_Answer a
           JOIN Screening_Question q ON q.QuestionID = a.SAQuestionID
          WHERE a.SAScreeningID = :sid ORDER BY q.SQquestionNumber', [':sid' => $screeningId]);
}

// ============================ Recommendation notes ============================

function repoScreeningOptions(int $limit): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, c.Cname, p.Pname, r.SRriskLevel
           FROM Screening s
           JOIN Child c  ON c.ChildID = s.SChildID
           JOIN Parent p ON p.Pemail  = c.CPemail
           LEFT JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC LIMIT ' . (int)$limit);
}

// the child and the PARENT EMAIL of a screening (the parent receives the note)
function repoScreeningOwner(int $screeningId)
{
    global $pdo;
    return dbRow($pdo,
        'SELECT s.ScreeningID, c.Cname, c.CPemail
           FROM Screening s JOIN Child c ON c.ChildID = s.SChildID
          WHERE s.ScreeningID = :id', [':id' => $screeningId]);
}

function repoParentsList(): array
{
    global $pdo;
    return dbRows($pdo, 'SELECT Pemail, Pname FROM Parent ORDER BY Pname');
}

// (r)(s)(t) notes, filtered by delivery status and / or parent email ('' = no filter)
function repoNotes(string $status, string $parentEmail): array
{
    global $pdo;
    $sql = 'SELECT n.NoteID, n.NoteMessage, n.SentDateTime, n.DeliveryStatus, n.NScreeningID,
                   p.Pname, n.NPemail, c.Cname, s.SscreeningDate, r.SRriskLevel
              FROM Recommendation_Note n
              JOIN Parent p    ON p.Pemail = n.NPemail
              JOIN Screening s ON s.ScreeningID = n.NScreeningID
              JOIN Child c     ON c.ChildID = s.SChildID
              LEFT JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID';
    $conditions = [];
    $params     = [];
    if ($status !== '') {
        $conditions[]      = 'n.DeliveryStatus = :status';
        $params[':status'] = $status;
    }
    if ($parentEmail !== '') {
        $conditions[]      = 'n.NPemail = :parent';
        $params[':parent'] = $parentEmail;
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY n.SentDateTime DESC, n.NoteID DESC';
    return dbRows($pdo, $sql, $params);
}

function repoAddNote(string $admin, string $parentEmail, int $screeningId, string $message): void
{
    global $pdo;
    $stmt = $pdo->prepare(
        "INSERT INTO Recommendation_Note (NAusername, NPemail, NScreeningID, NoteMessage, SentDateTime, DeliveryStatus)
         VALUES (:admin, :parent, :screening, :msg, NOW(), 'Sent')");
    $stmt->execute([':admin' => $admin, ':parent' => $parentEmail, ':screening' => $screeningId, ':msg' => $message]);
}

function repoNoteStatus(int $noteId)
{
    global $pdo;
    $status = dbValue($pdo, 'SELECT DeliveryStatus FROM Recommendation_Note WHERE NoteID = :id', [':id' => $noteId]);
    return $status === false ? null : $status;
}

function repoDeleteNote(int $noteId): void
{
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM Recommendation_Note WHERE NoteID = :id');
    $stmt->execute([':id' => $noteId]);
}

// PARENT side: the notes of one screening that belong to one parent
function repoNotesForParent(int $screeningId, string $parentEmail): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT NoteID, NoteMessage, SentDateTime FROM Recommendation_Note
          WHERE NScreeningID = :sid AND NPemail = :parent ORDER BY SentDateTime DESC',
        [':sid' => $screeningId, ':parent' => $parentEmail]);
}

function repoMarkNotesRead(int $screeningId, string $parentEmail): void
{
    global $pdo;
    $stmt = $pdo->prepare(
        "UPDATE Recommendation_Note SET DeliveryStatus = 'Read'
          WHERE NScreeningID = :sid AND NPemail = :parent AND DeliveryStatus = 'Sent'");
    $stmt->execute([':sid' => $screeningId, ':parent' => $parentEmail]);
}

// ============================ Reports ============================

function repoReports(string $admin): array
{
    global $pdo;
    return dbRows($pdo, 'SELECT * FROM Report WHERE RAusername = :admin ORDER BY GeneratedDateTime DESC, ReportID DESC',
                  [':admin' => $admin]);
}

function repoReport(int $id, string $admin)
{
    global $pdo;
    return dbRow($pdo, 'SELECT * FROM Report WHERE ReportID = :id AND RAusername = :admin',
                 [':id' => $id, ':admin' => $admin]);
}

function repoAddReport(string $admin, string $type, string $format, string $start, string $end): int
{
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO Report (RAusername, ReportType, ReportFormat, StartDate, EndDate, GeneratedDateTime)
         VALUES (:admin, :type, :format, :start, :end, NOW())');
    $stmt->execute([':admin' => $admin, ':type' => $type, ':format' => $format, ':start' => $start, ':end' => $end]);
    return (int)$pdo->lastInsertId();
}

function repoDeleteReport(int $id, string $admin): void
{
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM Report WHERE ReportID = :id AND RAusername = :admin');
    $stmt->execute([':id' => $id, ':admin' => $admin]);
}

// rows for the "Screening Records" report
function repoReportScreeningRows(string $start, string $end): array
{
    global $pdo;
    return dbRows($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, c.Cname, p.Pname, r.SRscore, r.SRriskLevel
           FROM Screening s
           JOIN Child c            ON c.ChildID = s.SChildID
           JOIN Parent p           ON p.Pemail  = c.CPemail
           JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SscreeningDate BETWEEN :start AND :end
          ORDER BY s.SscreeningDate, s.ScreeningID', [':start' => $start, ':end' => $end]);
}

// ============================ Screening Questions ============================

function repoQuestions(): array
{
    global $pdo;
    require_once __DIR__ . '/db.php';
    return dbRows($pdo,
        'SELECT q.*,
                (SELECT COUNT(*) FROM Screening_Answer a WHERE a.SAQuestionID = q.QuestionID) AS used_count
           FROM Screening_Question q
          ORDER BY q.SQquestionNumber');
}

function repoQuestion(int $id): ?array
{
    global $pdo;
    require_once __DIR__ . '/db.php';
    $row = dbRow($pdo, 'SELECT * FROM Screening_Question WHERE QuestionID = :id', [':id' => $id]);
    return $row ?: null;
}

function repoQuestionNumberExists(int $number, int $excludeId = 0): bool
{
    global $pdo;
    require_once __DIR__ . '/db.php';
    $count = (int)dbValue($pdo,
        'SELECT COUNT(*) FROM Screening_Question WHERE SQquestionNumber = :n AND QuestionID <> :id',
        [':n' => $number, ':id' => $excludeId]);
    return $count > 0;
}

function repoSaveQuestion(int $id, int $number, string $text, string $status, string $admin): void
{
    global $pdo;
    require_once __DIR__ . '/db.php';
    if ($id > 0) {
        $stmt = $pdo->prepare(
            'UPDATE Screening_Question
                SET SQquestionNumber = :n, SQquestionText = :t, SQactiveStatus = :s, SQAusername = :a
              WHERE QuestionID = :id');
        $stmt->execute([':n' => $number, ':t' => $text, ':s' => $status, ':a' => $admin, ':id' => $id]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO Screening_Question (SQquestionNumber, SQquestionText, SQactiveStatus, SQAusername)
             VALUES (:n, :t, :s, :a)');
        $stmt->execute([':n' => $number, ':t' => $text, ':s' => $status, ':a' => $admin]);
    }
}

function repoToggleQuestion(int $id, string $admin): ?string
{
    global $pdo;
    require_once __DIR__ . '/db.php';
    $current = dbValue($pdo, 'SELECT SQactiveStatus FROM Screening_Question WHERE QuestionID = :id', [':id' => $id]);
    if (!$current) {
        return null;
    }
    $new  = ($current === 'Active') ? 'Inactive' : 'Active';
    $stmt = $pdo->prepare('UPDATE Screening_Question SET SQactiveStatus = :s, SQAusername = :a WHERE QuestionID = :id');
    $stmt->execute([':s' => $new, ':a' => $admin, ':id' => $id]);
    return $new;
}

function repoDeleteQuestion(int $id): bool
{
    global $pdo;
    require_once __DIR__ . '/db.php';
    $used = (int)dbValue($pdo, 'SELECT COUNT(*) FROM Screening_Answer WHERE SAQuestionID = :id', [':id' => $id]);
    if ($used > 0) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM Screening_Question WHERE QuestionID = :id');
    $stmt->execute([':id' => $id]);
    return true;
}