<?php

namespace App\Services;

use DateTime;
use Illuminate\Support\Facades\DB;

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

    private function riskCaseSql(string $col = 's.risk_level'): string
    {
        return "CASE
            WHEN LOWER({$col}) LIKE 'low%' THEN 'Low'
            WHEN LOWER({$col}) LIKE 'mod%' OR LOWER({$col}) LIKE 'med%' THEN 'Moderate'
            WHEN LOWER({$col}) LIKE 'high%' THEN 'High'
            ELSE COALESCE({$col}, 'Low')
        END";
    }

    private function resolveAdminUserId(int|string $admin): int
    {
        if (is_int($admin) || ctype_digit((string) $admin)) {
            return (int) $admin;
        }
        if (auth()->id()) {
            return (int) auth()->id();
        }
        $id = $this->value(
            'SELECT u.user_id
               FROM users u
               LEFT JOIN administrators a ON a.user_id = u.user_id
              WHERE u.email = :val1 OR a.username = :val2
              LIMIT 1',
            [':val1' => (string) $admin, ':val2' => (string) $admin]
        );
        return (int) ($id ?: 0);
    }

    // ============================ Statistics (Dashboard) ============================

    public function countParents(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM parents');
    }

    public function countChildren(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM children');
    }

    public function countScreenings(string $start, string $end): int
    {
        return (int) $this->value(
            'SELECT COUNT(*) FROM screening_records WHERE DATE(date_completed) BETWEEN :start AND :end',
            [':start' => $start, ':end' => $end]
        );
    }

    public function riskCounts(string $start, string $end): array
    {
        $riskExpr = $this->riskCaseSql('risk_level');
        $rows = $this->rows(
            "SELECT {$riskExpr} AS risk, COUNT(*) AS total
               FROM screening_records
              WHERE DATE(date_completed) BETWEEN :start AND :end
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
        // MySQL and SQLite (used by the tests) write the month differently
        if (DB::connection()->getDriverName() == 'sqlite') {
            $monthSql = "strftime('%Y-%m', date_completed)";
        } else {
            $monthSql = "DATE_FORMAT(date_completed, '%Y-%m')";
        }

        $rows = $this->rows(
            "SELECT $monthSql AS ym,
                    COUNT(*)                   AS total,
                    ROUND(AVG(total_score), 1) AS avg_score
               FROM screening_records
              WHERE DATE(date_completed) BETWEEN :start AND :end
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
            "SELECT c.child_id             AS ChildID,
                    c.child_name           AS Cname,
                    u.name                 AS Pname,
                    DATE(s.date_completed) AS SscreeningDate,
                    s.total_score          AS SRscore,
                    s.screening_id         AS ScreeningID
               FROM children c
               JOIN users u             ON u.user_id = c.parent_id
               JOIN screening_records s ON s.child_id = c.child_id
              WHERE s.screening_id = (
                        SELECT s2.screening_id
                          FROM screening_records s2
                         WHERE s2.child_id = c.child_id
                           AND s2.date_completed IS NOT NULL
                         ORDER BY s2.date_completed DESC, s2.screening_id DESC
                         LIMIT 1
                    )
                AND LOWER(s.risk_level) LIKE 'high%'
              ORDER BY s.date_completed DESC, s.screening_id DESC"
        );
    }

    public function notScreened(string $start, string $end): array
    {
        return $this->rows(
            'SELECT c.child_id   AS ChildID,
                    c.child_name AS Cname,
                    u.name       AS Pname
               FROM children c
               JOIN users u ON u.user_id = c.parent_id
              WHERE c.child_id NOT IN (
                        SELECT child_id
                          FROM screening_records
                         WHERE DATE(date_completed) BETWEEN :start AND :end
                    )
              ORDER BY c.child_name',
            [':start' => $start, ':end' => $end]
        );
    }

    public function questionStats(string $start, string $end): array
    {
        return $this->rows(
            "SELECT q.question_number AS num,
                    q.question_text   AS text,
                    SUM(CASE WHEN LOWER(CAST(a.answer_value AS CHAR)) IN ('yes', '1', 'true') THEN 1 ELSE 0 END) AS yes_count,
                    SUM(CASE WHEN LOWER(CAST(a.answer_value AS CHAR)) IN ('no', '0', 'false') THEN 1 ELSE 0 END) AS no_count
               FROM screening_questions q
               LEFT JOIN (
                        SELECT a2.*
                          FROM question_responses a2
                          JOIN screening_records s ON s.screening_id = a2.screening_id
                         WHERE DATE(s.date_completed) BETWEEN :start AND :end
                    ) a ON a.question_id = q.question_id
              GROUP BY q.question_id, q.question_number, q.question_text
              ORDER BY q.question_number",
            [':start' => $start, ':end' => $end]
        );
    }

    public function activityStats(): array
    {
        return $this->rows(
            'SELECT ActivityStatus AS status, COUNT(*) AS total
               FROM activity_progress
              GROUP BY ActivityStatus
              ORDER BY ActivityStatus'
        );
    }

    public function activityStatsInRange(string $start, string $end): array
    {
        return $this->rows(
            'SELECT ActivityStatus AS status, COUNT(*) AS total
               FROM activity_progress
              WHERE DATE(UpdateDateTime) BETWEEN :start AND :end
              GROUP BY ActivityStatus
              ORDER BY ActivityStatus',
            [':start' => $start, ':end' => $end]
        );
    }

    // ============================ Accounts ============================

    public function accounts(string $role, string $q): array
    {
        $sql = "SELECT * FROM (
                    SELECT 'Parent' AS acc_role,
                           CONVERT(u.email USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_ref,
                           CONVERT(u.name  USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_name,
                           NULL AS acc_child_id,
                           CONVERT(u.email USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_parent_email
                      FROM parents p
                      JOIN users u ON u.user_id = p.user_id
                    UNION ALL
                    SELECT 'Child',
                           CONVERT(CAST(c.child_id AS CHAR) USING utf8mb4) COLLATE utf8mb4_general_ci,
                           CONVERT(c.child_name USING utf8mb4) COLLATE utf8mb4_general_ci,
                           c.child_id,
                           CONVERT(u.email USING utf8mb4) COLLATE utf8mb4_general_ci
                      FROM children c
                      JOIN users u ON u.user_id = c.parent_id
                ) AS accounts";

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
                                   SELECT u2.email
                                     FROM children c2
                                     JOIN users u2 ON u2.user_id = c2.parent_id
                                    WHERE c2.child_id = :cid2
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
            'SELECT u.user_id,
                    u.name              AS Pname,
                    u.email             AS Pemail,
                    u.phone_number      AS Pphone,
                    u.email_verified_at AS Pemailverified,
                    p.address,
                    p.occupation
               FROM parents p
               JOIN users u ON u.user_id = p.user_id
              WHERE u.email = :id',
            [':id' => $email]
        );
    }

    public function childrenOfParent(string $email): array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        return $this->rows(
            "SELECT c.child_id      AS ChildID,
                    c.child_name    AS Cname,
                    c.date_of_birth AS Cdateofbirth,
                    c.gender        AS Cgender,
                    (SELECT COUNT(*) FROM screening_records s WHERE s.child_id = c.child_id) AS screenings,
                    (SELECT {$riskExpr}
                       FROM screening_records s
                      WHERE s.child_id = c.child_id
                      ORDER BY s.date_completed DESC, s.screening_id DESC
                      LIMIT 1) AS latest_risk
               FROM children c
               JOIN users u ON u.user_id = c.parent_id
              WHERE u.email = :id
              ORDER BY c.child_name",
            [':id' => $email]
        );
    }

    public function child(int $id): ?array
    {
        return $this->row(
            'SELECT c.child_id      AS ChildID,
                    c.child_name    AS Cname,
                    c.date_of_birth AS Cdateofbirth,
                    c.gender        AS Cgender,
                    c.mykad_number  AS CMykad,
                    u.name          AS Pname,
                    u.email         AS Pemail,
                    (SELECT COUNT(*) FROM screening_records s WHERE s.child_id = c.child_id) AS screenings
               FROM children c
               JOIN users u ON u.user_id = c.parent_id
              WHERE c.child_id = :id',
            [':id' => $id]
        );
    }

    public function latestScreening(int $childId): ?array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        return $this->row(
            "SELECT s.screening_id         AS ScreeningID,
                    DATE(s.date_completed) AS SscreeningDate,
                    s.total_score          AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM screening_records s
              WHERE s.child_id = :id
              ORDER BY s.date_completed DESC, s.screening_id DESC
              LIMIT 1",
            [':id' => $childId]
        );
    }

    // ============================ Screening Records & History ============================

    public function screeningRecords(string $start, string $end, string $risk): array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        $sql = "SELECT s.screening_id         AS ScreeningID,
                       DATE(s.date_completed) AS SscreeningDate,
                       c.child_id             AS ChildID,
                       c.child_name           AS Cname,
                       u.name                 AS Pname,
                       u.email                AS Pemail,
                       s.total_score          AS SRscore,
                       {$riskExpr}            AS SRriskLevel
                  FROM screening_records s
                  JOIN children c ON c.child_id = s.child_id
                  JOIN users u    ON u.user_id = c.parent_id
                 WHERE DATE(s.date_completed) BETWEEN :start AND :end";
        $params = [':start' => $start, ':end' => $end];

        if ($risk === 'Low') {
            $sql .= " AND LOWER(s.risk_level) LIKE 'low%'";
        } elseif ($risk === 'Moderate') {
            $sql .= " AND (LOWER(s.risk_level) LIKE 'mod%' OR LOWER(s.risk_level) LIKE 'med%')";
        } elseif ($risk === 'High') {
            $sql .= " AND LOWER(s.risk_level) LIKE 'high%'";
        }

        $sql .= ' ORDER BY s.date_completed DESC, s.screening_id DESC';

        return $this->rows($sql, $params);
    }

    public function childrenForSelect(): array
    {
        return $this->rows(
            'SELECT c.child_id   AS ChildID,
                    c.child_name AS Cname,
                    u.name       AS Pname
               FROM children c
               JOIN users u ON u.user_id = c.parent_id
              ORDER BY c.child_name'
        );
    }

    public function screeningsOfChild(int $childId): array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        return $this->rows(
            "SELECT s.screening_id         AS ScreeningID,
                    DATE(s.date_completed) AS SscreeningDate,
                    s.total_score          AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM screening_records s
              WHERE s.child_id = :id
              ORDER BY s.date_completed DESC, s.screening_id DESC",
            [':id' => $childId]
        );
    }

    public function screeningOfChild(int $screeningId, int $childId): ?array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        return $this->row(
            "SELECT s.screening_id         AS ScreeningID,
                    DATE(s.date_completed) AS SscreeningDate,
                    s.total_score          AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM screening_records s
              WHERE s.screening_id = :sid AND s.child_id = :cid",
            [':sid' => $screeningId, ':cid' => $childId]
        );
    }

    public function answers(int $screeningId): array
    {
        return $this->rows(
            "SELECT q.question_number AS num,
                    q.question_text   AS text,
                    CASE
                        WHEN LOWER(CAST(a.answer_value AS CHAR)) IN ('yes', '1', 'true') THEN 'Yes'
                        WHEN LOWER(CAST(a.answer_value AS CHAR)) IN ('no', '0', 'false') THEN 'No'
                        ELSE CAST(a.answer_value AS CHAR)
                    END AS answer
               FROM question_responses a
               JOIN screening_questions q ON q.question_id = a.question_id
              WHERE a.screening_id = :sid
              ORDER BY q.question_number",
            [':sid' => $screeningId]
        );
    }

    // ============================ Recommendation Notes ============================

    public function screeningOptions(int $limit): array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        return $this->rows(
            "SELECT s.screening_id         AS ScreeningID,
                    DATE(s.date_completed) AS SscreeningDate,
                    c.child_name           AS Cname,
                    u.name                 AS Pname,
                    {$riskExpr}            AS SRriskLevel
               FROM screening_records s
               JOIN children c ON c.child_id = s.child_id
               JOIN users u    ON u.user_id = c.parent_id
              ORDER BY s.date_completed DESC, s.screening_id DESC
              LIMIT " . (int) $limit
        );
    }

    public function screeningOwner(int $screeningId): ?array
    {
        return $this->row(
            'SELECT s.screening_id AS ScreeningID,
                    c.child_name   AS Cname,
                    u.email        AS CPemail,
                    u.user_id      AS parent_user_id
               FROM screening_records s
               JOIN children c ON c.child_id = s.child_id
               JOIN users u    ON u.user_id = c.parent_id
              WHERE s.screening_id = :id',
            [':id' => $screeningId]
        );
    }

    public function parentsList(): array
    {
        return $this->rows(
            'SELECT u.email AS Pemail,
                    u.name  AS Pname
               FROM parents p
               JOIN users u ON u.user_id = p.user_id
              ORDER BY u.name'
        );
    }

    public function notes(string $status, string $parentEmail): array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        $sql = "SELECT n.note_id                        AS NoteID,
                       n.note_message                   AS NoteMessage,
                       COALESCE(n.sent_at, n.created_at) AS SentDateTime,
                       n.delivery_status                AS DeliveryStatus,
                       n.screening_id                   AS NScreeningID,
                       u.name                           AS Pname,
                       u.email                          AS NPemail,
                       c.child_name                     AS Cname,
                       DATE(s.date_completed)           AS SscreeningDate,
                       {$riskExpr}                      AS SRriskLevel
                  FROM recommendation_notes n
                  JOIN users u             ON u.user_id = n.parent_user_id
                  JOIN screening_records s ON s.screening_id = n.screening_id
                  JOIN children c          ON c.child_id = s.child_id";

        $conditions = [];
        $params     = [];

        if ($status !== '') {
            $conditions[]      = 'n.delivery_status = :status';
            $params[':status'] = $status;
        }
        if ($parentEmail !== '') {
            $conditions[]      = 'u.email = :parent';
            $params[':parent'] = $parentEmail;
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY COALESCE(n.sent_at, n.created_at) DESC, n.note_id DESC';

        return $this->rows($sql, $params);
    }

    public function addNote(int|string $admin, string $parentEmail, int $screeningId, string $message): void
    {
        $adminUserId  = $this->resolveAdminUserId($admin);
        $parentUserId = (int) $this->value('SELECT user_id FROM users WHERE email = :email LIMIT 1', [':email' => $parentEmail]);

        DB::insert(
            "INSERT INTO recommendation_notes
                (admin_user_id, parent_user_id, screening_id, note_message, delivery_status, sent_at, created_at, updated_at)
             VALUES
                (:admin_id, :parent_id, :screening_id, :msg, 'Sent', NOW(), NOW(), NOW())",
            [
                ':admin_id'     => $adminUserId,
                ':parent_id'    => $parentUserId,
                ':screening_id' => $screeningId,
                ':msg'          => $message,
            ]
        );
    }

    public function noteStatus(int $noteId): ?string
    {
        $status = $this->value('SELECT delivery_status FROM recommendation_notes WHERE note_id = :id', [':id' => $noteId]);
        return ($status === false || $status === null) ? null : (string) $status;
    }

    public function deleteNote(int $noteId): void
    {
        DB::delete('DELETE FROM recommendation_notes WHERE note_id = :id', [':id' => $noteId]);
    }

    public function notesForParent(int $screeningId, string $parentEmail): array
    {
        return $this->rows(
            'SELECT n.note_id                        AS NoteID,
                    n.note_message                   AS NoteMessage,
                    COALESCE(n.sent_at, n.created_at) AS SentDateTime
               FROM recommendation_notes n
               JOIN users u ON u.user_id = n.parent_user_id
              WHERE n.screening_id = :sid AND u.email = :parent
              ORDER BY COALESCE(n.sent_at, n.created_at) DESC',
            [':sid' => $screeningId, ':parent' => $parentEmail]
        );
    }

    public function markNotesRead(int $screeningId, string $parentEmail): void
    {
        DB::update(
            "UPDATE recommendation_notes n
               JOIN users u ON u.user_id = n.parent_user_id
                SET n.delivery_status = 'Read',
                    n.read_at         = NOW(),
                    n.updated_at      = NOW()
              WHERE n.screening_id = :sid
                AND u.email = :parent
                AND n.delivery_status = 'Sent'",
            [':sid' => $screeningId, ':parent' => $parentEmail]
        );
    }

    // ============================ Reports ============================

    public function reports(int|string $admin): array
    {
        $adminUserId = $this->resolveAdminUserId($admin);
        return $this->rows(
            "SELECT r.report_id                                   AS ReportID,
                    COALESCE(adm.username, u.name, u.email, 'admin') AS RAusername,
                    r.report_type                                 AS ReportType,
                    r.report_format                               AS ReportFormat,
                    r.start_date                                  AS StartDate,
                    r.end_date                                    AS EndDate,
                    COALESCE(r.generated_at, r.created_at)        AS GeneratedDateTime
               FROM reports r
               LEFT JOIN users u            ON u.user_id = r.generated_by_user_id
               LEFT JOIN administrators adm ON adm.user_id = r.generated_by_user_id
              WHERE r.generated_by_user_id = :admin_id
              ORDER BY COALESCE(r.generated_at, r.created_at) DESC, r.report_id DESC",
            [':admin_id' => $adminUserId]
        );
    }

    public function report(int $id, int|string $admin): ?array
    {
        $adminUserId = $this->resolveAdminUserId($admin);
        return $this->row(
            "SELECT r.report_id                                   AS ReportID,
                    COALESCE(adm.username, u.name, u.email, 'admin') AS RAusername,
                    r.report_type                                 AS ReportType,
                    r.report_format                               AS ReportFormat,
                    r.start_date                                  AS StartDate,
                    r.end_date                                    AS EndDate,
                    COALESCE(r.generated_at, r.created_at)        AS GeneratedDateTime
               FROM reports r
               LEFT JOIN users u            ON u.user_id = r.generated_by_user_id
               LEFT JOIN administrators adm ON adm.user_id = r.generated_by_user_id
              WHERE r.report_id = :id AND r.generated_by_user_id = :admin_id",
            [':id' => $id, ':admin_id' => $adminUserId]
        );
    }

    public function addReport(int|string $admin, string $type, string $format, string $start, string $end): int
    {
        $adminUserId = $this->resolveAdminUserId($admin);
        DB::insert(
            'INSERT INTO reports
                (generated_by_user_id, report_type, report_format, start_date, end_date, generated_at, created_at, updated_at)
             VALUES
                (:admin_id, :type, :format, :start, :end, NOW(), NOW(), NOW())',
            [
                ':admin_id' => $adminUserId,
                ':type'     => $type,
                ':format'   => $format,
                ':start'    => $start,
                ':end'      => $end,
            ]
        );
        return (int) DB::getPdo()->lastInsertId();
    }

    public function deleteReport(int $id, int|string $admin): void
    {
        $adminUserId = $this->resolveAdminUserId($admin);
        DB::delete(
            'DELETE FROM reports WHERE report_id = :id AND generated_by_user_id = :admin_id',
            [':id' => $id, ':admin_id' => $adminUserId]
        );
    }

    public function reportScreeningRows(string $start, string $end): array
    {
        $riskExpr = $this->riskCaseSql('s.risk_level');
        return $this->rows(
            "SELECT s.screening_id         AS ScreeningID,
                    DATE(s.date_completed) AS SscreeningDate,
                    c.child_name           AS Cname,
                    u.name                 AS Pname,
                    s.total_score          AS SRscore,
                    {$riskExpr}            AS SRriskLevel
               FROM screening_records s
               JOIN children c ON c.child_id = s.child_id
               JOIN users u    ON u.user_id = c.parent_id
              WHERE DATE(s.date_completed) BETWEEN :start AND :end
              ORDER BY s.date_completed, s.screening_id",
            [':start' => $start, ':end' => $end]
        );
    }

    // ============================ Screening Questions ============================

    public function questions(): array
    {
        return $this->rows(
            "SELECT q.question_id     AS QuestionID,
                    q.question_number AS SQquestionNumber,
                    q.question_text   AS SQquestionText,
                    CASE WHEN q.is_active = 1 THEN 'Active' ELSE 'Inactive' END AS SQactiveStatus,
                    COALESCE(adm.username, u.name, CAST(q.maintained_by AS CHAR), '-') AS SQAusername,
                    (SELECT COUNT(*) FROM question_responses a WHERE a.question_id = q.question_id) AS used_count
               FROM screening_questions q
               LEFT JOIN administrators adm ON adm.user_id = q.maintained_by
               LEFT JOIN users u            ON u.user_id = q.maintained_by
              ORDER BY q.question_number"
        );
    }

    public function question(int $id): ?array
    {
        return $this->row(
            "SELECT question_id     AS QuestionID,
                    question_number AS SQquestionNumber,
                    question_text   AS SQquestionText,
                    CASE WHEN is_active = 1 THEN 'Active' ELSE 'Inactive' END AS SQactiveStatus,
                    maintained_by   AS SQAusername
               FROM screening_questions
              WHERE question_id = :id",
            [':id' => $id]
        );
    }

    public function questionNumberExists(int $number, int $excludeId = 0): bool
    {
        $count = (int) $this->value(
            'SELECT COUNT(*) FROM screening_questions WHERE question_number = :n AND question_id <> :id',
            [':n' => $number, ':id' => $excludeId]
        );
        return $count > 0;
    }

    public function saveQuestion(int $id, int $number, string $text, string $status, int|string $admin): void
    {
        $adminUserId = $this->resolveAdminUserId($admin);
        $isActive    = ($status === 'Active') ? 1 : 0;

        if ($id > 0) {
            DB::update(
                'UPDATE screening_questions
                    SET question_number = :n,
                        question_text   = :t,
                        is_active       = :s,
                        maintained_by   = :a,
                        updated_at      = NOW()
                  WHERE question_id = :id',
                [':n' => $number, ':t' => $text, ':s' => $isActive, ':a' => $adminUserId, ':id' => $id]
            );
        } else {
            DB::insert(
                'INSERT INTO screening_questions
                    (question_number, question_text, is_active, maintained_by, created_at, updated_at)
                 VALUES
                    (:n, :t, :s, :a, NOW(), NOW())',
                [':n' => $number, ':t' => $text, ':s' => $isActive, ':a' => $adminUserId]
            );
        }
    }

    public function toggleQuestion(int $id, int|string $admin): ?string
    {
        $current = $this->value('SELECT is_active FROM screening_questions WHERE question_id = :id', [':id' => $id]);
        if ($current === false || $current === null) {
            return null;
        }

        $adminUserId = $this->resolveAdminUserId($admin);
        $newBool     = ((int) $current === 1) ? 0 : 1;

        DB::update(
            'UPDATE screening_questions
                SET is_active     = :s,
                    maintained_by = :a,
                    updated_at    = NOW()
              WHERE question_id = :id',
            [':s' => $newBool, ':a' => $adminUserId, ':id' => $id]
        );

        return $newBool === 1 ? 'Active' : 'Inactive';
    }

    public function deleteQuestion(int $id): bool
    {
        $used = (int) $this->value('SELECT COUNT(*) FROM question_responses WHERE question_id = :id', [':id' => $id]);
        if ($used > 0) {
            return false;
        }
        DB::delete('DELETE FROM screening_questions WHERE question_id = :id', [':id' => $id]);
        return true;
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