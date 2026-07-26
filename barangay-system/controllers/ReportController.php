<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/Resident.php';

class ReportController
{
    public function index(): void
    {
        Auth::requireAuth();
        require __DIR__ . '/../views/reports/index.php';
    }

    public function generate(): void
    {
        Auth::requireAuth();
        $type     = $_GET['type'] ?? '';
        $settings = Settings::getAll();

        $typeMap = [
            'residents'    => ['title' => 'Resident List',             'data' => Report::getResidentList()],
            'households'   => ['title' => 'Household List',            'data' => Report::getHouseholdList()],
            'senior'       => ['title' => 'Senior Citizen List',       'data' => Report::getSeniorList()],
            'pwd'          => ['title' => 'PWD List',                  'data' => Report::getPwdList()],
            'solo_parent'  => ['title' => 'Solo Parent List',          'data' => Report::getSoloParentList()],
            'certificates' => ['title' => 'Certificate Issuance Report','data' => Report::getCertificateIssuanceReport()],
        ];

        if (!isset($typeMap[$type])) {
            header('Location: index.php?page=reports&action=index');
            exit;
        }

        $reportTitle = $typeMap[$type]['title'];
        $reportData  = $typeMap[$type]['data'];
        $reportType  = $type;

        require __DIR__ . '/../views/reports/print.php';
    }
}
