<?php
require_once 'config.php';

try {
    if (MOCK_MODE) {
        // Usar dados mock
        $stats = getMockDashboardStats();
        $consultores_data = getMockConsultoresData();
        $mensal_data = getMockMensalData();
        $top_clientes = getMockTopClientes();
    } else {
        // Usar dados reais do banco
        $db = getDB();
        
        // Estatísticas gerais
        $stats = [];
        
        // Total de boletos
        $stmt = $db->query("SELECT COUNT(*) as total FROM boletos");
        $stats['total_boletos'] = $stmt->fetch()['total'];
        
        // Total de valores
        $stmt = $db->query("SELECT 
            SUM(valor_boleto) as total_valor,
            SUM(taxa_empresa) as total_taxa,
            SUM(comissao_consultor) as total_comissao
            FROM boletos");
        $totais = $stmt->fetch();
        $stats['total_valor'] = $totais['total_valor'] ?? 0;
        $stats['total_taxa'] = $totais['total_taxa'] ?? 0;
        $stats['total_comissao'] = $totais['total_comissao'] ?? 0;
        
        // Boletos por status
        $stmt = $db->query("SELECT status, COUNT(*) as count FROM boletos GROUP BY status");
        $status_data = $stmt->fetchAll();
        $stats['status'] = [];
        foreach ($status_data as $row) {
            $stats['status'][$row['status']] = $row['count'];
        }
        
        // Boletos por consultor
        $stmt = $db->query("SELECT 
            nome_consultor, 
            COUNT(*) as count,
            SUM(valor_boleto) as total_valor,
            SUM(comissao_consultor) as total_comissao
            FROM boletos 
            GROUP BY nome_consultor 
            ORDER BY total_comissao DESC");
        $consultores_data = $stmt->fetchAll();
        
        // Boletos por mês
        $stmt = $db->query("SELECT 
            TO_CHAR(data_ativacao, 'YYYY-MM') as mes,
            COUNT(*) as count,
            SUM(valor_boleto) as total_valor
            FROM boletos 
            WHERE data_ativacao >= CURRENT_DATE - INTERVAL '12 months'
            GROUP BY TO_CHAR(data_ativacao, 'YYYY-MM')
            ORDER BY mes");
        $mensal_data = $stmt->fetchAll();
        
        // Boletos vencendo nos próximos 30 dias
        $stmt = $db->query("SELECT COUNT(*) as count FROM boletos 
            WHERE data_vencimento BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '30 days'
            AND status = 'Pendente'");
        $stats['vencendo'] = $stmt->fetch()['count'];
        
        // Top 5 clientes por valor
        $stmt = $db->query("SELECT 
            nome_cliente,
            SUM(valor_boleto) as total_valor,
            COUNT(*) as count
            FROM boletos 
            GROUP BY nome_cliente 
            ORDER BY total_valor DESC 
            LIMIT 5");
        $top_clientes = $stmt->fetchAll();
    }
    
} catch (Exception $e) {
    $stats = [
        'total_boletos' => 0,
        'total_valor' => 0,
        'total_taxa' => 0,
        'total_comissao' => 0,
        'status' => [],
        'vencendo' => 0
    ];
    $consultores_data = [];
    $mensal_data = [];
    $top_clientes = [];
    $error_message = "Erro ao carregar dados: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BillFlow Pro - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/loading.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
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

        /* Stat Cards */
        .stat-card {
            background: white;
            color: var(--dark-color);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            box-shadow: var(--shadow-md);
        }

        .stat-card-success {
            background: var(--bg-subtle);
            border-color: var(--border-color);
        }

        .stat-card-info {
            background: var(--bg-subtle);
            border-color: var(--border-color);
        }

        .stat-card-warning {
            background: var(--bg-subtle);
            border-color: var(--border-color);
        }

        .stat-card i {
            color: var(--text-muted);
            opacity: 0.7;
            margin-bottom: 0.75rem;
        }

        .stat-card h3 {
            font-size: 1.75rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
            color: var(--dark-color);
        }

        .stat-card p {
            font-size: 0.875rem;
            font-weight: 400;
            color: var(--text-muted);
            margin: 0;
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 280px;
            padding: 1rem;
        }

        /* Table Styling */
        .table {
            border-radius: 0.5rem;
            overflow: hidden;
            border: 1px solid var(--border-color);
            background: white;
            font-size: 0.875rem;
        }

        .table thead th {
            background: var(--bg-subtle);
            color: var(--dark-color);
            font-weight: 500;
            border-bottom: 1px solid var(--border-color);
            padding: 0.75rem;
        }

        .table tbody td {
            padding: 0.75rem;
            border-color: var(--border-color);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: rgba(243, 244, 246, 0.5);
        }

        /* Badges */
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-weight: 400;
            font-size: 0.75rem;
        }

        .badge.bg-primary {
            background: var(--primary-color) !important;
            color: white;
        }

        .badge.bg-info {
            background: var(--accent-color) !important;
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

        .alert-warning {
            background: var(--bg-subtle);
            border-color: var(--border-color);
            color: var(--dark-color);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .container {
                padding: 0 1rem;
            }
            
            .stat-card {
                margin-bottom: 1rem;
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
            
            .stat-card {
                margin-bottom: 1rem;
                padding: 1.25rem;
            }
            
            .stat-card h3 {
                font-size: 1.5rem;
            }
            
            .chart-container {
                height: 250px;
                padding: 0.75rem;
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
            
            .page-header p {
                font-size: 0.8rem;
            }
            
            .stat-card {
                margin-bottom: 0.75rem;
                padding: 1rem;
                text-align: center;
            }
            
            .stat-card i {
                font-size: 1.5rem !important;
                margin-bottom: 0.5rem;
            }
            
            .stat-card h3 {
                font-size: 1.25rem;
                margin-bottom: 0.25rem;
            }
            
            .stat-card p {
                font-size: 0.8rem;
            }
            
            .card-header {
                padding: 0.75rem 1rem;
            }
            
            .card-header h5 {
                font-size: 0.9rem;
            }
            
            .chart-container {
                height: 220px;
                padding: 0.5rem;
            }
            
            /* Table responsive improvements */
            .table-responsive {
                border-radius: 0.375rem;
                border: 1px solid var(--border-color);
                -webkit-overflow-scrolling: touch;
            }
            
            .table {
                font-size: 0.75rem;
                margin-bottom: 0;
                min-width: 400px;
            }
            
            .table thead th {
                padding: 0.5rem 0.4rem;
                font-size: 0.7rem;
                white-space: nowrap;
            }
            
            .table tbody td {
                padding: 0.5rem 0.4rem;
                font-size: 0.75rem;
                white-space: nowrap;
            }
            
            .badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
            }
            
            .alert {
                padding: 0.75rem;
                font-size: 0.8rem;
            }
            
            .alert .btn-close {
                font-size: 0.7rem;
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
            
            .stat-card {
                margin-bottom: 0.5rem;
                padding: 0.75rem;
            }
            
            .stat-card i {
                font-size: 1.25rem !important;
            }
            
            .stat-card h3 {
                font-size: 1.1rem;
            }
            
            .stat-card p {
                font-size: 0.75rem;
            }
            
            .card-header {
                padding: 0.5rem 0.75rem;
            }
            
            .card-header h5 {
                font-size: 0.85rem;
            }
            
            .chart-container {
                height: 180px;
                padding: 0.25rem;
            }
            
            .table {
                min-width: 350px;
                font-size: 0.7rem;
            }
            
            .table thead th,
            .table tbody td {
                padding: 0.375rem 0.25rem;
                font-size: 0.65rem;
            }
            
            .alert {
                padding: 0.5rem;
                font-size: 0.75rem;
                text-align: center;
            }
            
            .alert .alert-link {
                display: block;
                margin-top: 0.25rem;
            }
        }

        /* Ultra small devices (320px and up) */
        @media (max-width: 320px) {
            .container {
                padding: 0 0.25rem;
                max-width: 100%;
            }
            
            .navbar {
                padding: 0.25rem 0;
            }
            
            .navbar-brand {
                font-size: 0.8rem;
            }
            
            .navbar-nav .nav-link {
                font-size: 0.7rem;
                padding: 0.25rem 0.4rem;
            }
            
            .main-content {
                padding: 0.25rem !important;
                margin-top: 0.25rem;
            }
            
            .page-header {
                padding: 0.375rem;
                margin-bottom: 0.5rem;
            }
            
            .page-header h2 {
                font-size: 0.9rem;
                margin-bottom: 0.125rem;
            }
            
            .page-header p {
                font-size: 0.65rem;
                margin-bottom: 0;
            }
            
            /* Ultra compact stat cards */
            .stat-card {
                padding: 0.375rem;
                margin-bottom: 0.5rem;
                border-radius: 0.25rem;
                min-height: 80px;
            }
            
            .stat-card h3 {
                font-size: 0.85rem;
                margin-bottom: 0.125rem;
            }
            
            .stat-card p {
                font-size: 0.6rem;
                margin-bottom: 0;
            }
            
            .stat-card i {
                font-size: 1rem;
            }
            
            /* Compact cards */
            .card {
                border-radius: 0.25rem;
                margin-bottom: 0.75rem;
            }
            
            .card-header {
                padding: 0.375rem 0.5rem;
                font-size: 0.75rem;
            }
            
            .card-body {
                padding: 0.375rem;
            }
            
            /* Ultra compact charts */
            .chart-container {
                height: 140px;
                padding: 0.125rem;
            }
            
            /* Minimal table */
            .table {
                font-size: 0.55rem;
                min-width: 280px;
            }
            
            .table thead th {
                padding: 0.25rem 0.125rem;
                font-size: 0.5rem;
                line-height: 1.1;
            }
            
            .table tbody td {
                padding: 0.25rem 0.125rem;
                font-size: 0.55rem;
                line-height: 1.2;
            }
            
            /* Single column stat cards */
            .stat-cards-row .col-lg-3 {
                flex: 0 0 100%;
                max-width: 100%;
                margin-bottom: 0.5rem;
            }
            
            /* Responsive text sizes */
            .text-muted {
                font-size: 0.6rem;
            }
            
            .badge {
                font-size: 0.5rem;
                padding: 0.125rem 0.25rem;
            }
            
            .alert {
                padding: 0.5rem;
                font-size: 0.7rem;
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
            
            .stat-card {
                padding: 0.5rem;
            }
            
            .stat-card h3 {
                font-size: 1rem;
            }
            
            .card-header {
                padding: 0.375rem 0.5rem;
            }
            
            .chart-container {
                height: 160px;
                padding: 0.125rem;
            }
            
            .table {
                min-width: 300px;
            }
            
            .table thead th,
            .table tbody td {
                padding: 0.25rem 0.125rem;
                font-size: 0.6rem;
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
            
            .stat-card {
                margin-bottom: 0.5rem;
            }
            
            .chart-container {
                height: 200px;
            }
        }

        /* Touch device optimizations */
        @media (hover: none) and (pointer: coarse) {
            .nav-link {
                min-height: 44px;
            }
            
            .btn-close {
                min-height: 44px;
                min-width: 44px;
            }
            
            .table tbody tr {
                cursor: default;
            }
            
            .stat-card {
                cursor: default;
            }
        }

        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .table {
                border-width: 0.5px;
            }
            
            .card {
                border-width: 0.5px;
            }
            
            .stat-card {
                border-width: 0.5px;
            }
        }

        /* Chart responsive adjustments */
        @media (max-width: 768px) {
            .chart-container canvas {
                max-height: 200px !important;
            }
        }

        @media (max-width: 576px) {
            .chart-container canvas {
                max-height: 160px !important;
            }
        }

        /* Grid adjustments for mobile */
        @media (max-width: 768px) {
            .row.mb-4 .col-lg-6 {
                margin-bottom: 1rem;
            }
            
            .row.fade-in-up .col-lg-6 {
                margin-bottom: 1rem;
            }
        }

        /* === ENHANCED RESPONSIVE IMPROVEMENTS === */
        
        /* Better container spacing */
        .container {
            padding-left: 1rem;
            padding-right: 1rem;
        }

        /* Improved stat cards grid */
        .stat-cards-row {
            margin-left: -0.5rem;
            margin-right: -0.5rem;
        }
        
        .stat-cards-row > .col-lg-3 {
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }

        .stat-card {
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Chart containers improvements */
        .chart-container {
            position: relative;
            width: 100%;
            overflow: hidden;
        }

        /* Alert improvements */
        .alert {
            word-wrap: break-word;
        }

        /* === ENHANCED MOBILE BREAKPOINTS === */

        /* Enhanced tablets (≤ 768px) */
        @media (max-width: 768px) {
            .container {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }

            /* Stat cards in 2x2 grid on tablets */
            .stat-cards-row .col-lg-3 {
                flex: 0 0 50%;
                max-width: 50%;
                margin-bottom: 1rem;
            }

            /* Chart cards stack properly */
            .chart-row .col-lg-6 {
                margin-bottom: 1.5rem;
            }

            /* Tables get better horizontal scroll */
            .table-responsive {
                border-radius: 0.375rem;
                border: 1px solid var(--border-color);
                -webkit-overflow-scrolling: touch;
                max-width: 100%;
            }

            .table {
                min-width: 450px;
                margin-bottom: 0;
            }

            /* Alert text wrapping */
            .alert {
                text-align: left;
            }

            .alert .alert-link {
                display: inline-block;
                margin-top: 0.5rem;
            }
        }

        /* Enhanced small phones (≤ 576px) */
        @media (max-width: 576px) {
            .container {
                padding-left: 0.25rem;
                padding-right: 0.25rem;
            }

            /* Stat cards stack in single column */
            .stat-cards-row .col-lg-3 {
                flex: 0 0 100%;
                max-width: 100%;
                margin-bottom: 0.75rem;
            }

            .stat-card {
                min-height: 100px;
                padding: 1rem;
            }

            /* Charts get more compact */
            .chart-container {
                height: 200px;
                padding: 0.5rem;
            }

            /* Tables more compact */
            .table {
                min-width: 380px;
                font-size: 0.75rem;
            }

            .table thead th,
            .table tbody td {
                padding: 0.5rem 0.375rem;
                font-size: 0.7rem;
            }

            /* Alert improvements */
            .alert {
                padding: 0.75rem;
                font-size: 0.8rem;
                text-align: center;
            }

            .alert .alert-link {
                display: block;
                margin-top: 0.5rem;
                font-size: 0.75rem;
            }

            /* Page header compact */
            .page-header {
                padding: 0.75rem;
                margin-bottom: 1rem;
            }

            .page-header h2 {
                font-size: 1.125rem;
            }

            .page-header p {
                font-size: 0.75rem;
            }
        }

        /* Enhanced very small phones (≤ 400px) */
        @media (max-width: 400px) {
            .stat-card {
                min-height: 90px;
                padding: 0.75rem;
            }

            .stat-card i {
                font-size: 1.25rem !important;
                margin-bottom: 0.5rem;
            }

            .stat-card h3 {
                font-size: 1rem;
                margin-bottom: 0.25rem;
            }

            .stat-card p {
                font-size: 0.7rem;
            }

            .chart-container {
                height: 160px;
                padding: 0.25rem;
            }

            .table {
                min-width: 320px;
            }

            .table thead th,
            .table tbody td {
                padding: 0.375rem 0.25rem;
                font-size: 0.65rem;
            }

            .badge {
                font-size: 0.6rem;
                padding: 0.15rem 0.3rem;
            }

            .card-header {
                padding: 0.5rem 0.75rem;
            }

            .card-header h5 {
                font-size: 0.8rem;
            }
        }

        /* Enhanced ultra small phones (≤ 320px) */
        @media (max-width: 320px) {
            .stat-card {
                min-height: 80px;
                padding: 0.5rem;
            }

            .stat-card h3 {
                font-size: 0.9rem;
            }

            .stat-card p {
                font-size: 0.65rem;
            }

            .chart-container {
                height: 140px;
                padding: 0.125rem;
            }

            .table {
                min-width: 280px;
            }

            .table thead th,
            .table tbody td {
                padding: 0.25rem 0.125rem;
                font-size: 0.6rem;
            }

            .page-header h2 {
                font-size: 1rem;
            }

            .alert {
                padding: 0.5rem;
                font-size: 0.7rem;
            }
        }

        /* Enhanced landscape mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .stat-cards-row .col-lg-3 {
                flex: 0 0 25%;
                max-width: 25%;
            }

            .chart-container {
                height: 180px;
            }

            .main-content {
                margin-top: 0.5rem;
            }

            .page-header {
                padding: 0.75rem;
                margin-bottom: 1rem;
            }
        }

        /* Enhanced touch optimizations */
        @media (hover: none) and (pointer: coarse) {
            .stat-card {
                cursor: default;
                transition: none;
            }

            .card {
                transition: none;
            }

            .alert .btn-close {
                min-height: 44px;
                min-width: 44px;
                padding: 0.5rem;
            }
        }

        /* Chart responsive canvas sizing */
        @media (max-width: 992px) {
            .chart-container canvas {
                max-height: 250px !important;
            }
        }

        @media (max-width: 768px) {
            .chart-container canvas {
                max-height: 200px !important;
            }
        }

        @media (max-width: 576px) {
            .chart-container canvas {
                max-height: 180px !important;
            }
        }

        @media (max-width: 400px) {
            .chart-container canvas {
                max-height: 140px !important;
            }
        }

        /* Utility classes for responsive spacing */
        @media (max-width: 576px) {
            .mb-4 {
                margin-bottom: 1rem !important;
            }

            .mb-3 {
                margin-bottom: 0.75rem !important;
            }

            .p-4 {
                padding: 0.75rem !important;
            }
        }

        @media (max-width: 400px) {
            .mb-4 {
                margin-bottom: 0.75rem !important;
            }

            .mb-3 {
                margin-bottom: 0.5rem !important;
            }

            .p-4 {
                padding: 0.5rem !important;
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
            <div class="loading-message" id="loadingMessage">Carregando dashboard...</div>
        </div>
    </div>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-receipt"></i>
                BillFlow Pro
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-list"></i> Listagem
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cadastro.php">
                            <i class="fas fa-plus"></i> Novo Boleto
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-chart-bar"></i> Dashboard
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
                <div class="col-12 text-center">
                    <h2>
                        <i class="fas fa-chart-bar me-2 text-primary"></i>
                        Dashboard
                    </h2>
                    <p>Visão geral do sistema</p>
                </div>
            </div>
        </div>

        <div class="main-content p-4">
            <!-- Cards de Estatísticas -->
            <div class="row mb-4 fade-in-up stat-cards-row">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card">
                        <i class="fas fa-file-invoice fa-2x"></i>
                        <h3><?= number_format($stats['total_boletos']) ?></h3>
                        <p>Total de Boletos</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card stat-card-success">
                        <i class="fas fa-dollar-sign fa-2x"></i>
                        <h3><?= formatMoney($stats['total_valor']) ?></h3>
                        <p>Valor Total</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card stat-card-info">
                        <i class="fas fa-percentage fa-2x"></i>
                        <h3><?= formatMoney($stats['total_taxa']) ?></h3>
                        <p>Total de Taxas</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card stat-card-warning">
                        <i class="fas fa-hand-holding-usd fa-2x"></i>
                        <h3><?= formatMoney($stats['total_comissao']) ?></h3>
                        <p>Total de Comissões</p>
                    </div>
                </div>
            </div>

            <!-- Alertas -->
            <?php if ($stats['vencendo'] > 0): ?>
            <div class="row mb-4 fade-in-up">
                <div class="col-12">
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Atenção!</strong> Existem <?= $stats['vencendo'] ?> boleto(s) vencendo nos próximos 30 dias.
                        <a href="index.php?status=Pendente" class="alert-link">Ver boletos pendentes</a>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Gráficos -->
            <div class="row mb-4 fade-in-up chart-row">
                <!-- Gráfico de Pizza - Status -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-chart-pie text-muted"></i>
                                Distribuição por Status
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Barras - Consultores -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-chart-bar text-muted"></i>
                                Comissões por Consultor
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="consultoresChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gráfico de Linha - Evolução Mensal -->
            <div class="row mb-4 fade-in-up">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-chart-line text-muted"></i>
                                Evolução Mensal de Boletos
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="mensalChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabelas de Relatórios -->
            <div class="row fade-in-up">
                <!-- Top Clientes -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-trophy text-muted"></i>
                                Top 5 Clientes por Valor
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Cliente</th>
                                            <th>Boletos</th>
                                            <th>Valor Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_clientes as $cliente): ?>
                                        <tr>
                                            <td class="fw-medium"><?= htmlspecialchars($cliente['nome_cliente']) ?></td>
                                            <td><span class="badge bg-primary"><?= $cliente['count'] ?></span></td>
                                            <td class="fw-medium"><?= formatMoney($cliente['total_valor']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Consultores Performance -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-users text-muted"></i>
                                Performance dos Consultores
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Consultor</th>
                                            <th>Boletos</th>
                                            <th>Comissão</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($consultores_data as $consultor): ?>
                                        <tr>
                                            <td class="fw-medium"><?= htmlspecialchars($consultor['nome_consultor']) ?></td>
                                            <td><span class="badge bg-info"><?= $consultor['count'] ?></span></td>
                                            <td class="fw-medium"><?= formatMoney($consultor['total_comissao']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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
        
        // Show loading on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadingScreen.show('Carregando dashboard...');
            
            // Simulate dashboard loading time
            setTimeout(() => {
                loadingScreen.updateMessage('Carregando gráficos...');
            }, 300);
            
            setTimeout(() => {
                loadingScreen.updateMessage('Finalizando...');
            }, 600);
            
            setTimeout(() => {
                loadingScreen.hide();
            }, 900);
        });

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

        // Configuração global dos gráficos
        Chart.defaults.font.family = 'Inter';
        Chart.defaults.color = '#374151';
        Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(55, 65, 81, 0.9)';
        Chart.defaults.plugins.tooltip.titleColor = '#ffffff';
        Chart.defaults.plugins.tooltip.bodyColor = '#ffffff';
        Chart.defaults.plugins.tooltip.cornerRadius = 8;
        Chart.defaults.plugins.tooltip.padding = 12;

        // Gráfico de Pizza - Status (Aprimorado)
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($stats['status'])) ?>,
                datasets: [{
                    data: <?= json_encode(array_values($stats['status'])) ?>,
                    backgroundColor: [
                        '#10b981', // Verde para Pago
                        '#f59e0b', // Amarelo para Pendente
                        '#ef4444', // Vermelho para Vencido
                        '#6b7280'  // Cinza para outros
                    ],
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverBorderWidth: 4,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: {
                                size: 13,
                                weight: '500'
                            },
                            color: '#374151'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed * 100) / total).toFixed(1);
                                return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    duration: 1500
                }
            }
        });

        // Gráfico de Barras - Consultores (Aprimorado)
        const consultoresCtx = document.getElementById('consultoresChart').getContext('2d');
        const consultoresData = <?= json_encode(array_column($consultores_data, 'total_comissao')) ?>;
        const gradientColors = consultoresData.map((_, index) => {
            const colors = ['#0455C0', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'];
            return colors[index % colors.length];
        });
        
        new Chart(consultoresCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($consultores_data, 'nome_consultor')) ?>,
                datasets: [{
                    label: 'Comissão',
                    data: consultoresData,
                    backgroundColor: gradientColors.map(color => color + '20'),
                    borderColor: gradientColors,
                    borderWidth: 2,
                    borderRadius: 6,
                    borderSkipped: false,
                    hoverBackgroundColor: gradientColors.map(color => color + '40'),
                    hoverBorderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11,
                                weight: '500'
                            },
                            color: '#6b7280',
                            maxRotation: 45
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            color: '#6b7280',
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                });
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Comissão: R$ ' + context.parsed.y.toLocaleString('pt-BR', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            }
                        }
                    }
                },
                animation: {
                    duration: 1200,
                    easing: 'easeOutQuart'
                }
            }
        });

        // Gráfico de Linha - Evolução Mensal (Aprimorado)
        const mensalCtx = document.getElementById('mensalChart').getContext('2d');
        const mensalLabels = <?= json_encode(array_column($mensal_data, 'mes')) ?>;
        const formattedLabels = mensalLabels.map(label => {
            const [year, month] = label.split('-');
            const monthNames = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
            return monthNames[parseInt(month) - 1] + '/' + year.slice(-2);
        });
        
        new Chart(mensalCtx, {
            type: 'line',
            data: {
                labels: formattedLabels,
                datasets: [{
                    label: 'Quantidade de Boletos',
                    data: <?= json_encode(array_column($mensal_data, 'count')) ?>,
                    borderColor: '#0455C0',
                    backgroundColor: 'rgba(4, 85, 192, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#0455C0',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#0455C0',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 3
                }, {
                    label: 'Valor Total (R$)',
                    data: <?= json_encode(array_column($mensal_data, 'total_valor')) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#10b981',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 3,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        grid: {
                            color: '#f3f4f6',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 11,
                                weight: '500'
                            },
                            color: '#6b7280',
                            maxRotation: 0
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            color: '#6b7280',
                            callback: function(value) {
                                return value.toLocaleString('pt-BR');
                            }
                        },
                        title: {
                            display: true,
                            text: 'Quantidade',
                            color: '#0455C0',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            color: '#6b7280',
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                });
                            }
                        },
                        title: {
                            display: true,
                            text: 'Valor (R$)',
                            color: '#10b981',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 20,
                            font: {
                                size: 13,
                                weight: '500'
                            },
                            color: '#374151'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            title: function(context) {
                                return 'Período: ' + context[0].label;
                            },
                            label: function(context) {
                                if (context.datasetIndex === 0) {
                                    return 'Boletos: ' + context.parsed.y.toLocaleString('pt-BR');
                                } else {
                                    return 'Valor: R$ ' + context.parsed.y.toLocaleString('pt-BR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                }
                            }
                        }
                    }
                },
                animation: {
                    duration: 1500,
                    easing: 'easeInOutQuart'
                }
            }
        });

        // Enhanced navigation with loading screen
        document.addEventListener('DOMContentLoaded', function() {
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
            
            // Add loading to alert links
            const alertLinks = document.querySelectorAll('.alert-link');
            alertLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    loadingScreen.show('Carregando listagem...');
                });
            });
        });

        // Mostrar erro se houver
        <?php if (isset($error_message)): ?>
        // Hide loading screen first if there's an error
        if (typeof loadingScreen !== 'undefined') {
            loadingScreen.hide();
        }
        
        Swal.fire({
            icon: 'error',
            title: 'Erro ao Carregar Dashboard',
            text: '<?= addslashes($error_message) ?>',
            confirmButtonColor: '#6b7280'
        });
        <?php endif; ?>
    </script>
</body>
</html>
