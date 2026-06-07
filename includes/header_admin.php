<?php
// ============================================================
// File: includes/header_admin.php
// Deskripsi: Template header & sidebar untuk halaman Admin
// Design: Premium Modern UI with glassmorphism & animations
// ============================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($judul_halaman) ? $judul_halaman . ' - ' : '' ?><?= APP_NAME ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================================ */
        /* DESIGN TOKENS                                                */
        /* ============================================================ */
        :root {
            /* Primary Palette */
            --primary-50: #eff6ff;
            --primary-100: #dbeafe;
            --primary-200: #bfdbfe;
            --primary-300: #93c5fd;
            --primary-400: #60a5fa;
            --primary-500: #3b82f6;
            --primary-600: #2563eb;
            --primary-700: #1d4ed8;
            --primary-800: #1e40af;
            --primary-900: #1e3a8a;

            /* Accent */
            --accent-cyan: #06b6d4;
            --accent-emerald: #10b981;
            --accent-amber: #f59e0b;
            --accent-rose: #f43f5e;
            --accent-violet: #8b5cf6;

            /* Surfaces */
            --surface-bg: #f8fafc;
            --surface-card: #ffffff;
            --surface-card-hover: #fafafa;

            /* Sidebar */
            --sidebar-width: 256px;
            --sidebar-bg: #ffffff;
            --sidebar-surface: #f8fafc;
            --sidebar-border: rgba(0, 0, 0, 0.06);
            --sidebar-text: #64748b;
            --sidebar-text-hover: #0f172a;
            --sidebar-active-bg: #2563eb;

            /* Navbar */
            --navbar-height: 64px;

            /* Shadows */
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.06), 0 2px 4px -2px rgba(0,0,0,0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -4px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0,0,0,0.08), 0 8px 10px -6px rgba(0,0,0,0.04);
            --shadow-glow: 0 0 20px rgba(99, 102, 241, 0.15);

            /* Border Radius */
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --radius-2xl: 24px;

            /* Transitions */
            --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-base: 250ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 350ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ============================================================ */
        /* RESET & BASE                                                 */
        /* ============================================================ */
        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--surface-bg);
            color: #1e293b;
            margin: 0;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* ============================================================ */
        /* KEYFRAME ANIMATIONS                                          */
        /* ============================================================ */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.7; }
            50% { transform: scale(1); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.7; }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-4px); }
        }

        @keyframes gradient-shift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .animate-in {
            animation: fadeInUp 0.5s var(--transition-base) both;
        }

        .animate-in-1 { animation-delay: 0.05s; }
        .animate-in-2 { animation-delay: 0.1s; }
        .animate-in-3 { animation-delay: 0.15s; }
        .animate-in-4 { animation-delay: 0.2s; }
        .animate-in-5 { animation-delay: 0.25s; }

        /* ============================================================ */
        /* SIDEBAR                                                      */
        /* ============================================================ */
        .sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            z-index: 1100;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--sidebar-border);
            overflow: hidden;
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 200px;
            background: linear-gradient(180deg, rgba(37, 99, 235, 0.03) 0%, transparent 100%);
            pointer-events: none;
        }

        /* Sidebar Logo */
        .sidebar-logo {
            padding: 24px 20px;
            border-bottom: 1px solid var(--sidebar-border);
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
        }

        .sidebar-logo-icon {
            width: 44px; height: 44px;
            background: linear-gradient(135deg, var(--primary-600), var(--accent-cyan));
            border-radius: var(--radius-md);
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            animation: pulse-ring 3s ease-in-out infinite;
            flex-shrink: 0;
        }

        .sidebar-logo-text {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
            letter-spacing: -0.3px;
        }

        .sidebar-logo-sub {
            font-size: 10px;
            color: var(--primary-500);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-top: 2px;
        }

        /* Sidebar Menu */
        .sidebar-menu {
            padding: 20px 14px;
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar-menu::-webkit-scrollbar { width: 3px; }
        .sidebar-menu::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.05); border-radius: 3px; }

        .sidebar-section-title {
            font-size: 10px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 16px 14px 8px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: var(--radius-md);
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
            transition: all var(--transition-fast);
        }

        .sidebar-link:hover {
            background: var(--sidebar-surface);
            color: var(--sidebar-text-hover);
        }

        .sidebar-link.active {
            background: var(--sidebar-active-bg);
            color: #fff;
            box-shadow: 0 4px 14px #2563eb40;
            border-radius: 999px 0 0 999px;
            margin-right: -14px;
            padding-right: 30px;
        }

        .sidebar-link i {
            font-size: 18px;
            width: 24px;
            text-align: center;
            flex-shrink: 0;
            opacity: 0.8;
        }

        .sidebar-link.active i {
            opacity: 1;
        }

        .sidebar-link .badge-count {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 10px;
            font-weight: 700;
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 14px;
            border-top: 1px solid var(--sidebar-border);
        }

        .sidebar-footer .sidebar-link {
            color: #ef4444;
        }

        .sidebar-footer .sidebar-link:hover {
            background: #fef2f2;
            color: #991b1b;
        }

        /* ============================================================ */
        /* NAVBAR TOP                                                   */
        /* ============================================================ */
        .navbar-top {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: var(--navbar-height);
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            z-index: 1000;
            display: flex;
            align-items: center;
            padding: 0 28px 0 calc(var(--sidebar-width) + 28px);
            gap: 16px;
        }

        .navbar-brand-text {
            font-size: 17px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-brand-text i {
            color: var(--primary-500);
            font-size: 20px;
        }

        .navbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .navbar-date {
            font-size: 13px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            background: var(--primary-50);
            border-radius: 50px;
            font-weight: 600;
        }

        .navbar-date i {
            color: var(--primary-500);
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--primary-50), #f0f0ff);
            padding: 6px 16px 6px 6px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            border: 1px solid var(--primary-100);
            transition: all var(--transition-fast);
        }

        .user-badge:hover {
            box-shadow: var(--shadow-md);
            border-color: var(--primary-200);
        }

        .user-avatar {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, var(--primary-600), var(--primary-400));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);
        }

        .role-badge {
            font-size: 10px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary-600), var(--primary-500));
            color: #fff;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ============================================================ */
        /* MAIN CONTENT                                                 */
        /* ============================================================ */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: var(--navbar-height);
            min-height: calc(100vh - var(--navbar-height));
            padding: 32px;
            max-width: calc(100vw - var(--sidebar-width));
        }

        /* ============================================================ */
        /* PAGE HEADER                                                  */
        /* ============================================================ */
        .page-header {
            margin-bottom: 28px;
            animation: fadeInUp 0.4s ease both;
        }

        .page-header h4 {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-header h4 i {
            font-size: 22px;
            background: linear-gradient(135deg, var(--primary-600), var(--accent-cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            color: #64748b;
            margin: 6px 0 0;
            font-size: 14px;
            font-weight: 400;
            line-height: 1.5;
        }

        /* ============================================================ */
        /* CARD SYSTEM                                                  */
        /* ============================================================ */
        .card {
            border: none;
            border-radius: var(--radius-lg);
            background: var(--surface-card);
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-base);
            overflow: hidden;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            background: #fff;
            border-bottom: 1px solid #f1f5f9;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0 !important;
            padding: 18px 24px;
            font-weight: 700;
            font-size: 15px;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header i {
            color: var(--primary-500);
        }

        .card-body { padding: 20px 24px; }

        /* ============================================================ */
        /* STAT CARDS                                                   */
        /* ============================================================ */
        .stat-card {
            border-radius: var(--radius-xl);
            padding: 24px;
            color: white;
            position: relative;
            overflow: hidden;
            transition: all var(--transition-base);
            cursor: default;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: -40%; right: -20%;
            width: 200px; height: 200px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            transition: all 0.5s ease;
        }

        .stat-card:hover::before {
            transform: scale(1.2);
            background: rgba(255,255,255,0.12);
        }

        .stat-card::after {
            content: '';
            position: absolute;
            bottom: -40%; left: -20%;
            width: 160px; height: 160px;
            border-radius: 50%;
            background: rgba(255,255,255,0.04);
        }

        .stat-card-icon {
            width: 52px; height: 52px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-md);
            display: flex; align-items: center; justify-content: center;
            font-size: 24px;
            margin-bottom: 16px;
            border: 1px solid rgba(255,255,255,0.15);
        }

        .stat-card-value {
            font-size: 34px;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 6px;
            letter-spacing: -1px;
        }

        .stat-card-label {
            font-size: 13px;
            opacity: 0.9;
            font-weight: 500;
            letter-spacing: 0.2px;
        }

        /* Stat Card Color Variants */
        .stat-blue {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 50%, #818cf8 100%);
            background-size: 200% 200%;
            animation: gradient-shift 6s ease infinite;
        }

        .stat-green {
            background: linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%);
            background-size: 200% 200%;
            animation: gradient-shift 6s ease infinite;
            animation-delay: 1s;
        }

        .stat-orange {
            background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
            background-size: 200% 200%;
            animation: gradient-shift 6s ease infinite;
            animation-delay: 2s;
        }

        .stat-purple {
            background: linear-gradient(135deg, #7c3aed 0%, #8b5cf6 50%, #a78bfa 100%);
            background-size: 200% 200%;
            animation: gradient-shift 6s ease infinite;
            animation-delay: 3s;
        }

        .stat-red {
            background: linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%);
            background-size: 200% 200%;
            animation: gradient-shift 6s ease infinite;
            animation-delay: 4s;
        }

        /* ============================================================ */
        /* TABLE                                                        */
        /* ============================================================ */
        .table th {
            background: #f8fafc;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            border-bottom: 2px solid #e2e8f0;
            padding: 14px 16px;
        }

        .table td {
            font-size: 14px;
            vertical-align: middle;
            border-color: #f1f5f9;
            padding: 14px 16px;
            color: #334155;
        }

        .table tbody tr {
            transition: all var(--transition-fast);
        }

        .table tbody tr:hover {
            background: var(--primary-50);
        }

        /* ============================================================ */
        /* BUTTONS                                                      */
        /* ============================================================ */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-600), var(--primary-500));
            border: none;
            font-weight: 600;
            font-size: 13px;
            padding: 8px 18px;
            border-radius: 999px 0 0 999px;
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.25);
            transition: all var(--transition-fast);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-700), var(--primary-600));
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
            transform: translateY(-1px);
        }

        .btn-outline-primary {
            color: var(--primary-600);
            border-color: var(--primary-200);
            font-weight: 600;
            font-size: 13px;
            border-radius: var(--radius-sm);
            transition: all var(--transition-fast);
        }

        .btn-outline-primary:hover {
            background: var(--primary-50);
            border-color: var(--primary-300);
            color: var(--primary-700);
            transform: translateY(-1px);
        }

        /* ============================================================ */
        /* BADGES                                                       */
        /* ============================================================ */
        .badge {
            font-size: 11px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 6px;
            letter-spacing: 0.2px;
        }

        .badge.bg-success {
            background: linear-gradient(135deg, #059669, #10b981) !important;
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, #d97706, #f59e0b) !important;
            color: #fff !important;
        }

        .badge.bg-danger {
            background: linear-gradient(135deg, #dc2626, #ef4444) !important;
        }

        .badge.bg-primary {
            background: linear-gradient(135deg, var(--primary-600), var(--primary-500)) !important;
        }

        .badge.bg-secondary {
            background: linear-gradient(135deg, #475569, #64748b) !important;
        }

        /* ============================================================ */
        /* ALERT                                                        */
        /* ============================================================ */
        .alert {
            border: none;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 500;
            animation: fadeInUp 0.3s ease both;
        }

        /* ============================================================ */
        /* MODAL                                                        */
        /* ============================================================ */
        .modal-content {
            border: none;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            border-bottom: 1px solid #f1f5f9;
            padding: 20px 24px;
        }

        .modal-title {
            font-weight: 700;
            font-size: 18px;
        }

        .modal-body { padding: 24px; }

        .modal-footer {
            border-top: 1px solid #f1f5f9;
            padding: 16px 24px;
        }

        /* ============================================================ */
        /* FORMS                                                        */
        /* ============================================================ */
        .form-control, .form-select {
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 13.5px;
            transition: all var(--transition-fast);
            color: #1e293b;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-400);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        /* ============================================================ */
        /* SCROLLBAR                                                    */
        /* ============================================================ */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }


        /* DESIGN.md Transactional Overrides */
        :root {
            --canvas-light: #ffffff;
            --canvas-cream: #fbfbf5;
            --ink: #000000;
            --on-primary: #ffffff;
            --aloe-10: #c1fbd4;
            --pistachio-10: #d4f9e0;
            --hairline-light: #e4e4e7;
            --shade-40: #a1a1aa;
            --shade-50: #71717a;
            --sidebar-width: 272px;
            --sidebar-bg: #ffffff;
            --sidebar-surface: #f8f8f2;
            --sidebar-border: #e4e4e7;
            --sidebar-text: #52525b;
            --sidebar-text-hover: #000000;
            --sidebar-active-bg: #000000;
            --navbar-height: 68px;
            --radius-pill: 9999px;
        }

        body {
            font-family: 'Plus Jakarta Sans', Inter, -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--canvas-cream);
            color: var(--ink);
            font-feature-settings: "ss03";
        }

        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            border-right: 1px solid var(--sidebar-border);
        }

        .sidebar::before { background: linear-gradient(180deg, rgba(193,251,212,.3) 0%, transparent 100%); }
        .sidebar-logo-text { color: #000; }
        .sidebar-logo-sub { color: #52525b; }

        .sidebar-link {
            padding: 12px 16px;
            border-radius: var(--radius-pill);
            color: var(--sidebar-text);
            font-size: 14px;
            font-weight: 650;
            margin-bottom: 4px;
        }

        .sidebar-link:hover {
            background: var(--sidebar-surface);
            color: var(--sidebar-text-hover);
            transform: none;
        }

        .sidebar-link.active {
            background: var(--sidebar-active-bg);
            color: #fff;
            box-shadow: none;
            border-radius: var(--radius-pill);
            margin-right: 0;
            padding-right: 16px;
        }

        .navbar-top {
            height: var(--navbar-height);
            background: rgba(255,255,255,.9);
            border-bottom: 1px solid var(--hairline-light);
            padding: 0 28px 0 calc(var(--sidebar-width) + 28px);
        }

        .navbar-date,
        .user-badge {
            border-radius: var(--radius-pill);
            background: #fbfbf5;
            border: 1px solid var(--hairline-light);
        }

        .role-badge,
        .user-avatar {
            border-radius: var(--radius-pill);
            background: #000;
            color: #fff;
            box-shadow: none;
        }

        .main-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: var(--navbar-height);
            background: var(--canvas-cream);
        }

        .btn, .btn-primary, .btn-outline-primary, .btn-success, .btn-warning, .btn-danger, .btn-secondary {
            border-radius: var(--radius-pill) !important;
            font-weight: 650;
            padding: 9px 18px;
            box-shadow: none !important;
        }

        .btn-primary {
            background: #000 !important;
            border-color: #000 !important;
            color: #fff !important;
        }

        .btn-outline-primary {
            background: #fff !important;
            border-color: #000 !important;
            color: #000 !important;
        }

        .card {
            border: 1px solid var(--hairline-light) !important;
            border-radius: 12px !important;
            background: #fff !important;
            box-shadow: 0 8px 8px rgba(0,0,0,.06), 0 2px 2px rgba(0,0,0,.05) !important;
        }

        .card-header {
            background: #fff !important;
            border-bottom: 1px solid var(--hairline-light) !important;
            font-weight: 650;
        }

        .table th {
            background: #fbfbf5 !important;
            color: #52525b !important;
            font-size: 11px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .08em;
            border-bottom: 1px solid var(--hairline-light) !important;
        }

        .table td {
            border-color: var(--hairline-light) !important;
            color: #27272a;
        }

        .badge {
            border-radius: var(--radius-pill) !important;
            padding: 6px 10px;
            font-weight: 650;
        }

        .form-control, .form-select {
            min-height: 44px;
            border: 1px solid var(--hairline-light) !important;
            border-radius: 8px !important;
            box-shadow: none !important;
        }

        .form-control:focus, .form-select:focus {
            border-color: #000 !important;
            box-shadow: 0 0 0 3px rgba(0,0,0,.08) !important;
        }

        /* ============================================================ */
        /* RESPONSIVE                                                   */
        /* ============================================================ */
        @media (max-width: 1024px) {
            :root {
                --sidebar-width: 0px;
            }
            .sidebar { transform: translateX(-100%); }
            .navbar-top { padding-left: 20px; }
        }
    </style>
</head>
<body>

<!-- ============================================================ -->
<!-- SIDEBAR                                                      -->
<!-- ============================================================ -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">
            <i class="bi bi-buildings"></i>
        </div>
        <div>
            <div class="sidebar-logo-text">Smart Campus</div>
            <div class="sidebar-logo-sub">Admin Panel</div>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="sidebar-section-title">Menu Utama</div>
        
        <a href="/smart-campus/admin/dashboard.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            Dashboard
        </a>

        <div class="sidebar-section-title">Akademik</div>
        
        <a href="/smart-campus/admin/mahasiswa.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'mahasiswa.php') ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i>
            Data Mahasiswa
        </a>
        
        <a href="/smart-campus/admin/dosen.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'dosen.php') ? 'active' : '' ?>">
            <i class="bi bi-person-badge-fill"></i>
            Data Dosen
        </a>
        
        <a href="/smart-campus/admin/jadwal.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'jadwal.php') ? 'active' : '' ?>">
            <i class="bi bi-calendar3"></i>
            Jadwal Kuliah
        </a>
        
        <a href="/smart-campus/admin/absensi.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'absensi.php') ? 'active' : '' ?>">
            <i class="bi bi-check2-square"></i>
            Absensi & QR
        </a>

        <a href="/smart-campus/admin/tugas.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'tugas.php') ? 'active' : '' ?>">
            <i class="bi bi-journal-text"></i>
            Monitoring Tugas
        </a>

        <a href="/smart-campus/admin/nilai.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'nilai.php') ? 'active' : '' ?>">
            <i class="bi bi-award"></i>
            Rekap Nilai
        </a>

        <div class="sidebar-section-title">Layanan</div>
        
        <a href="/smart-campus/admin/parkir.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'parkir.php') ? 'active' : '' ?>">
            <i class="bi bi-p-square-fill"></i>
            Parkir QR
        </a>

        <a href="/smart-campus/admin/kendaraan.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'kendaraan.php') ? 'active' : '' ?>">
            <i class="bi bi-car-front-fill"></i>
            Kendaraan
        </a>

        <a href="/smart-campus/admin/gate.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'gate.php') ? 'active' : '' ?>">
            <i class="bi bi-door-open-fill"></i>
            Gate & Palang
        </a>
        
        <a href="/smart-campus/admin/pembayaran.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'pembayaran.php') ? 'active' : '' ?>">
            <i class="bi bi-credit-card-fill"></i>
            Pembayaran
        </a>
        
        <a href="/smart-campus/admin/pengumuman.php" class="sidebar-link <?= (basename($_SERVER['PHP_SELF']) == 'pengumuman.php') ? 'active' : '' ?>">
            <i class="bi bi-megaphone-fill"></i>
            Pengumuman
        </a>
    </div>

    <div class="sidebar-footer">
        <a href="/smart-campus/logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-left"></i>
            Logout
        </a>
    </div>
</aside>

<!-- ============================================================ -->
<!-- NAVBAR TOP                                                   -->
<!-- ============================================================ -->
<nav class="navbar-top">
    <span class="navbar-brand-text"><i class="bi bi-buildings"></i>Smart Campus System</span>
    <div class="navbar-date">
        <i class="bi bi-calendar3"></i>
        <?= date('l, d F Y') ?>
    </div>
    <div class="navbar-right">
        <div class="user-badge">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)) ?></div>
            <span><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?></span>
            <span class="role-badge">Admin</span>
        </div>
    </div>
</nav>

<!-- ============================================================ -->
<!-- MAIN CONTENT WRAPPER                                         -->
<!-- ============================================================ -->
<div class="main-wrapper">