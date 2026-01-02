<?php
session_start();
if (
    !isset($_SESSION["admin_logged_in"]) ||
    $_SESSION["admin_logged_in"] !== true
) {
    header("Location: login.php");
    exit();
}

require_once "../../config/database.php";

// Logout Logic
if (isset($_GET["logout"])) {
    session_destroy();
    // Clear the remember me cookie
    setcookie("admin_remember", "", time() - 3600, "/");
    header("Location: login.php");
    exit();
}

// Handle POST Actions
$success = null;
$error = null;

// Delete Lead
if (isset($_POST["delete_id"])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
        $stmt->execute([$_POST["delete_id"]]);
        $success = "Record deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error output: " . $e->getMessage();
    }
}

// Add New Lead (Manual "New Campaign/Lead")
if (isset($_POST["action"]) && $_POST["action"] === "create_lead") {
    try {
        $sql =
            "INSERT INTO leads (full_name, email, phone, company, service, budget, message, created_at, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST["full_name"],
            $_POST["email"],
            $_POST["phone"],
            $_POST["company"] ?? "",
            $_POST["service"] ?? "General",
            $_POST["budget"] ?? "",
            $_POST["message"] ?? "Created via Admin Panel",
            $_SERVER["REMOTE_ADDR"],
        ]);
        $success = "New lead/campaign manually created.";
    } catch (PDOException $e) {
        $error = "Error creating record: " . $e->getMessage();
    }
}

// Fetch All Leads (for logic)
try {
    $stmt = $pdo->query("SELECT * FROM leads ORDER BY created_at DESC");
    $allLeads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allLeads = [];
    $error = "Database Error: " . $e->getMessage();
}

// Handle Settings Save
if (isset($_POST["action"]) && $_POST["action"] === "save_settings") {
    $newName = $_POST["display_name"] ?? "Marcus Thorne";
    try {
        $stmt = $pdo->prepare(
            "REPLACE INTO settings (setting_key, setting_value) VALUES ('display_name', ?)"
        );
        $stmt->execute([$newName]);
        $success = "Settings saved successfully to database.";
    } catch (PDOException $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Load Settings from DB
$displayName = "Marcus Thorne";
try {
    $stmt = $pdo->prepare(
        "SELECT setting_value FROM settings WHERE setting_key = 'display_name'"
    );
    $stmt->execute();
    $res = $stmt->fetchColumn();
    if ($res) {
        $displayName = $res;
    }
} catch (PDOException $e) {
    // Fallback if table missing or error
}

// Get Admin Email from Session
$adminEmail = $_SESSION["admin_email"] ?? "admin@orangedigital.com";

// --- Service Filter Logic ---
$allServicesFromDb = array_unique(array_column($allLeads, 'service')); 
$serviceFilter = $_GET['service_filter'] ?? '';

if (!empty($serviceFilter)) {
    $allLeads = array_filter($allLeads, function($l) use ($serviceFilter) {
        return $l['service'] === $serviceFilter;
    });
}

// --- Data Calculations for Dashboard ---
$totalLeads = count($allLeads);
$uniqueClients = count(array_unique(array_column($allLeads, "email")));

// Estimate Revenue
function estimateBudget($str)
{
    $str = str_replace([",", '$'], "", $str);
    if (stripos($str, "Under 1000") !== false) {
        return 500;
    }
    if (stripos($str, "25000+") !== false) {
        return 30000;
    }
    if (preg_match_all("/(\d+)/", $str, $matches)) {
        $nums = $matches[1];
        if (count($nums) >= 2) {
            return (floatval($nums[0]) + floatval($nums[1])) / 2;
        }
        if (count($nums) == 1) {
            return floatval($nums[0]);
        }
    }
    return 0;
}
$totalRevenue = 0;
$leadsByService = [];
foreach ($allLeads as $lead) {
    $val = estimateBudget($lead["budget"] ?? "");
    $totalRevenue += $val;

    $svc = $lead["service"] ?: "General";
    if (!isset($leadsByService[$svc])) {
        $leadsByService[$svc] = 0;
    }
    $leadsByService[$svc]++;
}
$topService = "";
$maxCount = 0;
foreach ($leadsByService as $svc => $count) {
    if ($count > $maxCount) {
        $maxCount = $count;
        $topService = $svc;
    }
}

// --- View Router ---
$view = $_GET["view"] ?? "dashboard";
?>
<!DOCTYPE html>
<html class="light scroll-smooth" lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Admin Panel - Orange Digital</title>
    <link href="https://fonts.googleapis.com" rel="preconnect" />
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#FF6B00",
                        "primary-dark": "#CC5600",
                        "sidebar": "#1C202F",
                        "sidebar-border": "#2A3042",
                        "background-dark": "#111827",
                    },
                    fontFamily: { "sans": ["Inter", "sans-serif"] },
                },
            },
        }
    </script>
    <style>
        .custom-scroll::-webkit-scrollbar { height: 6px; width: 6px; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
        .custom-scroll::-webkit-scrollbar-track { background-color: transparent; }
    </style>
</head>

<body class="bg-gray-50 dark:bg-background-dark text-slate-800 dark:text-gray-100 font-sans antialiased h-screen flex overflow-hidden">

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-sidebar text-white flex flex-col flex-shrink-0 transition-transform duration-300 ease-in-out z-50 -translate-x-full md:translate-x-0 md:static border-r border-sidebar-border shadow-2xl md:shadow-none">
        <div class="h-20 flex items-center px-6 border-b border-sidebar-border">
            <div class="flex items-center gap-3">
                <div class="size-8 bg-primary rounded-lg flex items-center justify-center text-white">
                    <span class="material-symbols-outlined text-lg">rocket_launch</span>
                </div>
                <span class="font-bold text-lg tracking-tight">Orange Digital</span>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto py-2 px-4 space-y-1 mt-6">
            <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4 px-2">Overview</div>

            <?php
        $navItems = [
            'dashboard' => ['icon' => 'dashboard', 'label' => 'Dashboard'],
            'clients'   => ['icon' => 'group', 'label' => 'Clients'],
            'campaigns' => ['icon' => 'campaign', 'label' => 'Campaigns'],
        ];
        foreach ($navItems as $key => $item):
            $active = $view === $key;
            $classes = $active 
                ? "bg-primary text-white shadow-lg shadow-primary/20" 
                : "text-gray-400 hover:text-white hover:bg-white/5";
        ?>
                <a href="?view=<?= $key ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?= $classes ?>">
                    <span class="material-symbols-outlined text-[20px]"><?= $item['icon'] ?></span>
                    <?= $item['label'] ?>
                </a>
                <?php endforeach; ?>

                    <a href="?view=leads" class="flex items-center justify-between px-4 py-3 rounded-xl font-medium transition-all <?= $view === 'leads' ? 'bg-primary text-white' : 'text-gray-400 hover:text-white hover:bg-white/5' ?>">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[20px]">leaderboard</span> Leads
                        </div>
                        <span class="bg-primary text-white text-[10px] font-bold px-1.5 py-0.5 rounded-md border border-white/20"><?= count($allLeads) ?></span>
                    </a>

                    <a href="?view=settings" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?= $view === 'settings' ? 'bg-primary text-white' : 'text-gray-400 hover:text-white hover:bg-white/5' ?>">
                        <span class="material-symbols-outlined text-[20px]">settings</span> Settings
                    </a>
        </nav>

        <div class="p-4 border-t border-sidebar-border">
            <a href="?logout=true" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/5 transition-all group">
                <div class="size-10 rounded-full bg-gray-700 flex items-center justify-center overflow-hidden border border-gray-600">
                    <img src="https://ui-avatars.com/api/?name=Admin+User&background=random" alt="Admin" class="w-full h-full object-cover">
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-white truncate">
                        <?= htmlspecialchars($displayName) ?>
                    </p>
                    <p class="text-xs text-gray-400 truncate">Admin Account</p>
                </div>
                <span class="material-symbols-outlined text-gray-500 group-hover:text-white transition-colors">logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-full overflow-hidden bg-white dark:bg-gray-900 md:bg-[#FAFAFA]">

        <!-- Top Header -->
        <header class="h-20 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between px-6 z-10 sticky top-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="md:hidden p-2 text-gray-500 hover:bg-gray-100 rounded-lg"><span class="material-symbols-outlined">menu</span></button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white capitalize"><?= $view ?> Overview</h1>
            </div>
            <!-- Spacer / Future Tools -->
            <div></div>
        </header>

        <!-- Scrollable Body -->
        <main class="flex-1 overflow-y-auto custom-scroll p-4 md:p-8">

            <!-- Page Actions -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <?php if ($view === 'leads'): ?>
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
                    <div class="relative">
                        <select name="service_filter" onchange="this.form.submit()" class="h-10 pl-4 pr-10 rounded-xl border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm focus:border-primary focus:ring-primary cursor-pointer">
                            <option value="">All Services</option>
                            <?php 
                                $services = ['SEO Optimization', 'PPC Management', 'Content Marketing', 'Web Design Dev', 'Analytics & Data', 'Other'];
                                // Merge with captured DB services
                                $services = array_unique(array_merge($services, $allServicesFromDb));
                                sort($services); // Optional: sort nicely
                                foreach($services as $s): 
                                    if(empty($s)) continue;
                            ?>
                                <option value="<?= htmlspecialchars($s) ?>" <?= $serviceFilter === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <!-- Validation Messages -->
            <?php if ($success): ?>
                <div class="bg-green-50 text-green-700 p-4 rounded-xl my-6 flex items-center gap-2 border border-green-100"><span class="material-symbols-outlined">check_circle</span>
                    <?= $success ?>
                </div>
                <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="bg-red-50 text-red-700 p-4 rounded-xl mb-6 flex items-center gap-2 border border-red-100"><span class="material-symbols-outlined">error</span>
                            <?= $error ?>
                        </div>
                        <?php endif; ?>

            <?php if ($view === 'dashboard'): ?>
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Revenue -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
                        <div class="flex justify-between items-start mb-4">
                            <div class="size-10 rounded-full bg-orange-50 text-orange-500 flex items-center justify-center"><span class="material-symbols-outlined text-xl">attach_money</span></div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 dark:text-white mb-1">$
                            <?= number_format($totalRevenue) ?>
                        </div>
                        <div class="text-sm text-gray-500">Pipeline Value (Est.)</div>
                    </div>
                    <!-- Active Clients -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
                        <div class="flex justify-between items-start mb-4">
                            <div class="size-10 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center"><span class="material-symbols-outlined text-xl">group</span></div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 dark:text-white mb-1">
                            <?= $uniqueClients ?>
                        </div>
                        <div class="text-sm text-gray-500">Active Prospects</div>
                    </div>
                    <!-- Top Service -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
                        <div class="flex justify-between items-start mb-4">
                            <div class="size-10 rounded-full bg-purple-50 text-purple-500 flex items-center justify-center"><span class="material-symbols-outlined text-xl">trending_up</span></div>
                        </div>
                        <div class="text-2xl font-bold text-gray-900 dark:text-white mb-1 truncate">
                            <?= $topService ?: 'N/A' ?>
                        </div>
                        <div class="text-sm text-gray-500">Top Interest</div>
                    </div>
                    <!-- Total Leads -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
                        <div class="flex justify-between items-start mb-4">
                            <div class="size-10 rounded-full bg-teal-50 text-teal-500 flex items-center justify-center"><span class="material-symbols-outlined text-xl">inbox</span></div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 dark:text-white mb-1">
                            <?= $totalLeads ?>
                        </div>
                        <div class="text-sm text-gray-500">Total Inbound</div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

                    <!-- 1. Revenue Growth Chart (Vertical) -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col h-96">
                        <div class="flex justify-between items-start mb-8">
                            <div>
                                <h3 class="font-bold text-lg text-gray-900 dark:text-white">Revenue Growth</h3>
                                <p class="text-sm text-gray-500">Estimated value over the last 6 months</p>
                            </div>
                        </div>

                        <div class="flex-1 flex items-end justify-between gap-2 md:gap-4 px-2">
                            <?php 
                            // Calculate Revenue last 6 months
                            $months = [];
                            for ($i = 5; $i >= 0; $i--) {
                                $m = date('Y-m', strtotime("-$i months"));
                                $months[$m] = 0;
                            }
                            // Re-loop leads to sum budget
                            foreach ($allLeads as $lead) {
                                $m = date('Y-m', strtotime($lead['created_at']));
                                if (isset($months[$m])) {
                                    $months[$m] += estimateBudget($lead['budget'] ?? '');
                                }
                            }
                            
                            $maxRev = max($months) ?: 1;
                            
                            foreach($months as $m => $val):
                                $pct = ($val / $maxRev) * 100;
                                $pct = max($pct, 5); // min height
                                $isMax = ($val === max($months) && $val > 0);
                                $displayVal = ($val > 1000) ? '$' . round($val/1000, 1) . 'k' : '$' . $val;
                                $barColor = $isMax ? 'bg-primary' : 'bg-orange-100 dark:bg-gray-700';
                            ?>
                            <div class="flex flex-col items-center flex-1 h-full justify-end group transition-all relative">
                                <!-- Floating Label for Max or Hover -->
                                <div class="absolute bottom-full mb-2 opacity-0 group-hover:opacity-100 <?= $isMax ? 'opacity-100' : '' ?> transition-opacity z-10">
                                    <div class="bg-gray-900 text-white text-xs font-bold px-2 py-1 rounded-lg shadow-lg whitespace-nowrap">
                                        <?= $displayVal ?>
                                    </div>
                                </div>

                                <div class="w-full max-w-[60px] rounded-t-xl overflow-hidden relative" style="height: <?= $pct ?>%;">
                                    <div class="w-full h-full <?= $barColor ?> transition-all duration-700 ease-out group-hover:bg-primary"></div>
                                </div>
                                <span class="text-xs font-bold text-gray-400 mt-3 uppercase"><?= date('M', strtotime($m)) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 2. Service Popularity Chart (Vertical) -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col h-96">
                        <div class="flex justify-between items-start mb-8">
                            <div>
                                <h3 class="font-bold text-lg text-gray-900 dark:text-white">Service Popularity</h3>
                                <p class="text-sm text-gray-500">Top requested categories</p>
                            </div>
                        </div>

                        <div class="flex-1 flex items-end justify-between gap-2 md:gap-4 px-2">
                            <?php 
                            $svcCounts = [];
                            foreach ($allLeads as $l) {
                                $s = $l['service'] ?: 'General';
                                if(!isset($svcCounts[$s])) $svcCounts[$s]=0;
                                $svcCounts[$s]++;
                            }
                            arsort($svcCounts);
                            $top5 = array_slice($svcCounts, 0, 5);
                            $maxCount = max($top5) ?: 1;
                            
                            foreach($top5 as $svc => $cnt):
                                $pct = ($cnt / $maxCount) * 100;
                                $pct = max($pct, 5);
                                
                                // Match Revenue Chart Color Logic
                                $isMaxSvc = ($cnt === $maxCount && $cnt > 0);
                                $barColor = $isMaxSvc ? 'bg-primary' : 'bg-orange-100 dark:bg-gray-700';
                            ?>
                            <div class="flex flex-col items-center flex-1 h-full justify-end group relative cursor-pointer">
                                <!-- Floating Label -->
                                <div class="absolute bottom-full mb-2 opacity-0 group-hover:opacity-100 <?= $isMaxSvc ? 'opacity-100' : '' ?> transition-opacity z-10">
                                    <div class="bg-gray-900 text-white text-xs font-bold px-2 py-1 rounded-lg shadow-lg">
                                        <?= $cnt ?> Leads
                                    </div>
                                </div>

                                <div class="w-full max-w-[50px] rounded-t-xl overflow-hidden relative" style="height: <?= $pct ?>%;">
                                    <div class="w-full h-full <?= $barColor ?> transition-all duration-700 ease-out group-hover:bg-primary"></div>
                                </div>
                                <span class="text-[10px] md:text-xs font-bold text-gray-400 mt-3 uppercase truncate w-full text-center" title="<?= $svc ?>"><?= explode(' ', $svc)[0] ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity (Moved below) -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm mb-8">
                    <h3 class="font-bold text-lg text-gray-900 dark:text-white mb-4">Recent Activity</h3>
                    <div class="space-y-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php foreach(array_slice($allLeads, 0, 4) as $act): ?>
                            <div class="flex gap-3 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors border border-transparent hover:border-gray-100">
                                <div class="mt-1 size-2 rounded-full bg-primary flex-shrink-0"></div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">New lead:
                                        <?= htmlspecialchars($act['full_name']) ?>
                                    </p>
                                    <p class="text-xs text-gray-500 pl-0">
                                        <?= date('M d, H:i', strtotime($act['created_at'])) ?>
                                    </p>
                                    <span class="inline-block mt-1 text-[10px] bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded"><?= htmlspecialchars($act['service']) ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php if ($view === 'clients'): ?>
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="font-bold text-lg">Client Directory</h3>
                </div>
                <?php 
                    // Group by email to distinct clients
                    $clients = [];
                    foreach($allLeads as $l) { $clients[$l['email']] = $l; }
                ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-6 py-3 text-xs uppercase text-gray-500 font-bold whitespace-nowrap">Name</th>
                                    <th class="px-6 py-3 text-xs uppercase text-gray-500 font-bold whitespace-nowrap">Contact</th>
                                    <th class="px-6 py-3 text-xs uppercase text-gray-500 font-bold whitespace-nowrap">Company</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach($clients as $c): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-bold whitespace-nowrap">
                                            <?= htmlspecialchars($c['full_name']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">
                                            <?= htmlspecialchars($c['email']) ?>
                                                <br>
                                                <?= htmlspecialchars($c['phone']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                                            <?= htmlspecialchars($c['company'] ?: 'N/A') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
            </div>
        <?php endif; ?>

        <?php if ($view === 'campaigns'): ?>
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="font-bold text-lg">Services / Campaigns Performance</h3>
                    <p class="text-xs text-gray-500 mt-1">Campaign names are automatically defined by the <strong>Service</strong> field in lead records.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-6 py-3 text-xs uppercase text-gray-500 font-bold whitespace-nowrap">Service Name</th>
                                <th class="px-6 py-3 text-xs uppercase text-gray-500 font-bold whitespace-nowrap">Total Leads</th>
                                <th class="px-6 py-3 text-xs uppercase text-gray-500 font-bold whitespace-nowrap">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($leadsByService as $svc => $count): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 font-bold text-primary whitespace-nowrap">
                                        <?= htmlspecialchars($svc) ?>
                                    </td>
                                    <td class="px-6 py-4 font-bold whitespace-nowrap">
                                        <?= $count ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 bg-green-100 text-green-700 text-xs rounded-full font-bold">Active</span></td>
                                </tr>
                                <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($view === 'settings'): ?>
            <div class="max-w-2xl bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-8">
                <h3 class="text-xl font-bold mb-6">Account Settings</h3>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="save_settings">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Display Name</label>
                        <input type="text" name="display_name" value="<?= htmlspecialchars($displayName) ?>" class="w-full rounded-xl border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Email Address</label>
                        <input type="email" value="<?= htmlspecialchars($adminEmail) ?>" class="w-full rounded-xl border-gray-300 bg-gray-100 text-gray-500" disabled>
                        <p class="text-xs text-gray-400 mt-1">Email cannot be changed here.</p>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="px-6 py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark">Save Changes</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

        <?php if ($view === 'leads'): ?>
            <div class="mt-8 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="font-bold text-lg">Inbound Leads</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">Sender</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">Service</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">Message Preview</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <?php foreach ($allLeads as $lead): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-gray-900 dark:text-gray-100">
                                            <?= htmlspecialchars($lead['full_name']) ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?= htmlspecialchars($lead['company'] ?: 'Individual') ?>
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            <?= $lead['email'] ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-2 py-1 bg-primary-dark text-white text-xs font-bold rounded-md"><?= htmlspecialchars($lead['service']) ?></span>
                                        <div class="text-xs text-gray-400 mt-1 px-2 py-1">
                                            <?= $lead['budget'] ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-600 dark:text-gray-300 truncate max-w-xs">
                                            <?= htmlspecialchars($lead['message']) ?>
                                        </div>
                                        <div class="text-xs text-gray-400 mt-1">
                                            <?= date('M d, Y', strtotime($lead['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button onclick='openModal(<?= json_encode($lead) ?>)' class="text-gray-400 hover:text-primary p-1"><span class="material-symbols-outlined">visibility</span></button>
                                        <button onclick="openDeleteModal(<?= $lead['id'] ?>)" class="text-gray-400 hover:text-red-600 p-1"><span class="material-symbols-outlined">delete</span></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        </main>
    </div>

    <!-- Detail Modal -->
    <div id="leadModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closeModal()"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4" style="pointer-events: none;">
            <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden" style="pointer-events: auto;">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold" id="modal-name"></h3>
                        <button onclick="closeModal()" class="text-gray-400 hover:text-red-500"><span class="material-symbols-outlined">close</span></button>
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-50 p-3 rounded-xl"><span class="block text-xs font-bold text-gray-400">EMAIL</span><span id="modal-email" class="font-medium text-sm text-gray-800 text-wrap break-all"></span></div>
                            <div class="bg-gray-50 p-3 rounded-xl"><span class="block text-xs font-bold text-gray-400">PHONE</span><span id="modal-phone" class="font-medium text-sm text-gray-800"></span></div>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-xl"><span class="block text-xs font-bold text-gray-400">MESSAGE</span>
                            <p id="modal-message" class="text-sm text-gray-600 mt-1"></p>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-2">
                        <a id="modal-mailto" href="#" class="px-6 py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark">Reply via Email</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Lead/Campaign Modal -->
    <div id="createModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closeCreateModal()"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4" style="pointer-events: none;">
            <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden" style="pointer-events: auto;">
                <form method="POST" class="p-6">
                    <input type="hidden" name="action" value="create_lead">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold">New Lead Record</h3>
                        <button type="button" onclick="closeCreateModal()" class="text-gray-400 hover:text-red-500"><span class="material-symbols-outlined">close</span></button>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-bold text-gray-500">FULL NAME</label>
                            <input required name="full_name" class="w-full rounded-lg border-gray-300 mt-1">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-gray-500">EMAIL</label>
                                <input required name="email" type="email" class="w-full rounded-lg border-gray-300 mt-1">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500">PHONE</label>
                                <input required name="phone" class="w-full rounded-lg border-gray-300 mt-1">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-gray-500">SERVICE</label>
                                <select name="service" class="w-full rounded-lg border-gray-300 mt-1">
                                    <option disabled="" selected="" value="">Select a service</option>
                                    <option>SEO Optimization</option>
                                    <option>PPC Management</option>
                                    <option>Content Marketing</option>
                                    <option>Web Design Dev</option>
                                    <option>Analytics Data</option>
                                    <option>Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500">Budget Range</label>
                                <select id="budget" name="budget" class="h-12 w-full rounded-xl border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-background-dark px-5 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all cursor-pointer">
                                    <option disabled="" selected="" value="">Select budget range</option>
                                    <option>Less than $1k</option>
                                    <option>$1k - $5k</option>
                                    <option>$5k - $10k</option>
                                    <option>$10k+</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-gray-500">MESSAGE</label>
                            <textarea name="message" class="w-full rounded-lg border-gray-300 mt-1" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-2">
                        <button class="px-6 py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark">Create Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Detail Modal
        function openModal(data) {
            document.getElementById('modal-name').textContent = data.full_name;
            document.getElementById('modal-email').textContent = data.email;
            document.getElementById('modal-phone').textContent = data.phone;
            document.getElementById('modal-message').textContent = data.message;
            document.getElementById('modal-mailto').href = "mailto:" + data.email;
            document.getElementById('leadModal').classList.remove('hidden');
        }
        function closeModal() { document.getElementById('leadModal').classList.add('hidden'); }

        // Create Modal
        function openCreateModal() { document.getElementById('createModal').classList.remove('hidden'); }
        function closeCreateModal() { document.getElementById('createModal').classList.add('hidden'); }

        // Delete Modal
        function openDeleteModal(id) {
            document.getElementById('deleteInput').value = id;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }

        // Sidebar For Mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            // Allow transitions
            sidebar.classList.remove('hidden');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                // Open
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                // Close
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }
    </script>
    <!-- Delete Modal -->
    <div id="deleteModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl overflow-hidden p-6 text-center animate-fade-in-up">
                <div class="size-12 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <span class="material-symbols-outlined text-2xl">delete</span>
                </div>
                <h3 class="text-xl font-bold mb-2">Delete Record?</h3>
                <p class="text-sm text-gray-500 mb-6">This action cannot be undone. Are you sure you want to proceed?</p>

                <div class="flex gap-3">
                    <button onclick="closeDeleteModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200">Cancel</button>
                    <form method="POST" class="flex-1">
                        <input type="hidden" name="delete_id" id="deleteInput">
                        <button type="submit" class="w-full px-4 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
