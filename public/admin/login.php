<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? "";
    // Also support fallback to 'username' if someone tries the old way, but UI only sends email.
    $password = $_POST["password"] ?? "";
    $remember = isset($_POST["remember-me"]);
    require_once "../../config/database.php";

    try {
        $stmt = $pdo->prepare(
            "SELECT * FROM admins WHERE email = ? OR username = ?"
        );
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password_hash"])) {
            $_SESSION["admin_logged_in"] = true;
            $_SESSION["admin_id"] = $user["id"];
            $_SESSION["admin_email"] = $user["email"];

            if ($remember) {
                // Set a cookie for 30 days
                setcookie("admin_remember", "true", time() + 86400 * 30, "/");
            }

            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid credentials";
        }
    } catch (PDOException $e) {
        $error = "System Error: " . $e->getMessage();
    }
} else {
    // Check for remember me cookie if not a POST request
    if (
        isset($_COOKIE["admin_remember"]) &&
        $_COOKIE["admin_remember"] === "true"
    ) {
        $_SESSION["admin_logged_in"] = true;
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html class="light scroll-smooth" lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Admin Login - Orange Digital</title>
    <meta content="Internal admin login for Orange Digital Agency." name="description" />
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
                        "secondary": "#1F2937",
                        "background-light": "#FFFFFF",
                        "background-off-white": "#F9FAFB",
                        "background-dark": "#111827",
                        "background-dark-card": "#1F2937",
                        "surface-light": "#F9FAFB",
                        "surface-dark": "#1F2937"
                    },
                    fontFamily: {
                        "sans": ["Inter", "sans-serif"],
                        "display": ["Inter", "sans-serif"],
                        "body": ["Inter", "sans-serif"]
                    },
                    borderRadius: { 
                        "DEFAULT": "0.5rem", 
                        "lg": "0.75rem", 
                        "xl": "1rem", 
                        "2xl": "1.5rem", 
                        "full": "9999px" 
                    },
                    boxShadow: {
                        "soft": "0 4px 20px -2px rgba(0, 0, 0, 0.05)",
                        "glow": "0 0 15px rgba(255, 107, 0, 0.3)"
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.8s ease-out forwards',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                },
            },
        }
    </script>
    <style>
        .gradient-mesh {
            background-color: hsla(25, 100%, 50%, 0);
            background-image: radial-gradient(at 84% 15%, hsla(25, 100%, 50%, 0.1) 0px, transparent 50%),
            radial-gradient(at 10% 20%, hsla(260, 100%, 65%, 0.05) 0px, transparent 50%),
            radial-gradient(at 80% 90%, hsla(25, 100%, 50%, 0.05) 0px, transparent 50%);
        }
    </style>
</head>

<body class="bg-background-light dark:bg-background-dark text-secondary dark:text-gray-100 font-sans antialiased selection:bg-primary selection:text-white min-h-screen flex flex-col justify-center relative overflow-hidden">
    <div class="absolute inset-0 z-0 gradient-mesh opacity-60 pointer-events-none"></div>
    <div class="absolute -top-40 -right-40 w-96 h-96 bg-primary/10 rounded-full blur-3xl animate-pulse z-0"></div>
    <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl z-0"></div>
    <main class="w-full max-w-md mx-auto p-6 relative z-10">
        <div class="bg-white dark:bg-background-dark-card rounded-2xl shadow-2xl shadow-primary/5 border border-gray-100 dark:border-gray-800 p-8 md:p-10 animate-fade-in-up">
            <div class="flex flex-col items-center justify-center gap-4 mb-8">
                <div class="flex items-center gap-3">
                    <div class="size-10 bg-primary rounded-lg flex items-center justify-center text-white shadow-lg shadow-primary/20">
                        <span class="material-symbols-outlined text-2xl">rocket_launch</span>
                    </div>
                    <span class="font-display font-bold text-xl tracking-tight text-secondary dark:text-white">Orange Digital</span>
                </div>
                <div class="text-center mt-2">
                    <h1 class="text-2xl font-black text-secondary dark:text-white tracking-tight">Admin Portal</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Sign in to manage your dashboard</p>
                </div>
            </div>

            <?php if (isset($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 text-sm flex items-center gap-2 animate-fade-in-up">
                    <span class="material-symbols-outlined text-lg">error</span>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                    <form action="" class="space-y-5" method="POST">
                        <div>
                            <label class="block text-sm font-bold text-secondary dark:text-gray-300 mb-2 ml-1" for="email">
                                Email or Username
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <span class="material-symbols-outlined text-gray-400 text-xl">person</span>
                                </div>
                                <input class="w-full h-12 rounded-xl border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-background-dark pl-11 pr-4 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all text-sm font-medium" id="email" name="email" placeholder="admin@orangedigital.com"
                                required="" type="text" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-secondary dark:text-gray-300 mb-2 ml-1" for="password">
                                Password
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <span class="material-symbols-outlined text-gray-400 text-xl">lock</span>
                                </div>
                                <input class="w-full h-12 rounded-xl border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-background-dark pl-11 pr-12 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all text-sm font-medium" id="password" name="password"
                                placeholder="••••••••" required="" type="password" />
                                <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-primary transition-colors focus:outline-none">
                                    <span id="password-toggle-icon" class="material-symbols-outlined text-xl">visibility</span>
                                </button>
                            </div>
                            <script>
                                function togglePassword() {
                                    const passwordInput = document.getElementById('password');
                                    const icon = document.getElementById('password-toggle-icon');
                                    
                                    if (passwordInput.type === 'password') {
                                        passwordInput.type = 'text';
                                        icon.textContent = 'visibility_off';
                                    } else {
                                        passwordInput.type = 'password';
                                        icon.textContent = 'visibility';
                                    }
                                }
                            </script>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <div class="flex items-center">
                                <input class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary cursor-pointer" id="remember-me" name="remember-me" type="checkbox" />
                                <label class="ml-2 block text-sm text-gray-600 dark:text-gray-400 cursor-pointer select-none" for="remember-me">
                                    Remember me
                                </label>
                            </div>
                            <div class="text-sm">
                                <a href="javascript:void(0)" onclick="openForgotModal()" class="font-bold text-primary hover:text-primary-dark transition-colors">
                        Forgot password?
                    </a>
                            </div>
                        </div>
                        <button class="w-full flex justify-center items-center gap-2 bg-primary hover:bg-primary-dark text-white font-bold h-12 rounded-xl shadow-lg shadow-primary/20 transition-all hover:-translate-y-0.5 mt-2" type="submit">
                            Sign In <span class="material-symbols-outlined text-lg">login</span>
                        </button>
                    </form>

                    <!-- Forgot Password Modal -->
                    <div id="forgotModal" class="fixed inset-0 z-50 hidden" aria-modal="true" role="dialog">
                        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeForgotModal()"></div>
                        <div class="fixed inset-0 z-10 flex items-center justify-center p-4">
                            <div class="bg-white dark:bg-background-dark-card w-full max-w-sm rounded-2xl shadow-2xl p-6 relative animate-fade-in-up">
                                <button onclick="closeForgotModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                                    <span class="material-symbols-outlined">close</span>
                                </button>

                                <div class="text-center mb-6">
                                    <div class="size-12 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <span class="material-symbols-outlined text-2xl">lock_reset</span>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Reset Password</h3>
                                    <p class="text-sm text-gray-500 mt-1">Enter your email for instructions.</p>
                                </div>

                                <form onsubmit="handleForgotSubmit(event)" class="space-y-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Email Address</label>
                                        <input type="email" required placeholder="admin@orangedigital.com" class="w-full h-11 rounded-xl border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-background-dark px-4 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all text-sm">
                                    </div>
                                    <button type="submit" class="w-full bg-primary hover:bg-primary-dark text-white font-bold h-11 rounded-xl shadow-lg shadow-primary/20 transition-all hover:-translate-y-0.5">
                                        Send Reset Link
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <script>
                        function openForgotModal() {
                            document.getElementById('forgotModal').classList.remove('hidden');
                        }
                    
                        function closeForgotModal() {
                            document.getElementById('forgotModal').classList.add('hidden');
                        }
                    
                        function handleForgotSubmit(e) {
                            e.preventDefault();
                            // Mock backend process
                            const btn = e.target.querySelector('button');
                            const originalText = btn.innerText;
                            btn.innerText = 'Sending...';
                            btn.disabled = true;
                    
                            setTimeout(() => {
                                closeForgotModal();
                                showNotification('Reset Link Sent', 'If an account exists with this email, a password reset link has been sent to your inbox.');
                                btn.innerText = originalText;
                                btn.disabled = false;
                            }, 1500);
                        }
                        
                        function showNotification(title, message) {
                            document.getElementById('notify-title').innerText = title;
                            document.getElementById('notify-message').innerText = message;
                            document.getElementById('notifyModal').classList.remove('hidden');
                        }
                        function closeNotifyModal() {
                            document.getElementById('notifyModal').classList.add('hidden');
                        }
                    </script>
                    <div class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-800 text-center">
                        <p class="text-xs text-gray-400 flex items-center justify-center gap-1">
                            <span class="material-symbols-outlined text-sm">lock</span> Secured by Orange Digital Internal Systems
                        </p>
                    </div>
        </div>
        <div class="text-center mt-8 animate-fade-in-up" style="animation-delay: 0.1s;">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Need access? <a class="font-bold text-primary hover:text-primary-dark transition-colors" href="#">Contact IT Support</a>
            </p>
        </div>
    </main>

    <!-- Notification Modal -->
    <div id="notifyModal" class="fixed inset-0 z-[60] hidden" aria-modal="true" role="dialog">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeNotifyModal()"></div>
        <div class="fixed inset-0 z-10 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-background-dark-card w-full max-w-sm rounded-2xl shadow-2xl p-6 relative animate-fade-in-up text-center">
                <div class="size-12 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <span class="material-symbols-outlined text-2xl">check_circle</span>
                </div>
                <h3 id="notify-title" class="text-lg font-bold text-gray-900 dark:text-white mb-2">Success</h3>
                <p id="notify-message" class="text-sm text-gray-500 mb-6">Action completed successfully.</p>
                <button onclick="closeNotifyModal()" class="w-full bg-primary hover:bg-primary-dark text-white font-bold h-11 rounded-xl shadow-lg shadow-primary/20 transition-all">
                    OK, Got it
                </button>
            </div>
        </div>
    </div>
</body>
</html>
