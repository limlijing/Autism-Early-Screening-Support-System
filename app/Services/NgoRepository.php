<?php

namespace App\Services;

use DateTime;
use Illuminate\Support\Facades\DB;

/**
 * NGO Dashboard & Analytics repository querying exact PDF Data Dictionary tables:
 * User, Parent, NGO_Administrator, Child, Screening, Screening_Question,
 * Screening_Answer, Screening_Result, Recommendation_Note, Activity_Progress, Report.
 */
class NgoRepository
{
    // ============================ Internal DB Helpers ============================

    private function value(string $sql, array $params = [])
    {
        return DB::scalar($sql, $params);
    }

    private function rows(string $sql, array $params = []): array
    {
        return array_map(fn ($row) => (array) $row, DB::select($sql, $params));
    }

    private function row(string $sql, array $params = []): ?array
    {
        $row = DB::selectOne($sql, $params);
        return $row ? (array) $row : null;
    }

    private function riskCaseSql(string $col = 'sr.SRriskLevel'): string
    {
        return "CASE
            WHEN LOWER({$col}) LIKE 'low%' THEN 'Low'
            WHEN LOWER({$col}) LIKE 'mod%' OR LOWER({$col}) LIKE 'med%' THEN 'Moderate'
            WHEN LOWER({$col}) LIKE 'high%' THEN 'High'
            ELSE COALESCE({$col}, 'Low')
        END";
    }

    private function resolveAdminUsername(int|string $admin): string
    {
        if (is_string($admin) && $admin !== '' && !ctype_digit($admin)) {
            $exists = $this->value(
                'SELECT Ausername FROM NGO_Administrator WHERE Ausername = :u LIMIT 1',
                [':u' => $admin]
            );
            if ($exists) {
                return (string) $exists;
            }
        }

        $userId = is_int($admin) || ctype_digit((string) $admin)
            ? (int) $admin
            : (int) (auth()->id() ?: 0);

        if ($userId > 0) {
            $username = $this->value(
                'SELECT Ausername FROM NGO_Administrator WHERE UserID = :uid LIMIT 1',
                [':uid' => $userId]
            );
            if ($username) {
                return (string) $username;
            }
        }

        $fallback = $this->value('SELECT Ausername FROM NGO_Administrator LIMIT 1');
        return (string) ($fallback ?: 'admin1');
    }

    // ============================ Statistics (Dashboard) ============================

    public function countParents(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM Parent');
    }

    public function countChildren(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM Child');
    }

    public function countScreenings(string $start, string $end): int
    {
        return (int) $this->value(
            'SELECT COUNT(*) FROM Screening WHERE DATE(SscreeningDate) BETWEEN :start AND :end',
            [':start' => $start, ':end' => $end]
        );
    }

    public function riskCounts(string $start, string $end): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        $rows = $this->rows(
            "SELECT {$riskExpr} AS risk, COUNT(*) AS total
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
              WHERE DATE(s.SscreeningDate) BETWEEN :start AND :end
              GROUP BY risk",
            [':start' => $start, ':end' => $end]
        );

        $risk = ['Low' => 0, 'Moderate' => 0, 'High' => 0];
        foreach ($rows as $row) {
            if (isset($risk[$row['risk']])) {
                $risk[$row['risk']] = (int) $row['total'];
            }
        }
        return $risk;
    }

    public function monthlyStats(string $start, string $end): array
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $monthSql = "strftime('%Y-%m', s.SscreeningDate)";
        } else {
            $monthSql = "DATE_FORMAT(s.SscreeningDate, '%Y-%m')";
        }

        $rows = $this->rows(
            "SELECT {$monthSql} AS ym,
                    COUNT(*)                    AS total,
                    ROUND(AVG(sr.SRscore), 1)   AS avg_score
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
              WHERE DATE(s.SscreeningDate) BETWEEN :start AND :end
              GROUP BY ym
              ORDER BY ym",
            [':start' => $start, ':end' => $end]
        );

        foreach ($rows as &$row) {
            $row['total']     = (int) $row['total'];
            $row['avg_score'] = (float) $row['avg_score'];
        }
        return $rows;
    }

    public function highRiskChildren(): array
    {
        return $this->rows(
            "SELECT c.ChildID               AS ChildID,
                    c.Cname                 AS Cname,
                    p.Pname                 AS Pname,
                    DATE(s.SscreeningDate)  AS SscreeningDate,
                    sr.SRscore              AS SRscore,
                    s.ScreeningID           AS ScreeningID
               FROM Child c
               JOIN Parent p            ON p.Pemail = c.Pemail
               JOIN Screening s         ON s.ChildID = c.ChildID
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
              WHERE s.ScreeningID = (
                        SELECT s2.ScreeningID
                          FROM Screening s2
                         WHERE s2.ChildID = c.ChildID
                         ORDER BY s2.SscreeningDate DESC, s2.ScreeningID DESC
                         LIMIT 1
                    )
                AND LOWER(sr.SRriskLevel) LIKE 'high%'
              ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC"
        );
    }

    public function notScreened(string $start, string $end): array
    {
        return $this->rows(
            'SELECT c.ChildID AS ChildID,
                    c.Cname   AS Cname,
                    p.Pname   AS Pname
               FROM Child c
               JOIN Parent p ON p.Pemail = c.Pemail
              WHERE c.ChildID NOT IN (
                        SELECT ChildID
                          FROM Screening
                         WHERE DATE(SscreeningDate) BETWEEN :start AND :end
                    )
              ORDER BY c.Cname',
            [':start' => $start, ':end' => $end]
        );
    }

    public function questionStats(string $start, string $end): array
    {
        return $this->rows(
            "SELECT q.QuestionNumber AS num,
                    q.SQquestionText AS text,
                    SUM(CASE WHEN LOWER(CAST(a.SAanswerValue AS CHAR)) IN ('yes', '1', 'true') THEN 1 ELSE 0 END) AS yes_count,
                    SUM(CASE WHEN LOWER(CAST(a.SAanswerValue AS CHAR)) IN ('no', '0', 'false') THEN 1 ELSE 0 END) AS no_count
               FROM Screening_Question q
               LEFT JOIN (
                        SELECT a2.*
                          FROM Screening_Answer a2
                          JOIN Screening s ON s.ScreeningID = a2.ScreeningID
                         WHERE DATE(s.SscreeningDate) BETWEEN :start AND :end
                    ) a ON a.QuestionID = q.QuestionID
              GROUP BY q.QuestionID, q.QuestionNumber, q.SQquestionText
              ORDER BY q.QuestionNumber",
            [':start' => $start, ':end' => $end]
        );
    }

    public function activityStats(): array
    {
        return $this->rows(
            'SELECT ActivityStatus AS status, COUNT(*) AS total
               FROM Activity_Progress
              GROUP BY ActivityStatus
              ORDER BY ActivityStatus'
        );
    }

    public function activityStatsInRange(string $start, string $end): array
    {
        return $this->rows(
            'SELECT ActivityStatus AS status, COUNT(*) AS total
               FROM Activity_Progress
              WHERE DATE(UpdateDateTime) BETWEEN :start AND :end
              GROUP BY ActivityStatus
              ORDER BY ActivityStatus',
            [':start' => $start, ':end' => $end]
        );
    }

    // ============================ Accounts ============================

    public function accounts(string $role, string $q): array
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        if ($isSqlite) {
            $sql = "SELECT * FROM (
                        SELECT 'Parent' AS acc_role,
                               p.Pemail AS acc_ref,
                               p.Pname  AS acc_name,
                               NULL     AS acc_child_id,
                               p.Pemail AS acc_parent_email
                          FROM Parent p
                        UNION ALL
                        SELECT 'Child',
                               CAST(c.ChildID AS TEXT),
                               c.Cname,
                               c.ChildID,
                               c.Pemail
                          FROM Child c
                    ) AS accounts";
        } else {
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
                               CONVERT(c.Cname USING utf8mb4) COLLATE utf8mb4_general_ci,
                               c.ChildID,
                               CONVERT(c.Pemail USING utf8mb4) COLLATE utf8mb4_general_ci
                          FROM Child c
                    ) AS accounts";
        }

        $conditions = [];
        $params     = [];

        if ($role !== '') {
            $conditions[]    = 'acc_role = :role';
            $params[':role'] = $role;
        }

        if ($q !== '') {
            $text            = 'acc_name LIKE :like';
            $params[':like'] = '%' . $q . '%';
            if (ctype_digit($q)) {
                $text .= " OR acc_child_id = :cid1
                           OR (acc_role = 'Parent' AND acc_parent_email IN (
                                   SELECT c2.Pemail
                                     FROM Child c2
                                    WHERE c2.ChildID = :cid2
                              ))";
                $params[':cid1'] = (int) $q;
                $params[':cid2'] = (int) $q;
            }
            $conditions[] = '(' . $text . ')';
        }

        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY acc_name LIMIT 300';

        return $this->rows($sql, $params);
    }

    public function parent(string $email): ?array
    {
        return $this->row(
            'SELECT p.UserID         AS user_id,
                    p.Pname          AS Pname,
                    p.Pemail         AS Pemail,
                    p.Pemailverified AS Pemailverified,
                    p.Paddress       AS address,
                    p.Poccupation    AS occupation,
                    p.PMyKad         AS PMyKad
               FROM Parent p
              WHERE p.Pemail = :id',
            [':id' => $email]
        );
    }

    public function childrenOfParent(string $email): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->rows(
            "SELECT c.ChildID      AS ChildID,
                    c.Cname        AS Cname,
                    c.Cdateofbirth AS Cdateofbirth,
                    c.Cgender      AS Cgender,
                    c.Crace        AS Crace,
                    (SELECT COUNT(*) FROM Screening s WHERE s.ChildID = c.ChildID) AS screenings,
                    (SELECT {$riskExpr}
                       FROM Screening s
                       JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
                      WHERE s.ChildID = c.ChildID
                      ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC
                      LIMIT 1) AS latest_risk
               FROM Child c
              WHERE c.Pemail = :id
              ORDER BY c.Cname",
            [':id' => $email]
        );
    }

    public function child(int $id): ?array
    {
        return $this->row(
            'SELECT c.ChildID      AS ChildID,
                    c.Cname        AS Cname,
                    c.Cdateofbirth AS Cdateofbirth,
                    c.Cgender      AS Cgender,
                    c.CMykad       AS CMykad,
                    c.Crace        AS Crace,
                    c.Cnotes       AS Cnotes,
                    p.Pname        AS Pname,
                    p.Pemail       AS Pemail,
                    (SELECT COUNT(*) FROM Screening s WHERE s.ChildID = c.ChildID) AS screenings
               FROM Child c
               JOIN Parent p ON p.Pemail = c.Pemail
              WHERE c.ChildID = :id',
            [':id' => $id]
        );
    }

    public function latestScreening(int $childId): ?array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->row(
            "SELECT s.ScreeningID          AS ScreeningID,
                    DATE(s.SscreeningDate) AS SscreeningDate,
                    sr.SRscore             AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
              WHERE s.ChildID = :id
              ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC
              LIMIT 1",
            [':id' => $childId]
        );
    }

    // ============================ Screening Records & History ============================

    public function screeningRecords(string $start, string $end, string $risk): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        $sql = "SELECT s.ScreeningID          AS ScreeningID,
                       DATE(s.SscreeningDate) AS SscreeningDate,
                       c.ChildID              AS ChildID,
                       c.Cname                AS Cname,
                       p.Pname                AS Pname,
                       p.Pemail               AS Pemail,
                       sr.SRscore             AS SRscore,
                       {$riskExpr}            AS SRriskLevel
                  FROM Screening s
                  JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
                  JOIN Child c             ON c.ChildID = s.ChildID
                  JOIN Parent p            ON p.Pemail = c.Pemail
                 WHERE DATE(s.SscreeningDate) BETWEEN :start AND :end";
        $params = [':start' => $start, ':end' => $end];

        if ($risk === 'Low') {
            $sql .= " AND LOWER(sr.SRriskLevel) LIKE 'low%'";
        } elseif ($risk === 'Moderate') {
            $sql .= " AND (LOWER(sr.SRriskLevel) LIKE 'mod%' OR LOWER(sr.SRriskLevel) LIKE 'med%')";
        } elseif ($risk === 'High') {
            $sql .= " AND LOWER(sr.SRriskLevel) LIKE 'high%'";
        }

        $sql .= ' ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC';

        return $this->rows($sql, $params);
    }

    public function childrenForSelect(): array
    {
        return $this->rows(
            'SELECT c.ChildID AS ChildID,
                    c.Cname   AS Cname,
                    p.Pname   AS Pname
               FROM Child c
               JOIN Parent p ON p.Pemail = c.Pemail
              ORDER BY c.Cname'
        );
    }

    public function screeningsOfChild(int $childId): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->rows(
            "SELECT s.ScreeningID          AS ScreeningID,
                    DATE(s.SscreeningDate) AS SscreeningDate,
                    sr.SRscore             AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
              WHERE s.ChildID = :id
              ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC",
            [':id' => $childId]
        );
    }

    public function screeningOfChild(int $screeningId, int $childId): ?array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->row(
            "SELECT s.ScreeningID          AS ScreeningID,
                    DATE(s.SscreeningDate) AS SscreeningDate,
                    sr.SRscore             AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
              WHERE s.ScreeningID = :sid AND s.ChildID = :cid",
            [':sid' => $screeningId, ':cid' => $childId]
        );
    }

    public function answers(int $screeningId): array
    {
        return $this->rows(
            "SELECT q.QuestionNumber AS num,
                    q.SQquestionText AS text,
                    CASE
                        WHEN LOWER(CAST(a.SAanswerValue AS CHAR)) IN ('yes', '1', 'true') THEN 'Yes'
                        WHEN LOWER(CAST(a.SAanswerValue AS CHAR)) IN ('no', '0', 'false') THEN 'No'
                        ELSE CAST(a.SAanswerValue AS CHAR)
                    END AS answer,
                    a.AnswerNote AS note
               FROM Screening_Answer a
               JOIN Screening_Question q ON q.QuestionID = a.QuestionID
              WHERE a.ScreeningID = :sid
              ORDER BY q.QuestionNumber",
            [':sid' => $screeningId]
        );
    }

    // ============================ Recommendation Notes ============================

    public function screeningOptions(int $limit): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->rows(
            "SELECT s.ScreeningID          AS ScreeningID,
                    DATE(s.SscreeningDate) AS SscreeningDate,
                    c.Cname                AS Cname,
                    p.Pname                AS Pname,
                    {$riskExpr}            AS SRriskLevel
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
               JOIN Child c             ON c.ChildID = s.ChildID
               JOIN Parent p            ON p.Pemail = c.Pemail
              ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC
              LIMIT " . (int) $limit
        );
    }

    public function screeningOwner(int $screeningId): ?array
    {
        return $this->row(
            'SELECT s.ScreeningID AS ScreeningID,
                    c.Cname       AS Cname,
                    p.Pemail      AS CPemail,
                    p.UserID      AS parent_user_id
               FROM Screening s
               JOIN Child c  ON c.ChildID = s.ChildID
               JOIN Parent p ON p.Pemail = c.Pemail
              WHERE s.ScreeningID = :id',
            [':id' => $screeningId]
        );
    }

    public function parentsList(): array
    {
        return $this->rows(
            'SELECT p.Pemail AS Pemail,
                    p.Pname  AS Pname
               FROM Parent p
              ORDER BY p.Pname'
        );
    }

    public function notes(string $status, string $parentEmail): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        $sql = "SELECT n.NoteID               AS NoteID,
                       n.NoteMessage          AS NoteMessage,
                       n.SentDateTime         AS SentDateTime,
                       n.DeliveryStatus       AS DeliveryStatus,
                       n.ScreeningID          AS NScreeningID,
                       p.Pname                AS Pname,
                       p.Pemail               AS NPemail,
                       c.Cname                AS Cname,
                       DATE(s.SscreeningDate) AS SscreeningDate,
                       {$riskExpr}            AS SRriskLevel
                  FROM Recommendation_Note n
                  JOIN Parent p             ON p.Pemail = n.Pemail
                  JOIN Screening s          ON s.ScreeningID = n.ScreeningID
                  JOIN Screening_Result sr  ON sr.ScreeningID = s.ScreeningID
                  JOIN Child c              ON c.ChildID = s.ChildID";

        $conditions = [];
        $params     = [];

        if ($status !== '') {
            $conditions[]      = 'n.DeliveryStatus = :status';
            $params[':status'] = $status;
        }
        if ($parentEmail !== '') {
            $conditions[]      = 'n.Pemail = :parent';
            $params[':parent'] = $parentEmail;
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY n.SentDateTime DESC, n.NoteID DESC';

        return $this->rows($sql, $params);
    }

    public function addNote(int|string $admin, string $parentEmail, int $screeningId, string $message): int
    {
        $adminUsername = $this->resolveAdminUsername($admin);

        DB::insert(
            "INSERT INTO Recommendation_Note
                (Ausername, Pemail, ScreeningID, NoteMessage, SentDateTime, DeliveryStatus)
             VALUES
                (:ausername, :pemail, :screening_id, :msg, :sent, 'Sent')",
            [
                ':ausername'    => $adminUsername,
                ':pemail'       => $parentEmail,
                ':screening_id' => $screeningId,
                ':msg'          => $message,
                ':sent'         => now()->toDateTimeString(),
            ]
        );

        return (int) DB::getPdo()->lastInsertId();
    }

    public function updateNoteStatus(int $noteId, string $status): void
    {
        DB::update(
            'UPDATE Recommendation_Note SET DeliveryStatus = :status WHERE NoteID = :id',
            [':status' => $status, ':id' => $noteId]
        );
    }

    public function noteStatus(int $noteId): ?string
    {
        $status = $this->value('SELECT DeliveryStatus FROM Recommendation_Note WHERE NoteID = :id', [':id' => $noteId]);
        return ($status === false || $status === null) ? null : (string) $status;
    }

    public function deleteNote(int $noteId): void
    {
        DB::delete('DELETE FROM Recommendation_Note WHERE NoteID = :id', [':id' => $noteId]);
    }

    public function notesForParent(int $screeningId, string $parentEmail): array
    {
        return $this->rows(
            'SELECT n.NoteID       AS NoteID,
                    n.NoteMessage  AS NoteMessage,
                    n.SentDateTime AS SentDateTime
               FROM Recommendation_Note n
              WHERE n.ScreeningID = :sid AND n.Pemail = :parent
              ORDER BY n.SentDateTime DESC',
            [':sid' => $screeningId, ':parent' => $parentEmail]
        );
    }

    public function markNotesRead(int $screeningId, string $parentEmail): void
    {
        DB::update(
            "UPDATE Recommendation_Note
                SET DeliveryStatus = 'Read'
              WHERE ScreeningID = :sid
                AND Pemail = :parent
                AND DeliveryStatus = 'Sent'",
            [':sid' => $screeningId, ':parent' => $parentEmail]
        );
    }

    // ============================ Reports ============================

    public function reports(int|string $admin): array
    {
        $adminUsername = $this->resolveAdminUsername($admin);
        return $this->rows(
            "SELECT r.ReportID          AS ReportID,
                    r.Ausername         AS RAusername,
                    r.ReportType        AS ReportType,
                    r.ReportFormat      AS ReportFormat,
                    r.StartDate         AS StartDate,
                    r.EndDate           AS EndDate,
                    r.GeneratedDateTime AS GeneratedDateTime
               FROM Report r
              WHERE r.Ausername = :ausername
              ORDER BY r.GeneratedDateTime DESC, r.ReportID DESC",
            [':ausername' => $adminUsername]
        );
    }

    public function report(int $id, int|string $admin): ?array
    {
        $adminUsername = $this->resolveAdminUsername($admin);
        return $this->row(
            "SELECT r.ReportID          AS ReportID,
                    r.Ausername         AS RAusername,
                    r.ReportType        AS ReportType,
                    r.ReportFormat      AS ReportFormat,
                    r.StartDate         AS StartDate,
                    r.EndDate           AS EndDate,
                    r.GeneratedDateTime AS GeneratedDateTime
               FROM Report r
              WHERE r.ReportID = :id AND r.Ausername = :ausername",
            [':id' => $id, ':ausername' => $adminUsername]
        );
    }

    public function addReport(int|string $admin, string $type, string $format, string $start, string $end): int
    {
        $adminUsername = $this->resolveAdminUsername($admin);
        DB::insert(
            'INSERT INTO Report
                (Ausername, ReportType, ReportFormat, StartDate, EndDate, GeneratedDateTime)
             VALUES
                (:ausername, :type, :format, :start, :end, :gen)',
            [
                ':ausername' => $adminUsername,
                ':type'      => $type,
                ':format'    => $format,
                ':start'     => $start,
                ':end'       => $end,
                ':gen'       => now()->toDateTimeString(),
            ]
        );
        return (int) DB::getPdo()->lastInsertId();
    }

    public function deleteReport(int $id, int|string $admin): void
    {
        $adminUsername = $this->resolveAdminUsername($admin);
        DB::delete(
            'DELETE FROM Report WHERE ReportID = :id AND Ausername = :ausername',
            [':id' => $id, ':ausername' => $adminUsername]
        );
    }

    public function reportScreeningRows(string $start, string $end): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->rows(
            "SELECT s.ScreeningID          AS ScreeningID,
                    DATE(s.SscreeningDate) AS SscreeningDate,
                    c.Cname                AS Cname,
                    p.Pname                AS Pname,
                    sr.SRscore             AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM Screening s
               JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
               JOIN Child c             ON c.ChildID = s.ChildID
               JOIN Parent p            ON p.Pemail = c.Pemail
              WHERE DATE(s.SscreeningDate) BETWEEN :start AND :end
              ORDER BY s.SscreeningDate, s.ScreeningID",
            [':start' => $start, ':end' => $end]
        );
    }

    // ============================ Screening Questions ============================

    public function questions(): array
    {
        return $this->rows(
            "SELECT q.QuestionID     AS QuestionID,
                    q.QuestionNumber AS SQquestionNumber,
                    q.SQquestionText AS SQquestionText,
                    CASE WHEN q.SQactiveStatus = 1 THEN 'Active' ELSE 'Inactive' END AS SQactiveStatus,
                    q.Ausername      AS SQAusername,
                    (SELECT COUNT(*) FROM Screening_Answer a WHERE a.QuestionID = q.QuestionID) AS used_count
               FROM Screening_Question q
              ORDER BY q.QuestionNumber"
        );
    }

    public function question(int $id): ?array
    {
        return $this->row(
            "SELECT QuestionID     AS QuestionID,
                    QuestionNumber AS SQquestionNumber,
                    SQquestionText AS SQquestionText,
                    CASE WHEN SQactiveStatus = 1 THEN 'Active' ELSE 'Inactive' END AS SQactiveStatus,
                    Ausername      AS SQAusername
               FROM Screening_Question
              WHERE QuestionID = :id",
            [':id' => $id]
        );
    }

    public function questionNumberExists(int $number, int $excludeId = 0): bool
    {
        $count = (int) $this->value(
            'SELECT COUNT(*) FROM Screening_Question WHERE QuestionNumber = :n AND QuestionID <> :id',
            [':n' => $number, ':id' => $excludeId]
        );
        return $count > 0;
    }

    public function saveQuestion(int $id, int $number, string $text, string $status, int|string $admin): void
    {
        $adminUsername = $this->resolveAdminUsername($admin);
        $isActive      = ($status === 'Active') ? 1 : 0;

        if ($id > 0) {
            DB::update(
                'UPDATE Screening_Question
                    SET QuestionNumber = :n,
                        SQquestionText = :t,
                        SQactiveStatus = :s,
                        Ausername      = :a
                  WHERE QuestionID = :id',
                [':n' => $number, ':t' => $text, ':s' => $isActive, ':a' => $adminUsername, ':id' => $id]
            );
        } else {
            DB::insert(
                'INSERT INTO Screening_Question
                    (Ausername, QuestionNumber, SQquestionText, SQactiveStatus)
                 VALUES
                    (:a, :n, :t, :s)',
                [':a' => $adminUsername, ':n' => $number, ':t' => $text, ':s' => $isActive]
            );
        }
    }

    public function toggleQuestion(int $id, int|string $admin): ?string
    {
        $current = $this->value('SELECT SQactiveStatus FROM Screening_Question WHERE QuestionID = :id', [':id' => $id]);
        if ($current === false || $current === null) {
            return null;
        }

        $adminUsername = $this->resolveAdminUsername($admin);
        $newBool       = ((int) $current === 1) ? 0 : 1;

        DB::update(
            'UPDATE Screening_Question
                SET SQactiveStatus = :s,
                    Ausername      = :a
              WHERE QuestionID = :id',
            [':s' => $newBool, ':a' => $adminUsername, ':id' => $id]
        );

        return $newBool === 1 ? 'Active' : 'Inactive';
    }

    public function deleteQuestion(int $id): bool
    {
        $used = (int) $this->value('SELECT COUNT(*) FROM Screening_Answer WHERE QuestionID = :id', [':id' => $id]);
        if ($used > 0) {
            return false;
        }
        DB::delete('DELETE FROM Screening_Question WHERE QuestionID = :id', [':id' => $id]);
        return true;
    }

    // ============================ Therapists & Assignments ============================

    public function therapists(): array
    {
        return $this->rows(
            "SELECT t.TherapistID,
                    t.Tname,
                    t.Tspecialization,
                    t.Temail,
                    t.Tphone,
                    t.Tstatus,
                    t.Ausername,
                    (SELECT COUNT(*) FROM Therapist_Assignment ta WHERE ta.TherapistID = t.TherapistID AND ta.AssignmentStatus = 'Active') AS active_children,
                    (SELECT COUNT(*) FROM Therapist_Assignment ta WHERE ta.TherapistID = t.TherapistID) AS total_assignments
               FROM Therapist t
              ORDER BY CASE WHEN t.Tstatus = 'Active' THEN 0 ELSE 1 END, t.Tname"
        );
    }

    public function activeTherapists(): array
    {
        return $this->rows(
            "SELECT TherapistID, Tname, Tspecialization
               FROM Therapist
              WHERE Tstatus = 'Active'
              ORDER BY Tname"
        );
    }

    public function therapist(int $id): ?array
    {
        return $this->row(
            'SELECT TherapistID, Tname, Tspecialization, Temail, Tphone, Tstatus, Ausername
               FROM Therapist
              WHERE TherapistID = :id',
            [':id' => $id]
        );
    }

    public function saveTherapist(
        int $id,
        string $name,
        string $specialization,
        ?string $email,
        ?string $phone,
        string $status,
        int|string $admin
    ): int {
        $adminUsername = $this->resolveAdminUsername($admin);

        if ($id > 0) {
            DB::update(
                'UPDATE Therapist
                    SET Tname           = :name,
                        Tspecialization = :spec,
                        Temail          = :email,
                        Tphone          = :phone,
                        Tstatus         = :status,
                        Ausername       = :admin
                  WHERE TherapistID = :id',
                [
                    ':name'   => $name,
                    ':spec'   => $specialization,
                    ':email'  => $email ?: null,
                    ':phone'  => $phone ?: null,
                    ':status' => $status,
                    ':admin'  => $adminUsername,
                    ':id'     => $id,
                ]
            );
            return $id;
        }

        DB::insert(
            'INSERT INTO Therapist (Tname, Tspecialization, Temail, Tphone, Tstatus, Ausername)
             VALUES (:name, :spec, :email, :phone, :status, :admin)',
            [
                ':name'   => $name,
                ':spec'   => $specialization,
                ':email'  => $email ?: null,
                ':phone'  => $phone ?: null,
                ':status' => $status,
                ':admin'  => $adminUsername,
            ]
        );

        return (int) DB::getPdo()->lastInsertId();
    }

    public function toggleTherapist(int $id): ?string
    {
        $current = $this->value('SELECT Tstatus FROM Therapist WHERE TherapistID = :id', [':id' => $id]);
        if ($current === false || $current === null) {
            return null;
        }

        $next = ($current === 'Active') ? 'Inactive' : 'Active';
        DB::update('UPDATE Therapist SET Tstatus = :s WHERE TherapistID = :id', [':s' => $next, ':id' => $id]);

        return $next;
    }

    public function deleteTherapist(int $id): bool
    {
        $active = (int) $this->value(
            "SELECT COUNT(*) FROM Therapist_Assignment WHERE TherapistID = :id AND AssignmentStatus = 'Active'",
            [':id' => $id]
        );
        if ($active > 0) {
            return false;
        }

        DB::delete('DELETE FROM Therapist WHERE TherapistID = :id', [':id' => $id]);
        return true;
    }

    public function childrenWithRiskForAssign(): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        return $this->rows(
            "SELECT c.ChildID,
                    c.Cname,
                    p.Pname,
                    p.Pemail,
                    (SELECT {$riskExpr}
                       FROM Screening s
                       JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
                      WHERE s.ChildID = c.ChildID
                      ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC
                      LIMIT 1) AS latest_risk
               FROM Child c
               JOIN Parent p ON p.Pemail = c.Pemail
              ORDER BY c.Cname"
        );
    }

    public function assignments(int $therapistId = 0, string $status = ''): array
    {
        $riskExpr = $this->riskCaseSql('sr.SRriskLevel');
        $sql = "SELECT ta.AssignmentID,
                       ta.ChildID,
                       ta.TherapistID,
                       ta.Ausername,
                       ta.AssignedDate,
                       ta.AssignmentStatus,
                       ta.AssignmentNote,
                       c.Cname,
                       c.Cgender,
                       c.Cdateofbirth,
                       p.Pname,
                       p.Pemail,
                       t.Tname,
                       t.Tspecialization,
                       (SELECT {$riskExpr}
                          FROM Screening s
                          JOIN Screening_Result sr ON sr.ScreeningID = s.ScreeningID
                         WHERE s.ChildID = c.ChildID
                         ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC
                         LIMIT 1) AS latest_risk,
                       (SELECT COUNT(*) FROM Therapy_Progress tp WHERE tp.AssignmentID = ta.AssignmentID) AS progress_count,
                       (SELECT tp2.ProgressStatus
                          FROM Therapy_Progress tp2
                         WHERE tp2.AssignmentID = ta.AssignmentID
                         ORDER BY tp2.SessionDate DESC, tp2.TherapyProgressID DESC
                         LIMIT 1) AS latest_progress_status,
                       (SELECT COUNT(*) FROM Therapy_Appointment apc WHERE apc.AssignmentID = ta.AssignmentID) AS appointment_count,
                       (SELECT apn.AppointmentDateTime
                          FROM Therapy_Appointment apn
                         WHERE apn.AssignmentID = ta.AssignmentID
                           AND apn.AppointmentStatus = 'Scheduled'
                         ORDER BY apn.AppointmentDateTime ASC
                         LIMIT 1) AS next_appointment_dt
                  FROM Therapist_Assignment ta
                  JOIN Child c     ON c.ChildID = ta.ChildID
                  JOIN Parent p    ON p.Pemail = c.Pemail
                  JOIN Therapist t ON t.TherapistID = ta.TherapistID";

        $conditions = [];
        $params     = [];

        if ($therapistId > 0) {
            $conditions[]   = 'ta.TherapistID = :tid';
            $params[':tid'] = $therapistId;
        }
        if ($status !== '') {
            $conditions[]      = 'ta.AssignmentStatus = :status';
            $params[':status'] = $status;
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY ta.AssignedDate DESC, ta.AssignmentID DESC';

        return $this->rows($sql, $params);
    }

    public function assignment(int $assignmentId): ?array
    {
        return $this->row(
            'SELECT ta.AssignmentID,
                    ta.ChildID,
                    ta.TherapistID,
                    ta.Ausername,
                    ta.AssignedDate,
                    ta.AssignmentStatus,
                    ta.AssignmentNote,
                    c.Cname,
                    c.Cgender,
                    c.Cdateofbirth,
                    c.CMykad,
                    c.Crace,
                    c.Cnotes,
                    p.Pname,
                    p.Pemail,
                    t.Tname,
                    t.Tspecialization,
                    t.Temail,
                    t.Tphone
               FROM Therapist_Assignment ta
               JOIN Child c     ON c.ChildID = ta.ChildID
               JOIN Parent p    ON p.Pemail = c.Pemail
               JOIN Therapist t ON t.TherapistID = ta.TherapistID
              WHERE ta.AssignmentID = :id',
            [':id' => $assignmentId]
        );
    }

    public function activeAssignmentExists(int $childId, int $therapistId): bool
    {
        return (int) $this->value(
            "SELECT COUNT(*)
               FROM Therapist_Assignment
              WHERE ChildID = :cid
                AND TherapistID = :tid
                AND AssignmentStatus = 'Active'",
            [':cid' => $childId, ':tid' => $therapistId]
        ) > 0;
    }

    public function assignChildToTherapist(int $childId, int $therapistId, ?string $note, int|string $admin): int
    {
        $adminUsername = $this->resolveAdminUsername($admin);

        DB::insert(
            "INSERT INTO Therapist_Assignment
                (ChildID, TherapistID, Ausername, AssignedDate, AssignmentStatus, AssignmentNote)
             VALUES
                (:cid, :tid, :admin, :dt, 'Active', :note)",
            [
                ':cid'   => $childId,
                ':tid'   => $therapistId,
                ':admin' => $adminUsername,
                ':dt'    => now()->toDateTimeString(),
                ':note'  => $note ?: null,
            ]
        );

        return (int) DB::getPdo()->lastInsertId();
    }

    public function updateAssignmentStatus(int $assignmentId, string $status): void
    {
        DB::update(
            'UPDATE Therapist_Assignment SET AssignmentStatus = :s WHERE AssignmentID = :id',
            [':s' => $status, ':id' => $assignmentId]
        );
    }

    public function deleteAssignment(int $assignmentId): void
    {
        DB::delete('DELETE FROM Therapist_Assignment WHERE AssignmentID = :id', [':id' => $assignmentId]);
    }

    public function therapyProgressLogs(int $assignmentId): array
    {
        return $this->rows(
            'SELECT TherapyProgressID,
                    AssignmentID,
                    SessionDate,
                    ProgressStatus,
                    ProgressNote,
                    RecordedByAusername,
                    UpdatedDateTime
               FROM Therapy_Progress
              WHERE AssignmentID = :aid
              ORDER BY SessionDate DESC, TherapyProgressID DESC',
            [':aid' => $assignmentId]
        );
    }

    public function addTherapyProgress(
        int $assignmentId,
        string $sessionDate,
        string $status,
        string $note,
        int|string $admin
    ): int {
        $adminUsername = $this->resolveAdminUsername($admin);

        DB::insert(
            'INSERT INTO Therapy_Progress
                (AssignmentID, SessionDate, ProgressStatus, ProgressNote, RecordedByAusername, UpdatedDateTime)
             VALUES
                (:aid, :sdate, :status, :note, :admin, :dt)',
            [
                ':aid'    => $assignmentId,
                ':sdate'  => $sessionDate,
                ':status' => $status,
                ':note'   => $note,
                ':admin'  => $adminUsername,
                ':dt'     => now()->toDateTimeString(),
            ]
        );

        return (int) DB::getPdo()->lastInsertId();
    }

    public function deleteTherapyProgress(int $progressId, int $assignmentId): void
    {
        DB::delete(
            'DELETE FROM Therapy_Progress WHERE TherapyProgressID = :pid AND AssignmentID = :aid',
            [':pid' => $progressId, ':aid' => $assignmentId]
        );
    }

    public function childActivityStats(int $childId): array
    {
        $rows = $this->rows(
            'SELECT ActivityStatus AS status, COUNT(*) AS total
               FROM Activity_Progress
              WHERE ChildID = :cid
              GROUP BY ActivityStatus',
            [':cid' => $childId]
        );

        $stats = ['Completed' => 0, 'In Progress' => 0, 'Skipped' => 0];
        foreach ($rows as $row) {
            if (isset($stats[$row['status']])) {
                $stats[$row['status']] = (int) $row['total'];
            }
        }
        return $stats;
    }

    public function countTotalTherapyLogs(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM Therapy_Progress');
    }

    // ============================ Therapy Appointments ============================

    public function therapyAppointments(
        int $therapistId = 0,
        string $status = '',
        int $assignmentId = 0,
        int $childId = 0,
        string $date = ''
    ): array {
        $sql = 'SELECT ap.AppointmentID,
                       ap.AssignmentID,
                       ap.AppointmentDateTime,
                       ap.EndTime,
                       ap.TherapyType,
                       ap.Location,
                       ap.AppointmentStatus,
                       ap.AppointmentNote,
                       ap.ScheduledByAusername,
                       ta.ChildID,
                       ta.TherapistID,
                       ta.AssignmentStatus,
                       c.Cname,
                       p.Pname,
                       p.Pemail,
                       t.Tname,
                       t.Tspecialization,
                       t.Temail
                  FROM Therapy_Appointment ap
                  JOIN Therapist_Assignment ta ON ta.AssignmentID = ap.AssignmentID
                  JOIN Child c                 ON c.ChildID = ta.ChildID
                  JOIN Parent p                ON p.Pemail = c.Pemail
                  JOIN Therapist t             ON t.TherapistID = ta.TherapistID';

        $conditions = [];
        $params     = [];

        if ($therapistId > 0) {
            $conditions[]   = 'ta.TherapistID = :tid';
            $params[':tid'] = $therapistId;
        }
        if ($childId > 0) {
            $conditions[]   = 'ta.ChildID = :cid';
            $params[':cid'] = $childId;
        }
        if ($date !== '' && $this->isValidDate($date)) {
            $conditions[]     = 'DATE(ap.AppointmentDateTime) = :appdate';
            $params[':appdate'] = $date;
        }
        if ($status !== '') {
            $conditions[]      = 'ap.AppointmentStatus = :status';
            $params[':status'] = $status;
        }
        if ($assignmentId > 0) {
            $conditions[]   = 'ap.AssignmentID = :aid';
            $params[':aid'] = $assignmentId;
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY ap.AppointmentDateTime DESC, ap.AppointmentID DESC';

        return $this->rows($sql, $params);
    }

    public function therapyAppointment(int $appointmentId): ?array
    {
        return $this->row(
            'SELECT ap.AppointmentID,
                    ap.AssignmentID,
                    ap.AppointmentDateTime,
                    ap.EndTime,
                    ap.TherapyType,
                    ap.Location,
                    ap.AppointmentStatus,
                    ap.AppointmentNote,
                    ap.ScheduledByAusername,
                    ta.ChildID,
                    ta.TherapistID,
                    ta.AssignmentStatus,
                    c.Cname,
                    p.Pname,
                    p.Pemail,
                    t.Tname,
                    t.Tspecialization,
                    t.Temail
               FROM Therapy_Appointment ap
               JOIN Therapist_Assignment ta ON ta.AssignmentID = ap.AssignmentID
               JOIN Child c                 ON c.ChildID = ta.ChildID
               JOIN Parent p                ON p.Pemail = c.Pemail
               JOIN Therapist t             ON t.TherapistID = ta.TherapistID
              WHERE ap.AppointmentID = :id',
            [':id' => $appointmentId]
        );
    }

    public function scheduleTherapyAppointment(
        int $assignmentId,
        string $appointmentDateTime,
        ?string $endTime,
        ?string $therapyType,
        ?string $location,
        ?string $note,
        int|string $admin
    ): int {
        $adminUsername = $this->resolveAdminUsername($admin);

        DB::insert(
            "INSERT INTO Therapy_Appointment
                (AssignmentID, AppointmentDateTime, EndTime, TherapyType, Location, AppointmentStatus, AppointmentNote, ScheduledByAusername)
             VALUES
                (:aid, :dt, :endtime, :ttype, :loc, 'Scheduled', :note, :admin)",
            [
                ':aid'     => $assignmentId,
                ':dt'      => $appointmentDateTime,
                ':endtime' => $endTime ?: null,
                ':ttype'   => $therapyType ?: null,
                ':loc'     => $location ?: null,
                ':note'    => $note ?: null,
                ':admin'   => $adminUsername,
            ]
        );

        return (int) DB::getPdo()->lastInsertId();
    }

    public function rescheduleTherapyAppointment(
        int $appointmentId,
        string $appointmentDateTime,
        ?string $endTime,
        ?string $therapyType,
        ?string $location,
        ?string $note
    ): void {
        DB::update(
            "UPDATE Therapy_Appointment
                SET AppointmentDateTime = :dt,
                    EndTime = :endtime,
                    TherapyType = :ttype,
                    Location = :loc,
                    AppointmentNote = :note,
                    AppointmentStatus = 'Scheduled'
              WHERE AppointmentID = :id",
            [
                ':dt'      => $appointmentDateTime,
                ':endtime' => $endTime ?: null,
                ':ttype'   => $therapyType ?: null,
                ':loc'     => $location ?: null,
                ':note'    => $note ?: null,
                ':id'      => $appointmentId,
            ]
        );
    }

    public function updateTherapyAppointmentStatus(int $appointmentId, string $status): void
    {
        DB::update(
            'UPDATE Therapy_Appointment SET AppointmentStatus = :s WHERE AppointmentID = :id',
            [':s' => $status, ':id' => $appointmentId]
        );
    }

    public function deleteTherapyAppointment(int $appointmentId): void
    {
        DB::delete('DELETE FROM Therapy_Appointment WHERE AppointmentID = :id', [':id' => $appointmentId]);
    }

    public function countScheduledAppointments(): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM Therapy_Appointment WHERE AppointmentStatus = 'Scheduled'");
    }

    // ============================ Formatting & Validation Helpers ============================

    public function isValidDate($text): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', (string) $text);
        return $d && $d->format('Y-m-d') === $text;
    }

    public function maskMykad($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '-';
        }
        $length = strlen($value);
        return str_repeat('*', max(0, $length - 4)) . substr($value, -4);
    }

    public function ageText($dateOfBirth): string
    {
        if (!$dateOfBirth || !$this->isValidDate($dateOfBirth)) {
            return '-';
        }
        $diff = (new DateTime($dateOfBirth))->diff(new DateTime('today'));
        return $diff->y . ' year(s) ' . $diff->m . ' month(s)';
    }
}
