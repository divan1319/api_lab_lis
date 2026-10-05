<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="LabLIS - Sistema de Información de Laboratorio Clínico. Acceso al portal institucional.">
    <meta name="theme-color" content="#0284c7">

    <title>LabLIS | Sistema de Información de Laboratorio Clínico</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        }
    </script>
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white dark:bg-[#070b14] dark:text-slate-200 transition-colors duration-200 flex flex-col justify-between">
    @php
        $loginUrl = route('filament.dashboard.auth.login');
        $dashboardUrl = route('filament.dashboard.pages.dashboard');
        $isAuthenticated = auth()->check();
        $user = auth()->user();
    @endphp

    <!-- Subtle Background Glows -->
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[60rem] h-[30rem] bg-gradient-to-tr from-sky-400/20 via-cyan-400/15 to-blue-600/10 blur-[130px] rounded-full dark:from-sky-600/15 dark:via-cyan-500/10 dark:to-blue-900/20"></div>
        <div class="absolute -bottom-40 right-1/4 w-[40rem] h-[25rem] bg-cyan-400/10 dark:bg-cyan-600/10 blur-[120px] rounded-full"></div>
    </div>

    <!-- Header / Navbar Minimalista -->
    <header class="w-full max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
        <!-- Logo -->
        <a href="{{ route('home') }}" class="group flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-600 to-cyan-500 text-white shadow-md shadow-sky-500/25 group-hover:scale-105 transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                </svg>
            </div>
            <div>
                <span class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Lab<span class="text-sky-500">LIS</span>
                </span>
                <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 -mt-1">
                    Sistema de Información de Laboratorio
                </span>
            </div>
        </a>

        <!-- Controls: Theme toggle & direct login button -->
        <div class="flex items-center gap-3">
            <button onclick="toggleTheme()" type="button" aria-label="Cambiar tema" class="p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-200/60 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition">
                <svg class="w-5 h-5 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9h-1m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg class="w-5 h-5 block dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
            </button>

            @if ($isAuthenticated)
                <a href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-sm transition">
                    <span>Ir al Panel</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            @else
                <a href="{{ $loginUrl }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Iniciar Sesión</span>
                </a>
            @endif
        </div>
    </header>

    <!-- Main Content (Centered Portal Card) -->
    <main class="w-full max-w-2xl mx-auto px-6 py-8 text-center my-auto">
        <div class="relative p-8 sm:p-12 rounded-3xl bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border border-slate-200/90 dark:border-slate-800 shadow-xl shadow-slate-200/50 dark:shadow-black/40">
            
            <!-- Badge -->
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 mb-6">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Portal Clínico Institucional</span>
            </div>

            <!-- Big Icon -->
            <div class="mx-auto w-16 h-16 rounded-2xl bg-gradient-to-tr from-sky-500 via-cyan-500 to-sky-400 text-white flex items-center justify-center shadow-lg shadow-sky-500/30 mb-6">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                </svg>
            </div>

            <!-- Title & Description -->
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight mb-3">
                Lab<span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-500 to-cyan-400">LIS</span>
            </h1>
            <p class="text-base sm:text-lg font-medium text-slate-600 dark:text-slate-300 mb-2">
                Sistema de Información de Laboratorio Clínico
            </p>
            <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-8 leading-relaxed">
                Gestión integral de pacientes, catálogo de exámenes con fórmulas automáticas, validación técnica y reportes diagnósticos.
            </p>

            <!-- Prominent Redirection to Login -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 max-w-md mx-auto">
                @if ($isAuthenticated)
                    <div class="w-full text-center mb-1">
                        <span class="text-xs text-slate-500 dark:text-slate-400">Sesión activa como: <strong class="text-slate-800 dark:text-slate-200">{{ $user->name }}</strong></span>
                    </div>
                    <a href="{{ $dashboardUrl }}" class="w-full inline-flex items-center justify-center gap-3 px-8 py-3.5 rounded-2xl text-base font-bold text-white bg-gradient-to-r from-sky-600 to-cyan-500 hover:from-sky-500 hover:to-cyan-400 shadow-lg shadow-sky-500/25 hover:shadow-sky-500/40 hover:-translate-y-0.5 active:translate-y-0 transition-all">
                        <span>Ir al Panel</span>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                @else
                    <a href="{{ $loginUrl }}" class="w-full inline-flex items-center justify-center gap-3 px-8 py-3.5 rounded-2xl text-base font-bold text-white bg-gradient-to-r from-sky-600 via-sky-500 to-cyan-500 hover:from-sky-500 hover:to-cyan-400 shadow-lg shadow-sky-500/25 hover:shadow-sky-500/40 hover:-translate-y-0.5 active:translate-y-0 transition-all">
                        <svg class="w-5 h-5 text-sky-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>Iniciar Sesión</span>
                        <svg class="w-4 h-4 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                @endif
            </div>

            <!-- 3 Quick badges -->
            <div class="mt-8 pt-6 border-t border-slate-200/80 dark:border-slate-800/80 grid grid-cols-3 gap-2 text-center text-[11px] text-slate-500 dark:text-slate-400">
                <div class="flex items-center justify-center gap-1">
                    <svg class="w-3.5 h-3.5 text-sky-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Pacientes & Órdenes</span>
                </div>
                <div class="flex items-center justify-center gap-1">
                    <svg class="w-3.5 h-3.5 text-cyan-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Fórmulas LIS</span>
                </div>
                <div class="flex items-center justify-center gap-1">
                    <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Informes PDF</span>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer Minimalista -->
    <footer class="w-full max-w-6xl mx-auto px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Sistema Operativo • Conexión Cifrada</span>
        </div>
        <p>&copy; {{ date('Y') }} LabLIS. Todos los derechos reservados.</p>
    </footer>
</body>
</html>
