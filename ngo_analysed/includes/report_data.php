<?php
/*
 * report_data.php  -  collects the data for ONE generated report.
 *
 * It is used by two pages so the PDF page and the Excel file always show the same numbers:
 *      report_view.php    (screen / Save as PDF)
 *      report_export.php  (Excel file)
 *
 * getReportData() returns an array with three parts:
 *      'title'    the heading of the report
 *      'headers'  the column names
 *      'rows'     the lines of the table
 */

// The report types the administrator can choose from (Business Rule 12)
const REPORT_TYPES = ['Screening Records', 'Risk Distribution Summary', 'Activity Summary'];

function getReportData(array $report): array
{
    $start = $report['StartDate'];
    $end   = $report['EndDate'];

    switch ($report['ReportType']) {

        // ---- 1. Every screening record in the date range -----------------------
        case 'Screening Records':
            $records = repoReportScreeningRows($start, $end);
            $rows    = [];
            foreach ($records as $r) {
                $rows[] = [$r['ScreeningID'], $r['SscreeningDate'], $r['Cname'], $r['Pname'],
                           $r['SRscore'] . ' / 20', $r['SRriskLevel']];
            }
            return ['title'   => 'Screening Records Report',
                    'headers' => ['Screening ID', 'Date', 'Child', 'Parent', 'Score', 'Risk level'],
                    'rows'    => $rows];

        // ---- 2. How many screenings in each risk level (no personal data) -------
        case 'Risk Distribution Summary':
            $byLevel = repoRiskCounts($start, $end);
            $total   = array_sum($byLevel);
            $rows    = [];
            foreach ($byLevel as $level => $count) {
                $percent = $total > 0 ? round($count / $total * 100, 1) : 0;
                $rows[]  = [$level, $count, $percent . '%'];
            }
            $rows[] = ['Total', $total, $total > 0 ? '100%' : '0%'];
            return ['title'   => 'Risk Distribution Summary',
                    'headers' => ['Risk level', 'Number of screenings', 'Percentage'],
                    'rows'    => $rows];

        // ---- 3. Daily routine activities by status (from the Daily Routine module)
        case 'Activity Summary':
            $counts = repoActivityStatsInRange($start, $end);
            $rows   = [];
            foreach ($counts as $c) {
                $rows[] = [$c['status'], (int)$c['total']];
            }
            return ['title'   => 'Daily Routine Activity Summary',
                    'headers' => ['Activity status', 'Number of activities'],
                    'rows'    => $rows];
    }

    return ['title' => 'Unknown report', 'headers' => [], 'rows' => []];
}