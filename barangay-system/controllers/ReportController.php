<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class ReportController
{
    private const TITLES = [
        'residents'    => 'Resident List',
        'households'   => 'Household List',
        'senior'       => 'Senior Citizen List',
        'pwd'          => 'PWD List',
        'solo_parent'  => 'Solo Parent List',
        'voters'       => 'Registered Voter List',
        'certificates' => 'Certificate Issuance Report',
    ];

    public function index(): void
    {
        $certTypes = Certificate::TYPES;
        require __DIR__ . '/../views/reports/index.php';
    }

    public function generate(): void
    {
        $type = (string) ($_GET['type'] ?? '');
        if (!isset(self::TITLES[$type])) {
            redirect('page=reports&action=index');
        }
        $settings    = Settings::getAll();
        $reportTitle = self::TITLES[$type];
        $reportType  = $type;
        $filters     = $this->filters();
        $reportData  = $this->data($type, $filters);
        $exportUrl   = 'index.php?' . http_build_query(['page' => 'reports', 'action' => 'export', 'type' => $type] + $filters);
        require __DIR__ . '/../views/reports/print.php';
    }

    /** Download the report as a CSV file that opens in Excel. */
    public function export(): void
    {
        $type = (string) ($_GET['type'] ?? '');
        if (!isset(self::TITLES[$type])) {
            redirect('page=reports&action=index');
        }
        $filters = $this->filters();
        $rows    = $this->data($type, $filters);

        if ($type === 'households') {
            $head = ['No.', 'Household #', 'Household Head', 'Address', 'Members'];
            $map  = static fn($r, $i) => [$i, $r['id'], $r['last_name'] . ', ' . $r['first_name'], $r['address'], $r['member_count']];
        } elseif ($type === 'certificates') {
            $head = ['No.', 'Control No.', 'Resident', 'Type', 'Purpose', 'O.R. No.', 'Amount', 'Date Issued', 'Issued By'];
            $map  = static fn($r, $i) => [$i, Certificate::numberOf($r), $r['last_name'] . ', ' . $r['first_name'],
                cert_type_label($r['cert_type']), $r['purpose'], $r['or_number'] ?? '', $r['fee'] ?? '',
                date('Y-m-d H:i', strtotime($r['issued_at'])), $r['issued_by']];
        } else {
            $head = ['No.', 'Last Name', 'First Name', 'Middle Name', 'Birthdate', 'Age', 'Sex', 'Civil Status',
                     'Address', 'Contact Number', 'Occupation', 'Voter', 'Senior', 'PWD', 'Solo Parent'];
            $map  = static fn($r, $i) => [$i, $r['last_name'], $r['first_name'], $r['middle_name'] ?? '', $r['birthdate'],
                Resident::calculateAge($r['birthdate']), $r['sex'], $r['civil_status'], $r['address'],
                $r['contact_number'] ?? '', $r['occupation'] ?? '', $r['voter_status'] ? 'Yes' : 'No',
                Resident::isSenior($r) ? 'Yes' : 'No', $r['is_pwd'] ? 'Yes' : 'No', $r['is_solo_parent'] ? 'Yes' : 'No'];
        }

        ActivityLog::record('report_exported', 'report', null, self::TITLES[$type] . ' (' . count($rows) . ' rows)');

        $filename = str_replace(' ', '_', strtolower(self::TITLES[$type])) . '_' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // so Excel reads ñ and other letters correctly
        fputcsv($out, $head);
        $i = 0;
        foreach ($rows as $r) {
            fputcsv($out, array_map([$this, 'csvSafe'], $map($r, ++$i)));
        }
        fclose($out);
        exit;
    }

    private function data(string $type, array $f): array
    {
        switch ($type) {
            case 'residents':    return Report::getResidentList();
            case 'households':   return Report::getHouseholdList();
            case 'senior':       return Report::getSeniorList();
            case 'pwd':          return Report::getPwdList();
            case 'solo_parent':  return Report::getSoloParentList();
            case 'voters':       return Report::getVoterList();
            case 'certificates': return Report::getCertificateIssuanceReport($f['from'], $f['to'], $f['cert_type']);
        }
        return [];
    }

    private function filters(): array
    {
        $date = static fn(string $k): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : '';
        return [
            'from'      => $date('from'),
            'to'        => $date('to'),
            'cert_type' => in_array($_GET['cert_type'] ?? '', Certificate::TYPES, true) ? $_GET['cert_type'] : '',
        ];
    }

    /** Stop Excel from running a cell that starts with = + - @ as a formula. */
    private function csvSafe($v): string
    {
        $v = (string) $v;
        return ($v !== '' && strpbrk($v[0], '=+-@') !== false && !is_numeric($v)) ? "'" . $v : $v;
    }
}
