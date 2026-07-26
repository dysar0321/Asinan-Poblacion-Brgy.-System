<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';

class DashboardController
{
    public function index(): void
    {
        Auth::requireAuth();
        require __DIR__ . '/../views/dashboard/index.php';
    }
}
