<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Dashboard.php';

class DashboardController
{
    public function index(): void
    {
        Auth::requireAuth();
        $stats   = Dashboard::getStats();
        $recent  = Dashboard::getRecentCertificates(10);
        require __DIR__ . '/../views/dashboard/index.php';
    }
}
