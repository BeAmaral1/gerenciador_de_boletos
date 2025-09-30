<?php
require_once 'config.php';

// Buscar consultores únicos para o select
try {
    $db = getDB();
    $stmt = $db->query("SELECT DISTINCT nome_consultor FROM boletos ORDER BY nome_consultor");
    $consultores = $stmt->fetchAll();
} catch (Exception $e) {
    $consultores = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BillFlow Pro - Novo Boleto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #0455C0;
            --primary-dark: #050EA5;
            --primary-light: #3B7DD8;
            --secondary-color: #9ca3af;
            --accent-color: #0455C0;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #374151;
            --light-color: #f9fafb;
            --border-color: #e5e7eb;
            --text-muted: #6b7280;
            --bg-subtle: #f8fafc;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.03);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.05), 0 2px 4px -2px rgb(0 0 0 / 0.03);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.05), 0 4px 6px -4px rgb(0 0 0 / 0.03);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f9fafb 0%, #f8fafc 100%);
            min-height: 100vh;
            color: var(--dark-color);
            line-height: 1.6;
            font-weight: 400;
        }

        /* Navbar Styling */
        .navbar {
            background: rgba(255, 255, 255, 0.8) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 500;
            font-size: 1.25rem;
            color: var(--dark-color) !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand i {
            color: var(--primary-color);
        }

        /* Navbar Toggler Styling */
        .navbar-toggler {
            border: 2px solid var(--primary-color);
            border-radius: 0.375rem;
            padding: 0.375rem 0.5rem;
            background: transparent;
            transition: all 0.2s ease;
        }

        .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(4, 85, 192, 0.25);
            border-color: var(--primary-color);
        }

        .navbar-toggler:hover {
            background: rgba(4, 85, 192, 0.1);
            border-color: var(--primary-dark);
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='%230455C0' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
            width: 1.25rem;
            height: 1.25rem;
        }

        .nav-link {
            font-weight: 400;
            color: var(--text-muted) !important;
            padding: 0.5rem 1rem !important;
            border-radius: 0.375rem;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link:hover, .nav-link.active {
            background: var(--bg-subtle);
            color: var(--dark-color) !important;
        }

        /* Main Content */
        .main-content {
            background: white;
            border-radius: 0.75rem;
            margin-top: 1.5rem;
            min-height: calc(100vh - 120px);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }

        /* Cards */
        .card {
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
            background: white;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            background: var(--bg-subtle);
            color: var(--dark-color);
            border-radius: 0.5rem 0.5rem 0 0 !important;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .card-header h5 {
            margin: 0;
            font-weight: 500;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Forms */
        .form-control, .form-select {
            border: 1px solid var(--border-color);
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
            font-weight: 400;
            transition: all 0.2s ease;
            background: white;
            font-size: 0.875rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.125rem rgba(107, 114, 128, 0.1);
            background: white;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.375rem;
            display: flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.875rem;
        }

        /* Buttons */
        .btn {
            border-radius: 0.375rem;
            font-weight: 400;
            padding: 0.5rem 1rem;
            transition: all 0.2s ease;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: white;
        }

        .btn-success {
            background: var(--success-color);
            border-color: var(--success-color);
            color: white;
        }

        .btn-outline-secondary {
            border-color: var(--border-color);
            color: var(--text-muted);
            background: transparent;
        }

        .btn-outline-secondary:hover {
            background: var(--bg-subtle);
            border-color: var(--primary-color);
            color: var(--dark-color);
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeIn 0.3s ease-out;
        }

        /* === COMPREHENSIVE RESPONSIVE DESIGN === */
        
        /* Container and layout responsiveness */
        .container {
            padding-left: 1rem;
            padding-right: 1rem;
        }

        /* Page header responsiveness */
        .page-header .row {
            margin-bottom: 1.5rem;
        }

        .page-header h2 {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 0;
        }

        /* Main content responsiveness */
        .main-content {
            padding: 1.5rem;
            margin-top: 1rem;
        }

        /* Form responsiveness */
        .form-section {
            background: var(--bg-subtle);
            padding: 1.5rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .form-section h5 {
            margin-bottom: 1rem;
            font-size: 1rem;
            font-weight: 500;
        }

        /* Form controls improvements */
        .form-label {
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Help text styling */
        .help-section {
            background: var(--bg-subtle);
            padding: 1.5rem;
            border-radius: 0.5rem;
            border: 1px solid var(--border-color);
        }

        .help-section h6 {
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .help-section ul {
            margin-bottom: 0;
            padding-left: 1rem;
        }

        .help-section li {
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }

        /* === MOBILE BREAKPOINTS === */

        /* Large tablets and small desktops (≤ 992px) */
        @media (max-width: 992px) {
            .container {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }

            .main-content {
                padding: 1.25rem;
                margin-top: 0.75rem;
            }

            .page-header h2 {
                font-size: 1.5rem;
            }

            .page-header .col-md-4 {
                margin-top: 1rem;
                text-align: left !important;
            }

            .form-section {
                padding: 1.25rem;
            }

            .help-section {
                padding: 1.25rem;
            }

            .form-section .row.g-3 > * {
                margin-bottom: 1rem;
            }
        }

        /* Tablets (≤ 768px) */
        @media (max-width: 768px) {
            .container {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }

            .main-content {
                padding: 1rem;
                border-radius: 0.5rem;
            }

            .page-header h2 {
                font-size: 1.375rem;
            }

            .page-header .row {
                text-align: center;
            }

            .page-header .col-md-8,
            .page-header .col-md-4 {
                text-align: center !important;
            }

            .form-section {
                padding: 1rem;
            }

            .help-section {
                padding: 1rem;
            }

            .form-section .col-md-6,
            .form-section .col-md-4 {
                width: 100%;
                margin-bottom: 1rem;
            }

            .form-section .d-flex {
                flex-direction: column;
                gap: 0.75rem;
            }

            .form-section .btn {
                width: 100%;
            }

            /* Navbar mobile */
            .navbar-brand {
                font-size: 1.125rem;
            }

            .navbar-nav {
                text-align: center;
                padding-top: 1rem;
            }

            .nav-link {
                padding: 0.75rem 1rem !important;
                margin: 0.25rem 0;
                border-radius: 0.375rem;
            }
        }

        /* Small phones (≤ 576px) */
        @media (max-width: 576px) {
            .container {
                padding-left: 0.25rem;
                padding-right: 0.25rem;
            }

            .main-content {
                padding: 0.75rem;
                margin-top: 0.5rem;
            }

            .page-header {
                text-align: center;
                margin-bottom: 1rem;
            }

            .page-header h2 {
                font-size: 1.25rem;
                margin-bottom: 0.25rem;
            }

            .page-header p {
                font-size: 0.8rem;
            }

            .form-section {
                padding: 0.75rem;
                margin-bottom: 1rem;
            }

            .help-section {
                padding: 0.75rem;
            }

            .form-section h5,
            .help-section h6 {
                font-size: 0.9rem;
                margin-bottom: 0.75rem;
            }

            .form-label {
                font-size: 0.8rem;
            }

            .form-control,
            .form-select {
                font-size: 0.8rem;
                padding: 0.5rem;
            }

            .btn {
                font-size: 0.8rem;
                padding: 0.5rem 0.75rem;
            }

            .help-section li {
                font-size: 0.75rem;
            }
        }

        /* Very small phones (≤ 400px) */
        @media (max-width: 400px) {
            .page-header h2 {
                font-size: 1.125rem;
            }

            .form-section {
                padding: 0.5rem;
            }

            .help-section {
                padding: 0.5rem;
            }

            .main-content {
                padding: 0.5rem;
            }

            .btn {
                font-size: 0.75rem;
                padding: 0.4rem 0.6rem;
            }

            .form-control,
            .form-select {
                font-size: 0.75rem;
                padding: 0.4rem;
            }

            .help-section li {
                font-size: 0.7rem;
            }
        }

        /* Ultra small phones (≤ 320px) */
        @media (max-width: 320px) {
            .container {
                padding-left: 0.125rem;
                padding-right: 0.125rem;
            }

            .navbar {
                padding: 0.25rem 0;
            }

            .navbar-brand {
                font-size: 0.85rem;
            }

            .navbar-nav .nav-link {
                font-size: 0.7rem;
                padding: 0.25rem 0.4rem;
            }

            .main-content {
                padding: 0.25rem;
                margin-top: 0.25rem;
            }

            .page-header {
                text-align: center;
                margin-bottom: 0.75rem;
                padding: 0.375rem;
            }

            .page-header h2 {
                font-size: 0.9rem;
                margin-bottom: 0.125rem;
            }

            .page-header p {
                font-size: 0.65rem;
                margin-bottom: 0;
            }

            .card {
                border-radius: 0.25rem;
            }

            .card-header {
                padding: 0.375rem 0.5rem;
                font-size: 0.75rem;
            }

            .card-body {
                padding: 0.375rem;
            }

            .form-label {
                font-size: 0.7rem;
                margin-bottom: 0.25rem;
            }

            .form-control,
            .form-select {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
                min-height: 36px;
                border-radius: 0.25rem;
            }

            .input-group-text {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
            }

            .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
                min-height: 36px;
                border-radius: 0.25rem;
            }

            .btn-lg {
                font-size: 0.75rem;
                padding: 0.375rem 0.625rem;
                min-height: 40px;
            }

            /* Ultra compact calculation display */
            .calculation-display {
                padding: 0.375rem;
                margin-bottom: 0.75rem;
                background: var(--bg-subtle);
                border-radius: 0.25rem;
                border: 1px solid var(--border-color);
            }

            .calculation-display h6 {
                font-size: 0.7rem;
                margin-bottom: 0.375rem;
            }

            .calculation-item {
                padding: 0.25rem 0;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.125rem;
            }

            .calculation-label {
                font-size: 0.65rem;
                min-width: auto;
                width: 100%;
            }

            .calculation-value {
                font-size: 0.7rem;
                text-align: left;
                width: 100%;
                font-weight: 700;
            }

            /* Form row adjustments */
            .row .col-md-6 {
                margin-bottom: 0.5rem;
            }

            /* Button groups */
            .d-flex.gap-3 {
                flex-direction: column;
                gap: 0.375rem !important;
            }

            .d-flex.gap-3 .btn {
                width: 100%;
                margin-bottom: 0.25rem;
            }

            /* Text adjustments */
            .text-muted {
                font-size: 0.6rem;
            }

            .form-text {
                font-size: 0.6rem;
            }

            /* Rules card compact */
            .card .list-unstyled li {
                font-size: 0.65rem;
                line-height: 1.3;
                margin-bottom: 0.25rem;
            }
        }

        /* Additional ultra small adjustments */
        @media (max-width: 320px) {
            .navbar-brand {
                font-size: 1rem;
            }

            .btn {
                font-size: 0.7rem;
                padding: 0.35rem 0.5rem;
            }

            .form-control,
            .form-select {
                font-size: 0.7rem;
                padding: 0.35rem;
            }

            .help-section li {
                font-size: 0.65rem;
            }
        }

        /* Landscape mobile optimization */
        @media (max-width: 768px) and (orientation: landscape) {
            .main-content {
                margin-top: 0.5rem;
            }
            
            .page-header {
                padding: 0.5rem;
                margin-bottom: 0.75rem;
            }
            
            .navbar {
                padding: 0.5rem 0;
            }
            
            .form-section {
                margin-bottom: 0.75rem;
            }
        }

        /* Touch device optimizations */
        @media (hover: none) and (pointer: coarse) {
            .nav-link {
                min-height: 44px;
            }
            
            .btn {
                min-height: 44px;
            }
            
            .form-control,
            .form-select {
                min-height: 44px;
            }
        }

        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .card {
                border-width: 0.5px;
            }
            
            .form-control,
            .form-select {
                border-width: 0.5px;
            }
        }

        /* Page Header */
        .page-header {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .page-header h2 {
            color: var(--dark-color);
            font-weight: 500;
            margin-bottom: 0.25rem;
            font-size: 1.5rem;
        }

        .page-header p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.875rem;
        }

        /* Alert Styling */
        .alert {
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .alert-info {
            background: var(--bg-subtle);
            border-color: var(--border-color);
            color: var(--dark-color);
        }

        /* Calculation Display */
        .calculation-display {
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            border-radius: 0.375rem;
            padding: 1rem;
            margin-top: 1rem;
            margin-bottom: 1rem;
        }

        .calculation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .calculation-item:last-child {
            border-bottom: none;
            font-weight: 500;
            color: var(--dark-color);
        }

        .calculation-label {
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .calculation-value {
            font-weight: 500;
            color: var(--dark-color);
        }

        .card-body {
            font-size:14.5px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .container {
                padding: 0 1rem;
            }
        }

        @media (max-width: 992px) {
            .main-content {
                margin-top: 1rem;
                border-radius: 0.5rem;
                padding: 1rem !important;
            }
            
            .page-header {
                padding: 1rem;
                text-align: center;
            }
            
            .page-header .row {
                flex-direction: column;
                gap: 1rem;
            }
            
            .page-header .col-md-4 {
                text-align: center !important;
            }
            
            .calculation-display {
                margin-bottom: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .navbar-brand {
                font-size: 1.1rem;
            }
            
            .nav-link {
                padding: 0.75rem 1rem !important;
                justify-content: center;
                text-align: center;
            }
            
            .navbar-collapse {
                margin-top: 1rem;
                padding-top: 1rem;
                border-top: 1px solid var(--border-color);
            }
            
            .main-content {
                margin-top: 0.5rem;
                padding: 0.75rem !important;
            }
            
            .page-header {
                padding: 0.75rem;
                margin-bottom: 1rem;
            }
            
            .page-header h2 {
                font-size: 1.25rem;
                margin-bottom: 0.5rem;
            }
            
            .card-header {
                padding: 0.75rem 1rem;
            }
            
            .card-header h5 {
                font-size: 0.9rem;
            }
            
            .form-label {
                font-size: 0.8rem;
                margin-bottom: 0.25rem;
            }
            
            .form-control, .form-select {
                font-size: 0.8rem;
                padding: 0.4rem 0.6rem;
            }
            
            .input-group-text {
                font-size: 0.8rem;
                padding: 0.4rem 0.6rem;
            }
            
            .btn {
                font-size: 0.8rem;
                padding: 0.4rem 0.8rem;
            }
            
            .btn-lg {
                font-size: 0.9rem;
                padding: 0.6rem 1rem;
            }
            
            .calculation-display {
                padding: 0.75rem;
                margin-top: 0.75rem;
                margin-bottom: 1rem;
            }
            
            .calculation-display h6 {
                font-size: 0.85rem;
                margin-bottom: 0.75rem;
            }
            
            .calculation-item {
                padding: 0.375rem 0;
            }
            
            .calculation-label {
                font-size: 0.75rem;
            }
            
            .calculation-value {
                font-size: 0.8rem;
            }
            
            /* Stack columns on mobile */
            .row .col-lg-8,
            .row .col-lg-4 {
                margin-bottom: 1rem;
            }
            
            .d-flex.gap-3 {
                flex-direction: column;
                gap: 0.75rem !important;
            }
            
            .d-flex.gap-3 .btn {
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .container {
                padding: 0 0.5rem;
            }
            
            .navbar {
                padding: 0.5rem 0;
            }
            
            .navbar-brand {
                font-size: 1rem;
            }
            
            .main-content {
                margin-top: 0.25rem;
                padding: 0.5rem !important;
                border-radius: 0.375rem;
            }
            
            .page-header {
                padding: 0.5rem;
                margin-bottom: 0.75rem;
            }
            
            .page-header h2 {
                font-size: 1.1rem;
            }
            
            .card-header {
                padding: 0.5rem 0.75rem;
            }
            
            .card-body {
                padding: 0.75rem;
                font-size: 13px;
            }
            
            .form-label {
                font-size: 0.75rem;
            }
            
            .form-control, .form-select {
                font-size: 0.75rem;
                padding: 0.375rem 0.5rem;
                min-height: 44px; /* Touch target */
            }
            
            .input-group-text {
                font-size: 0.75rem;
                padding: 0.375rem 0.5rem;
            }
            
            .btn {
                font-size: 0.75rem;
                padding: 0.375rem 0.75rem;
                min-height: 44px; /* Touch target */
            }
            
            .btn-lg {
                font-size: 0.8rem;
                padding: 0.5rem 0.875rem;
                min-height: 48px;
            }
            
            .calculation-display {
                padding: 0.5rem;
                margin-top: 0.5rem;
                margin-bottom: 0.75rem;
            }
            
            .calculation-display h6 {
                font-size: 0.8rem;
                margin-bottom: 0.5rem;
            }
            
            .calculation-item {
                padding: 0.25rem 0;
            }
            
            .calculation-label {
                font-size: 0.7rem;
            }
            
            .calculation-value {
                font-size: 0.75rem;
            }
            
            /* Form row adjustments */
            .row .col-md-6 {
                margin-bottom: 0.75rem;
            }
            
            .d-flex.gap-3 .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }
            
            /* Calculation display mobile */
            .calculation-display {
                margin-bottom: 1rem;
                padding: 1rem;
                background: var(--bg-subtle);
                border-radius: 0.375rem;
                border: 1px solid var(--border-color);
            }
            
            .calculation-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 0.5rem 0;
                border-bottom: 1px solid var(--border-color);
                flex-wrap: wrap;
            }
            
            .calculation-item:last-child {
                border-bottom: none;
            }
            
            .calculation-label {
                font-size: 0.75rem;
                color: var(--text-muted);
                flex: 1;
                min-width: 120px;
            }
            
            .calculation-value {
                font-size: 0.8rem;
                font-weight: 600;
                color: var(--primary-color);
                text-align: right;
            }
            
            /* Stack form buttons */
            .d-flex.gap-3 {
                flex-direction: column;
                gap: 0.5rem !important;
            }
        }

        @media (max-width: 400px) {
            .navbar-brand {
                font-size: 0.9rem;
            }
            
            .page-header h2 {
                font-size: 1rem;
            }
            
            .main-content {
                padding: 0.375rem !important;
            }
            
            .card-header {
                padding: 0.375rem 0.5rem;
            }
            
            .card-body {
                padding: 0.5rem;
                font-size: 12px;
            }
            
            .form-label {
                font-size: 0.7rem;
            }
            
            .form-control, .form-select {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
            }
            
            .input-group-text {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
            }
            
            .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
            }
            
            .btn-lg {
                font-size: 0.75rem;
                padding: 0.375rem 0.625rem;
            }
            
            .calculation-display {
                padding: 0.375rem;
            }
            
            .calculation-display h6 {
                font-size: 0.75rem;
            }
            
            .calculation-label,
            .calculation-value {
                font-size: 0.65rem;
            }
        }

        /* Landscape mobile optimization */
        @media (max-width: 768px) and (orientation: landscape) {
            .main-content {
                margin-top: 0.5rem;
            }
            
            .page-header {
                padding: 0.5rem;
                margin-bottom: 0.75rem;
            }
            
            .navbar {
                padding: 0.5rem 0;
            }
            
            .row .col-lg-8,
            .row .col-lg-4 {
                margin-bottom: 0.75rem;
            }
        }

        /* Touch device optimizations */
        @media (hover: none) and (pointer: coarse) {
            .btn, .nav-link {
                min-height: 44px; /* Minimum touch target size */
            }
            
            .form-control, .form-select {
                min-height: 44px;
            }
            
            .input-group-text {
                min-height: 44px;
            }
            
            /* Larger touch targets for small buttons */
            .btn-close {
                min-height: 44px;
                min-width: 44px;
            }
        }

        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .card {
                border-width: 0.5px;
            }
            
            .calculation-display {
                border-width: 0.5px;
            }
            
            .form-control, .form-select {
                border-width: 0.5px;
            }
        }

        /* Form validation responsive adjustments */
        @media (max-width: 576px) {
            .invalid-feedback {
                font-size: 0.7rem;
            }
            
            .valid-feedback {
                font-size: 0.7rem;
            }
        }

        /* Datalist responsive improvements */
        @media (max-width: 768px) {
            datalist {
                font-size: 0.8rem;
            }
        }

        /* Icons */
        .text-primary { color: var(--primary-color) !important; }
        .text-success { color: var(--success-color) !important; }
        .text-info { color: var(--accent-color) !important; }
        .text-warning { color: var(--warning-color) !important; }
        .text-muted { color: var(--text-muted) !important; }
    </style>
</head>
<body>
    <!-- Unified Loading Screen -->
    <div id="loadingScreen" class="loading-screen">
        <div class="loading-content">
            <div class="loading-logo">
                <i class="fas fa-receipt"></i>
                <span>BillFlow Pro</span>
            </div>
            <div class="loading-spinner"></div>
            <div class="loading-message" id="loadingMessage">Carregando formulário...</div>
        </div>
    </div>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary" role="navigation" aria-label="Menu principal">
        <div class="container">
            <a class="navbar-brand" href="index.php" aria-label="Página inicial do BillFlow Pro">
                <i class="fas fa-receipt me-2" aria-hidden="true"></i>
                BillFlow Pro
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Alternar menu de navegação">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto" role="menubar">
                    <li class="nav-item" role="none">
                        <a class="nav-link" href="index.php" role="menuitem">
                            <i class="fas fa-list me-1" aria-hidden="true"></i> Listagem
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a class="nav-link active" href="cadastro.php" role="menuitem" aria-current="page">
                            <i class="fas fa-plus me-1" aria-hidden="true"></i> Cadastrar
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a class="nav-link" href="dashboard.php" role="menuitem">
                            <i class="fas fa-chart-bar me-1" aria-hidden="true"></i> Dashboard
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <!-- Page Header -->
        <div class="page-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2>
                        <i class="fas fa-plus-circle me-3"></i>
                        Cadastro de Boleto
                    </h2>
                    <p>Registre um novo boleto no sistema</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Voltar à Listagem
                    </a>
                </div>
            </div>
        </div>

        <div class="main-content p-4">
            <div class="row">
                <!-- Formulário -->
                <div class="col-lg-8">
                    <div class="card fade-in-up">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-edit"></i>
                                Dados do Boleto
                            </h5>
                        </div>
                        <div class="card-body">
                            <form id="boletoForm" method="POST" action="salvar.php">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="nome_cliente" class="form-label">
                                            <i class="fas fa-user text-primary"></i>
                                            Nome do Cliente
                                        </label>
                                        <input type="text" class="form-control" id="nome_cliente" name="nome_cliente" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="nome_consultor" class="form-label">
                                            <i class="fas fa-user-tie text-info"></i>
                                            Nome do Consultor
                                        </label>
                                        <input type="text" class="form-control" id="nome_consultor" name="nome_consultor" 
                                               list="consultores" required>
                                        <datalist id="consultores">
                                            <?php foreach ($consultores as $consultor): ?>
                                                <option value="<?= htmlspecialchars($consultor['nome_consultor']) ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="valor_boleto" class="form-label">
                                            <i class="fas fa-dollar-sign text-success"></i>
                                            Valor do Boleto
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input type="number" class="form-control" id="valor_boleto" name="valor_boleto" 
                                                   step="0.01" min="0" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="data_vencimento" class="form-label">
                                            <i class="fas fa-calendar text-warning"></i>
                                            Data de Vencimento
                                        </label>
                                        <input type="date" class="form-control" id="data_vencimento" name="data_vencimento" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="status" class="form-label">
                                            <i class="fas fa-flag text-secondary"></i>
                                            Status
                                        </label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="">Selecione o status</option>
                                            <option value="Pendente">Pendente</option>
                                            <option value="Pago">Pago</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="data_ativacao" class="form-label">
                                            <i class="fas fa-play-circle text-primary"></i>
                                            Data de Ativação
                                        </label>
                                        <input type="date" class="form-control" id="data_ativacao" name="data_ativacao" required>
                                    </div>
                                </div>

                                <div class="d-flex flex-column flex-sm-row gap-3 mt-4">
                                    <button type="submit" class="btn btn-success btn-lg flex-fill">
                                        <i class="fas fa-save me-2"></i>
                                        Salvar Boleto
                                    </button>
                                    <button type="reset" class="btn btn-outline-secondary btn-lg flex-sm-fill">
                                        <i class="fas fa-undo me-2"></i>
                                        Limpar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Painel de Informações -->
                <div class="col-lg-4">
                    <div class="fade-in-up">
                        <!-- Cálculos Automáticos -->
                        <div class="calculation-display">
                            <h6>
                                <i class="fas fa-calculator me-2"></i>
                                Cálculos Automáticos
                            </h6>
                            <div class="calculation-item">
                                <span class="calculation-label">Valor do Boleto:</span>
                                <span class="calculation-value" id="display_valor">R$ 0,00</span>
                            </div>
                            <div class="calculation-item">
                                <span class="calculation-label">Taxa da Empresa (15%):</span>
                                <span class="calculation-value" id="display_taxa">R$ 0,00</span>
                            </div>
                            <div class="calculation-item">
                                <span class="calculation-label">Comissão do Consultor (30% da taxa):</span>
                                <span class="calculation-value" id="display_comissao">R$ 0,00</span>
                            </div>
                        </div>

                        <!-- Regras de Negócio -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-info-circle"></i>
                                    Regras de Negócio
                                </h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Taxa da empresa: 15% do valor do boleto
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Comissão do consultor: 30% da taxa da empresa
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Todos os campos são obrigatórios
                                    </li>
                                    <li>
                                        <i class="fas fa-check text-success me-2"></i>
                                        Data de vencimento deve ser futura
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/loading.js"></script>
    <script>
        // Initialize unified loading screen
        const loadingScreen = new UnifiedLoadingScreen();
        
        // Configuração do SweetAlert2
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        // Enhanced navigation with loading screen
        document.addEventListener('DOMContentLoaded', function() {
            // Hide loading screen on page load
            setTimeout(() => {
                if (loadingScreen.isVisible) {
                    loadingScreen.hide();
                }
            }, 100);
            
            // Add loading to navigation links
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') && !link.getAttribute('href').startsWith('#')) {
                    link.addEventListener('click', function(e) {
                        if (!this.classList.contains('active')) {
                            loadingScreen.show('Navegando...');
                        }
                    });
                }
            });
            
            const valorBoletoInput = document.getElementById('valor_boleto');
            const taxaDisplay = document.getElementById('display_taxa');
            const comissaoDisplay = document.getElementById('display_comissao');
            const valorDisplay = document.getElementById('display_valor');
            const dataAtivacao = document.getElementById('data_ativacao');
            const dataVencimento = document.getElementById('data_vencimento');

            // Definir data atual como padrão
            const hoje = new Date().toISOString().split('T')[0];
            dataAtivacao.value = hoje;

            // Calcular automaticamente os valores com validação
            function calcularValores() {
                const valorBoleto = parseFloat(valorBoletoInput.value) || 0;
                
                // Validação de valor mínimo
                if (valorBoleto < 0) {
                    valorBoletoInput.setCustomValidity('O valor deve ser positivo');
                    valorBoletoInput.classList.add('is-invalid');
                    valorBoletoInput.classList.remove('is-valid');
                } else {
                    valorBoletoInput.setCustomValidity('');
                    if (valorBoleto > 0) {
                        valorBoletoInput.classList.add('is-valid');
                        valorBoletoInput.classList.remove('is-invalid');
                    }
                }
                
                const taxa = valorBoleto * 0.15;
                const comissao = taxa * 0.30;
                const total = valorBoleto + taxa;

                taxaDisplay.textContent = `R$ ${taxa.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                })}`;
                comissaoDisplay.textContent = `R$ ${comissao.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                })}`;
                valorDisplay.textContent = `R$ ${valorBoleto.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                })}`;
            }

            // Validação de datas aprimorada
            function validarDatas() {
                const dataAtivacao = document.getElementById('data_ativacao');
                const dataVencimento = document.getElementById('data_vencimento');
                
                if (dataAtivacao.value && dataVencimento.value) {
                    if (new Date(dataAtivacao.value) > new Date(dataVencimento.value)) {
                        dataVencimento.setCustomValidity('Data de vencimento deve ser posterior à ativação');
                        dataVencimento.classList.add('is-invalid');
                        dataVencimento.classList.remove('is-valid');
                        return false;
                    } else {
                        dataVencimento.setCustomValidity('');
                        dataVencimento.classList.add('is-valid');
                        dataVencimento.classList.remove('is-invalid');
                        dataAtivacao.classList.add('is-valid');
                        dataAtivacao.classList.remove('is-invalid');
                    }
                }
                return true;
            }

            // Configurar validação em tempo real
            function setupValidation() {
                const form = document.getElementById('boletoForm');
                const inputs = form.querySelectorAll('input, select');
                
                inputs.forEach(input => {
                    input.addEventListener('blur', function() {
                        if (this.checkValidity()) {
                            this.classList.remove('is-invalid');
                            this.classList.add('is-valid');
                        } else {
                            this.classList.remove('is-valid');
                            this.classList.add('is-invalid');
                        }
                    });
                    
                    input.addEventListener('input', function() {
                        if (this.classList.contains('is-invalid') && this.checkValidity()) {
                            this.classList.remove('is-invalid');
                            this.classList.add('is-valid');
                        }
                    });
                });
            }

            // Loading state management
            function showLoading(button) {
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Salvando...';
                button.disabled = true;
                button.dataset.originalText = originalText;
            }

            function hideLoading(button) {
                button.innerHTML = button.dataset.originalText;
                button.disabled = false;
            }

            // Configurar validação em tempo real
            setupValidation();
            
            // Eventos
            valorBoletoInput.addEventListener('input', calcularValores);

            // Eventos para validação de datas aprimorada
            dataAtivacao.addEventListener('change', function() {
                validarDatas();
                if (dataVencimento.value && dataAtivacao.value > dataVencimento.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Inválida',
                        text: 'A data de ativação não pode ser posterior à data de vencimento!',
                        confirmButtonColor: '#ef4444'
                    });
                }
            });

            dataVencimento.addEventListener('change', function() {
                validarDatas();
                if (dataAtivacao.value && dataVencimento.value < dataAtivacao.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Inválida',
                        text: 'A data de vencimento não pode ser anterior à data de ativação!',
                        confirmButtonColor: '#ef4444'
                    });
                }
            });

            // Validação aprimorada do formulário
            document.getElementById('boletoForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const valorBoleto = parseFloat(valorBoletoInput.value);
                const submitButton = this.querySelector('button[type="submit"]');
                
                // Validação de valor
                if (valorBoleto <= 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Valor Inválido',
                        text: 'O valor do boleto deve ser maior que zero!',
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }

                // Validação de campos obrigatórios
                if (!dataAtivacao.value || !dataVencimento.value) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Campos Obrigatórios',
                        text: 'Por favor, preencha todas as datas!',
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }

                // Validação de datas
                if (!validarDatas()) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Datas Inválidas',
                        text: 'A data de ativação não pode ser posterior à data de vencimento!',
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }

                // Mostrar loading screen
                loadingScreen.show('Salvando boleto...');
                
                // Enviar formulário via AJAX
                const formData = new FormData(this);
                
                fetch('salvar.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    loadingScreen.hide();
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Sucesso!',
                            text: 'Boleto cadastrado com sucesso!',
                            confirmButtonColor: '#10b981',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            this.reset();
                            // Remover classes de validação
                            this.querySelectorAll('.is-valid, .is-invalid').forEach(el => {
                                el.classList.remove('is-valid', 'is-invalid');
                            });
                            // Redefinir data padrão
                            const hoje = new Date().toISOString().split('T')[0];
                            dataAtivacao.value = hoje;
                            calcularValores();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro ao Salvar',
                            text: data.message || 'Erro desconhecido ao salvar boleto',
                            confirmButtonColor: '#ef4444'
                        });
                    }
                })
                .catch(error => {
                    loadingScreen.hide();
                    console.error('Erro:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro de Conexão',
                        text: 'Não foi possível conectar ao servidor. Tente novamente.',
                        confirmButtonColor: '#ef4444'
                    });
                });
            });

            // Calcular valores iniciais
            calcularValores();
            
            // Adicionar estilos para feedback visual
            const style = document.createElement('style');
            style.textContent = `
                .form-control.is-valid,
                .form-select.is-valid {
                    border-color: var(--success-color);
                    box-shadow: 0 0 0 0.125rem rgba(16, 185, 129, 0.25);
                }
                
                .form-control.is-invalid,
                .form-select.is-invalid {
                    border-color: var(--danger-color);
                    box-shadow: 0 0 0 0.125rem rgba(239, 68, 68, 0.25);
                }
                
                .btn:disabled {
                    opacity: 0.6;
                    cursor: not-allowed;
                }
            `;
            document.head.appendChild(style);

            // Verificar se há mensagem de sucesso na URL
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('success') === '1') {
                Toast.fire({
                    icon: 'success',
                    title: 'Boleto cadastrado com sucesso!'
                });
                // Limpar a URL
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        });
    </script>
</body>
</html>
