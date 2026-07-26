<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Barangay System</title>
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>
<body class="min-h-screen bg-gray-50">

    <!-- Navbar -->
    <nav class="bg-blue-600 text-white px-6 py-4 flex items-center justify-between shadow">
        <span class="font-bold text-lg">Barangay Asinan Poblacion</span>
        <div class="flex items-center gap-4 text-sm">
            <span>Welcome, <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></span>
            <a href="index.php?page=auth&action=logout"
               class="bg-white text-blue-600 px-3 py-1 rounded hover:bg-blue-50 font-medium transition-colors">
               Logout
            </a>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto mt-16 px-4 text-center">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-blue-100 rounded-full mb-6">
            <svg class="w-10 h-10 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h1 class="text-3xl font-bold text-blue-900 mb-2">You're logged in!</h1>
        <p class="text-gray-500 mb-8">The full dashboard is being built. More modules coming soon.</p>

        <div class="grid grid-cols-2 gap-4 max-w-sm mx-auto text-sm">
            <a href="index.php?page=auth&action=changePasswordForm"
               class="bg-white border border-gray-200 rounded-xl p-4 hover:border-blue-300 hover:shadow transition-all text-blue-700 font-medium">
               Change Password
            </a>
            <a href="index.php?page=auth&action=logout"
               class="bg-white border border-gray-200 rounded-xl p-4 hover:border-red-200 hover:shadow transition-all text-red-500 font-medium">
               Logout
            </a>
        </div>
    </div>

</body>
</html>
