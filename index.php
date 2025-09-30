<?php
require_once 'config.php';

// Inicializar variáveis de filtro e paginação
$filter_cliente = $_GET['cliente'] ?? '';
$filter_consultor = $_GET['consultor'] ?? '';
$filter_status = $_GET['status'] ?? '';
$per_page = (int)($_GET['per_page'] ?? 10);
$page = (int)($_GET['page'] ?? 1);

// Garantir valores válidos
$per_page = max(5, min(100, $per_page)); // Entre 5 e 100
$page = max(1, $page); // Mínimo 1

// Buscar dados
try {
    if (MOCK_MODE) {
        $boletos = getMockBoletos();
        
        // Aplicar filtros nos dados mock
        if ($filter_cliente) {
            $boletos = array_filter($boletos, function($b) use ($filter_cliente) {
                return stripos($b['nome_cliente'], $filter_cliente) !== false;
            });
        }
        if ($filter_consultor) {
            $boletos = array_filter($boletos, function($b) use ($filter_consultor) {
                return stripos($b['nome_consultor'], $filter_consultor) !== false;
            });
        }
        if ($filter_status) {
            $boletos = array_filter($boletos, function($b) use ($filter_status) {
                return $b['status'] === $filter_status;
            });
        }
        
        $total_registros = count($boletos);
        
        // Aplicar paginação
        $offset = ($page - 1) * $per_page;
        $boletos = array_slice($boletos, $offset, $per_page);
        
    } else {
        $db = getDB();
        
        // Construir query com filtros
        $where_conditions = [];
        $params = [];
        
        if ($filter_cliente) {
            $where_conditions[] = "nome_cliente ILIKE ?";
            $params[] = "%$filter_cliente%";
        }
        if ($filter_consultor) {
            $where_conditions[] = "nome_consultor ILIKE ?";
            $params[] = "%$filter_consultor%";
        }
        if ($filter_status) {
            $where_conditions[] = "status = ?";
            $params[] = $filter_status;
        }
        
        $where_clause = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";
        
        // Contar total de registros
        $count_sql = "SELECT COUNT(*) FROM boletos $where_clause";
        $count_stmt = $db->prepare($count_sql);
        $count_stmt->execute($params);
        $total_registros = $count_stmt->fetchColumn();
        
        // Buscar dados com paginação
        $offset = ($page - 1) * $per_page;
        $sql = "SELECT * FROM boletos $where_clause ORDER BY data_vencimento DESC LIMIT ? OFFSET ?";
        $params[] = $per_page;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $boletos = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $boletos = [];
    $total_registros = 0;
    error_log("Erro ao buscar boletos: " . $e->getMessage());
}

// Calcular informações de paginação
$total_pages = ceil($total_registros / $per_page);
$total_paginas = $total_pages; // Alias para compatibilidade
$pagina = $page; // Alias para compatibilidade
$start_record = $total_registros > 0 ? (($page - 1) * $per_page) + 1 : 0;
$end_record = min($page * $per_page, $total_registros);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BillFlow Pro - Sistema de Gerenciamento de Boletos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/loading.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/loading.js"></script>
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

        .card-body {
            padding: 0;
        }

        .card-body.p-0 {
            padding: 0 !important;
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

        .btn-warning {
            background: var(--warning-color);
            border-color: var(--warning-color);
            color: white;
        }

        .btn-danger {
            background: var(--danger-color);
            border-color: var(--danger-color);
            color: white;
        }

        .btn-outline-primary {
            border-color: var(--border-color);
            color: var(--text-muted);
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: var(--bg-subtle);
            border-color: var(--primary-color);
            color: var(--dark-color);
        }

        /* Form Controls */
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

        /* Table */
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

        /* Status Badges */
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-weight: 400;
            font-size: 0.75rem;
        }

        .badge.bg-success {
            background: var(--success-color) !important;
            color: white;
        }

        .badge.bg-warning {
            background: var(--warning-color) !important;
            color: white;
        }

        /* Pagination */
        .pagination {
            gap: 0.25rem;
        }

        .page-link {
            border: 1px solid var(--border-color);
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
            color: var(--text-muted);
            font-weight: 400;
            transition: all 0.2s ease;
            font-size: 0.875rem;
        }

        .page-link:hover {
            background: var(--bg-subtle);
            border-color: var(--primary-color);
            color: var(--dark-color);
        }

        .page-item.active .page-link {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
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

        /* Filter Section */
        .filter-section {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1.25rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
        }

        .filter-section h5 {
            font-size: 1rem;
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 1rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.25rem;
        }

        /* Mobile card layout - hidden by default */
        .mobile-card-layout {
            display: none;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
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
            
            .filter-section {
                padding: 1rem;
                margin-bottom: 1rem;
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
            
            .filter-section {
                padding: 0.75rem;
                margin-bottom: 1rem;
            }
            
            .filter-section h5 {
                font-size: 0.9rem;
                margin-bottom: 0.75rem;
            }
            
            .form-control, .form-select {
                font-size: 0.8rem;
                padding: 0.5rem;
                min-height: 44px;
            }
            
            .btn {
                font-size: 0.8rem;
                padding: 0.5rem 0.75rem;
                min-height: 44px;
            }
            
            .row.g-3 .col-md-2 {
                margin-bottom: 0.75rem;
            }
            
            .col-md-3.d-flex {
                flex-direction: column;
                align-items: stretch !important;
                gap: 0.5rem;
            }
            
            .col-md-3.d-flex .btn {
                width: 100%;
                margin-bottom: 0;
            }
            
            /* Enhanced table for tablets */
            .table-responsive {
                border-radius: 0.375rem;
                border: 1px solid var(--border-color);
                margin-bottom: 1rem;
                -webkit-overflow-scrolling: touch;
            }
            
            .table {
                font-size: 0.75rem;
                margin-bottom: 0;
                min-width: 600px;
            }
            
            .table thead th {
                padding: 0.5rem 0.4rem;
                font-size: 0.7rem;
                white-space: nowrap;
                background: var(--bg-subtle);
                position: sticky;
                top: 0;
                z-index: 10;
            }
            
            .table tbody td {
                padding: 0.5rem 0.4rem;
                font-size: 0.75rem;
                line-height: 1.3;
            }
            
            /* Better action buttons for tablets */
            .action-buttons {
                flex-direction: row;
                flex-wrap: wrap;
                gap: 0.25rem;
                justify-content: center;
            }
            
            .action-buttons .btn {
                flex: 1;
                min-width: auto;
                font-size: 0.7rem;
                min-height: 36px;
                padding: 0.25rem 0.5rem;
            }
            
            .badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
                white-space: nowrap;
            }
            
            .pagination {
                justify-content: center;
                flex-wrap: wrap;
                gap: 0.125rem;
                margin-top: 1rem;
            }
            
            .page-link {
                font-size: 0.75rem;
                padding: 0.375rem 0.5rem;
                min-height: 40px;
            }
            
            .empty-state {
                padding: 2rem 1rem;
                text-align: center;
            }
            
            .empty-state i {
                font-size: 2rem;
                margin-bottom: 1rem;
                opacity: 0.5;
                display: block;
            }
            
            .empty-state p {
                font-size: 0.9rem;
                margin: 0;
            }
            
            /* Compact info display */
            .table tbody td small {
                display: block;
                margin-top: 0.125rem;
                line-height: 1.2;
            }
        }

        /* Extra small devices (320px and up) */
        @media (max-width: 320px) {
            .container {
                padding: 0 0.25rem;
                max-width: 100%;
            }
            
            .navbar {
                padding: 0.25rem 0;
            }
            
            .navbar-brand {
                font-size: 0.85rem;
            }
            
            .navbar-nav .nav-link {
                font-size: 0.75rem;
                padding: 0.25rem 0.5rem;
            }
            
            .main-content {
                margin-top: 0.25rem;
                padding: 0.25rem !important;
                border-radius: 0.25rem;
            }
            
            .page-header {
                padding: 0.375rem;
                margin-bottom: 0.5rem;
            }
            
            .page-header h2 {
                font-size: 0.95rem;
                margin-bottom: 0.25rem;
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
            
            .filter-section {
                padding: 0.375rem;
                margin-bottom: 0.5rem;
            }
            
            .filter-section h5 {
                font-size: 0.75rem;
                margin-bottom: 0.375rem;
            }
            
            .form-control, .form-select {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
                min-height: 40px;
                border-radius: 0.25rem;
            }
            
            .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
                min-height: 40px;
                border-radius: 0.25rem;
            }
            
            .btn-sm {
                font-size: 0.6rem;
                padding: 0.15rem 0.25rem;
                min-height: 28px;
            }
            
            /* Ultra compact table for 320px */
            .table {
                font-size: 0.6rem;
                margin-bottom: 0;
            }
            
            .table thead th {
                padding: 0.25rem 0.15rem;
                font-size: 0.55rem;
                line-height: 1.2;
            }
            
            .table tbody td {
                padding: 0.25rem 0.15rem;
                font-size: 0.6rem;
                line-height: 1.2;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 0.125rem;
            }
            
            .action-buttons .btn {
                width: 100%;
                font-size: 0.55rem;
                min-height: 24px;
                padding: 0.125rem 0.25rem;
            }
            
            .badge {
                font-size: 0.5rem;
                padding: 0.125rem 0.25rem;
                border-radius: 0.125rem;
            }
            
            .pagination {
                justify-content: center;
                flex-wrap: wrap;
                gap: 0.125rem;
                margin-top: 0.5rem;
            }
            
            .page-link {
                font-size: 0.6rem;
                padding: 0.15rem 0.25rem;
                min-height: 24px;
            }
            
            .empty-state {
                padding: 1rem 0.25rem;
                text-align: center;
            }
            
            .empty-state i {
                font-size: 1.2rem;
                margin-bottom: 0.5rem;
            }
            
            .empty-state p {
                font-size: 0.65rem;
                line-height: 1.3;
            }
            
            /* Hide less important columns on ultra small screens */
            .table .d-none-xs {
                display: none !important;
            }
            
            /* Stack form elements vertically */
            .row.g-3 > * {
                margin-bottom: 0.5rem;
            }
            
            .col-md-3.d-flex {
                flex-direction: column;
                gap: 0.25rem;
            }
            
            .col-md-3.d-flex .btn {
                width: 100%;
                margin-bottom: 0.125rem;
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
            
            .filter-section {
                padding: 0.5rem;
                margin-bottom: 0.75rem;
            }
            
            .filter-section h5 {
                font-size: 0.85rem;
                margin-bottom: 0.5rem;
            }
            
            .form-control, .form-select {
                font-size: 0.75rem;
                padding: 0.375rem 0.5rem;
                min-height: 44px;
            }
            
            .btn {
                font-size: 0.75rem;
                padding: 0.375rem 0.75rem;
                min-height: 44px;
            }
            
            .btn-sm {
                font-size: 0.65rem;
                padding: 0.2rem 0.3rem;
                min-height: 32px;
            }
            
            /* Mobile table optimization */
            .table-responsive {
                -webkit-overflow-scrolling: touch;
                border-radius: 0.25rem;
            }
            
            .table {
                min-width: 600px;
                font-size: 0.7rem;
            }
            
            .table thead th,
            .table tbody td {
                padding: 0.3rem 0.2rem;
                font-size: 0.65rem;
            }
            
            .table thead th {
                background: var(--bg-subtle);
                position: sticky;
                top: 0;
                z-index: 10;
            }
            
            /* Stack form elements vertically */
            .row.g-3 > * {
                margin-bottom: 0.5rem;
            }
            
            .col-md-3.d-flex {
                flex-direction: column;
                gap: 0.375rem;
            }
            
            .action-buttons .btn {
                font-size: 0.6rem;
                padding: 0.2rem 0.3rem;
                min-height: 28px;
            }
            
            .pagination .page-link {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
                min-height: 32px;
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
            
            .filter-section {
                padding: 0.375rem;
            }
            
            .filter-section h5 {
                font-size: 0.8rem;
            }
            
            .form-control, .form-select {
                font-size: 0.7rem;
                padding: 0.25rem 0.375rem;
            }
            
            .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
            }
            
            .table {
                min-width: 455px;
            }
            
            .table thead th,
            .table tbody td {
                padding: 0.2rem 0.1rem;
                font-size: 0.6rem;
            }
            
            .action-buttons .btn {
                font-size: 0.55rem;
                padding: 0.15rem 0.25rem;
                min-height: 24px;
            }
            
            .pagination .page-link {
                font-size: 0.65rem;
                padding: 0.2rem 0.3rem;
                min-height: 28px;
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
            
            .filter-section {
                padding: 0.5rem;
            }
        }

        /* Touch device optimizations */
        @media (hover: none) and (pointer: coarse) {
            .btn, .page-link, .nav-link {
                min-height: 44px;
            }
            
            .form-control, .form-select {
                min-height: 44px;
            }
            
            .table tbody tr {
                cursor: default;
            }
            
            /* Improve touch targets for action buttons */
            .action-buttons .btn {
                min-height: 36px;
                min-width: 36px;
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
            
            .filter-section {
                border-width: 0.5px;
            }
        }

        /* Improve empty state on mobile */
        @media (max-width: 576px) {
            .empty-state-list i {
                font-size: 1.25rem;
                margin-bottom: 0.5rem;
                margin-right: 55px;
            }

            .empty-state-list p {
                font-size: 0.75rem;
                margin-right: 65px !important;
            }

            .empty-state {
                padding: 1.5rem 0.5rem;
                text-align: center;
            }
            
            .empty-state i {
                font-size: 1.25rem;
                margin-bottom: 0.75rem;
            }
            
            .empty-state p {
                font-size: 0.8rem;
                color: var(--text-muted);
                margin: 0;
            }
        }

        /* Export button responsive */
        @media (max-width: 768px) {
            .card-header .row {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .card-header .col-auto {
                text-align: center;
            }
        }

        /* Icons */
        .text-primary { color: var(--primary-color) !important; }
        .text-success { color: var(--success-color) !important; }
        .text-info { color: var(--accent-color) !important; }
        .text-warning { color: var(--warning-color) !important; }
        .text-muted { color: var(--text-muted) !important; }

        /* Empty State */
        .empty-state {
            padding: 3rem 1rem;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 2rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Empty State in Table */
        .empty-state-list {
            padding: 3rem 1rem !important;
            text-align: center !important;
            color: var(--text-muted);
            vertical-align: middle !important;
        }

        .empty-state-list i {
            font-size: 2rem;
            margin-bottom: 1rem;
            opacity: 0.5;
            display: block;
        }

        .empty-state-list p {
            margin: 0 ;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        @media (max-width: 320px) {
            .container {
                padding: 0 0.25rem;
            }
            
            .navbar {
                padding: 0.25rem 0;
            }
            
            .navbar-brand {
                font-size: 0.8rem;
            }
            
            .main-content {
                margin-top: 0.125rem;
                padding: 0.25rem !important;
                border-radius: 0.25rem;
            }
            
            .page-header {
                padding: 0.25rem;
                margin-bottom: 0.5rem;
            }
            
            .page-header h2 {
                font-size: 0.9rem;
            }
            
            .card-header {
                padding: 0.25rem 0.375rem;
            }
            
            .filter-section {
                padding: 0.25rem;
            }
            
            .filter-section h5 {
                font-size: 0.7rem;
            }
            
            .form-control, .form-select {
                font-size: 0.65rem;
                padding: 0.2rem 0.25rem;
                min-height: 40px;
            }
            
            .btn {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
                min-height: 40px;
            }
            
            .card .table-responsive {
                max-height: 30vh;
            }
            
            .card .table {
                min-width: 400px;
            }
            
            .table thead th,
            .table tbody td {
                padding: 0.2rem 0.1rem;
                font-size: 0.55rem;
            }
            
            .action-buttons .btn {
                font-size: 0.5rem;
                padding: 0.1rem 0.2rem;
                min-height: 20px;
            }
            
            .empty-state-list {
                padding: 0.75rem 0.1rem !important;
            }
            
            .empty-state-list i {
                font-size: 0.9rem;
                margin-bottom: 0.25rem;
            }
            
            .empty-state-list p {
                font-size: 0.6rem;
            }
            
            .pagination .page-link {
                font-size: 0.6rem;
                padding: 0.15rem 0.25rem;
                min-height: 24px;
            }
            
            .badge {
                font-size: 0.5rem;
                padding: 0.1rem 0.2rem;
            }
        }

        /* Listing table: ensure scroll container always fills width */
        .table-responsive {
            width: 100%;
        }

        /* Desktop and tablets: guarantee a comfortable min-width for table (all columns visible with scroll) */
        @media (max-width: 992px) {
            .card .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .card .table {
                min-width: 1024px; /* ensure all columns fit and scroll */
            }
            .card .table thead th,
            .card .table tbody td {
                white-space: nowrap; /* no wrapping -> always scroll */
            }
        }

        /* Tablets and large phones: keep scroll with wider min-width */
        @media (max-width: 768px) {
            .card .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .card .table {
                min-width: 900px;
            }
            .card .table thead th,
            .card .table tbody td {
                white-space: nowrap;
            }
        }

        /* Small phones: keep scroll, do not collapse columns */
        @media (max-width: 576px) {
            .card .table {
                min-width: 700px; /* was 455px; increase to keep all columns */
            }
            .card .table thead th,
            .card .table tbody td {
                white-space: nowrap;
            }
        }

        /* Very small phones */
        @media (max-width: 400px) {
            .card .table {
                min-width: 600px; /* keep scroll */
            }
            .card .table thead th,
            .card .table tbody td {
                white-space: nowrap;
            }
        }

        /* Ultra small devices */
        @media (max-width: 320px) {
            .card .table {
                min-width: 560px; /* keep scroll */
            }
            .card .table thead th,
            .card .table tbody td {
                white-space: nowrap;
            }
        }

        /* Listing table: vertical scroll and sticky header comfort */
        .card .table-responsive {
            max-height: 60vh; /* allow vertical scrolling within the card */
            overflow-y: auto;
        }

        /* Prevent badges from wrapping */
        .badge { white-space: nowrap; }

        /* Numeric columns right-aligned for readability */
        .card .table thead th:nth-child(3), /* Valor */
        .card .table tbody td:nth-child(3),
        .card .table thead th:nth-child(4), /* Taxa */
        .card .table tbody td:nth-child(4),
        .card .table thead th:nth-child(5), /* Comissão */
        .card .table tbody td:nth-child(5) {
            text-align: right;
        }

        /* Ellipsis for long text in first columns (desktop baseline) */
        .card .table tbody td:nth-child(1) .fw-medium { /* Cliente */
            display: inline-block;
            max-width: 260px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: bottom;
        }
        .card .table tbody td:nth-child(2) { /* Consultor */
            display: inline-block;
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: bottom;
        }

        /* <= 992px: compact widths and ellipsis to reduce excessive horizontal scroll */
        @media (max-width: 992px) {
            .card .table tbody td:nth-child(1) .fw-medium { max-width: 180px; }
            .card .table tbody td:nth-child(2) { max-width: 160px; }
            .card .table thead th,
            .card .table tbody td { padding: 0.45rem 0.5rem; }
            .action-buttons { min-width: 110px; }
        }

        /* <= 768px: further tighten paddings and ensure action buttons usable */
        @media (max-width: 768px) {
            .card .table tbody td:nth-child(1) .fw-medium { max-width: 160px; }
            .card .table tbody td:nth-child(2) { max-width: 140px; }
            .card .table thead th,
            .card .table tbody td { padding: 0.4rem 0.45rem; }
            .action-buttons { min-width: 100px; }
            .action-buttons .btn { min-height: 32px; padding: 0.25rem 0.4rem; }
        }

        /* <= 576px: compact mode while keeping all columns visible with horizontal scroll */
        @media (max-width: 576px) {
            .card .table tbody td:nth-child(1) .fw-medium { max-width: 140px; }
            .card .table tbody td:nth-child(2) { max-width: 120px; }
            .card .table thead th,
            .card .table tbody td { padding: 0.35rem 0.4rem; font-size: 0.8rem; }
            .badge { font-size: 0.7rem; padding: 0.15rem 0.35rem; }
            .action-buttons { min-width: 90px; }
        }

        /* <= 400px: ultra compact, still all columns visible with scroll */
        @media (max-width: 400px) {
            .card .table tbody td:nth-child(1) .fw-medium { max-width: 120px; }
            .card .table tbody td:nth-child(2) { max-width: 100px; }
            .card .table thead th,
            .card .table tbody td { padding: 0.3rem 0.35rem; font-size: 0.75rem; }
            .badge { font-size: 0.65rem; padding: 0.12rem 0.3rem; }
            .action-buttons { min-width: 85px; }
        }

        /* <= 320px: extreme compact - switch to card layout */
        @media (max-width: 320px) {
            /* Hide table and show card layout */
            .table-responsive {
                display: none !important;
            }
            
            .mobile-card-layout {
                display: block !important;
            }
            
            .mobile-boleto-card {
                background: white;
                border: 1px solid var(--border-color);
                border-radius: 0.375rem;
                margin-bottom: 0.75rem;
                padding: 0.75rem;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
            
            .mobile-card-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 0.5rem;
                padding-bottom: 0.5rem;
                border-bottom: 1px solid var(--border-color);
            }
            
            .mobile-card-client {
                font-weight: 600;
                font-size: 0.8rem;
                color: var(--dark-color);
                max-width: 60%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            
            .mobile-card-status {
                font-size: 0.65rem !important;
                padding: 0.125rem 0.375rem !important;
                border-radius: 0.25rem;
            }
            
            .mobile-card-body {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0.375rem;
                margin-bottom: 0.5rem;
            }
            
            .mobile-card-item {
                display: flex;
                flex-direction: column;
            }
            
            .mobile-card-label {
                font-size: 0.65rem;
                color: var(--text-muted);
                margin-bottom: 0.125rem;
                text-transform: uppercase;
                font-weight: 500;
            }
            
            .mobile-card-value {
                font-size: 0.75rem;
                color: var(--dark-color);
                font-weight: 500;
            }
            
            .mobile-card-actions {
                display: flex;
                gap: 0.25rem;
                margin-top: 0.5rem;
                padding-top: 0.5rem;
                border-top: 1px solid var(--border-color);
            }
            
            .mobile-card-actions .btn {
                flex: 1;
                font-size: 0.65rem;
                padding: 0.25rem 0.375rem;
                min-height: 32px;
                border-radius: 0.25rem;
            }
            
            .mobile-card-actions .btn i {
                font-size: 0.7rem;
            }
            
            /* Empty state for mobile */
            .mobile-empty-state {
                text-align: center;
                padding: 2rem 1rem;
                color: var(--text-muted);
            }
            
            .mobile-empty-state i {
                font-size: 2rem;
                margin-bottom: 0.75rem;
                opacity: 0.5;
            }
            
            .mobile-empty-state p {
                font-size: 0.8rem;
                margin: 0;
            }
        }
    </style>
</head>
<body>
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
                        <a class="nav-link active" href="index.php" role="menuitem" aria-current="page">
                            <i class="fas fa-list me-1" aria-hidden="true"></i> Listagem
                        </a>
                    </li>
                    <li class="nav-item" role="none">
                        <a class="nav-link" href="cadastro.php" role="menuitem">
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
                        <div class="page-header">
                            <h1 id="main-heading"><i class="fas fa-file-invoice-dollar me-2" aria-hidden="true"></i>Gerenciamento de Boletos</h1>
                            <p class="text-muted">Visualize e gerencie todos os boletos cadastrados</p>
                        </div>
                    <p>Total de <?= $total_registros ?> registro(s) encontrado(s)</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="cadastro.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Novo Boleto
                    </a>
                </div>
            </div>
        </div>

        <div class="main-content p-4">
            <!-- Filtros -->
            <div class="filter-section fade-in-up">
                <h5>
                    <i class="fas fa-filter me-2 text-muted"></i>
                    Filtros
                </h5>
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3" role="search" aria-label="Filtros de busca">
                            <div class="col-md-3">
                                <label for="cliente" class="form-label">Cliente</label>
                                <input type="text" class="form-control" id="cliente" name="cliente" 
                                       value="<?= htmlspecialchars($filter_cliente) ?>" placeholder="Nome do cliente"
                                       aria-describedby="cliente-help">
                                <div id="cliente-help" class="form-text visually-hidden">Digite o nome do cliente para filtrar</div>
                            </div>
                            <div class="col-md-3">
                                <label for="consultor" class="form-label">Consultor</label>
                                <input type="text" class="form-control" id="consultor" name="consultor" 
                                       value="<?= htmlspecialchars($filter_consultor) ?>" placeholder="Nome do consultor"
                                       aria-describedby="consultor-help">
                                <div id="consultor-help" class="form-text visually-hidden">Digite o nome do consultor para filtrar</div>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status" aria-describedby="status-help">
                                    <option value="">Todos</option>
                                    <option value="Pendente" <?= $filter_status === 'Pendente' ? 'selected' : '' ?>>Pendente</option>
                                    <option value="Pago" <?= $filter_status === 'Pago' ? 'selected' : '' ?>>Pago</option>
                                </select>
                                <div id="status-help" class="form-text visually-hidden">Selecione o status para filtrar</div>
                            </div>
                            <div class="col-md-2">
                                <label for="per_page" class="form-label">Por página</label>
                                <select class="form-select" id="per_page" name="per_page" aria-describedby="per-page-help">
                                    <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10</option>
                                    <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25</option>
                                    <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50</option>
                                    <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100</option>
                                </select>
                                <div id="per-page-help" class="form-text visually-hidden">Número de registros por página</div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary" aria-describedby="filter-help">
                                        <i class="fas fa-search me-1" aria-hidden="true"></i> Filtrar
                                    </button>
                                    <div id="filter-help" class="form-text visually-hidden">Aplicar filtros à listagem</div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Unified Loading Screen -->
            <div id="loadingScreen" class="loading-screen">
                <div class="loading-content">
                    <div class="loading-logo">
                        <i class="fas fa-receipt"></i>
                        <span>BillFlow Pro</span>
                    </div>
                    <div class="loading-spinner"></div>
                    <div class="loading-message" id="loadingMessage">Carregando...</div>
                </div>
            </div>

            <!-- Tabela de Boletos -->
            <div class="card fade-in-up">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-table text-muted"></i>
                        Lista de Boletos
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" role="region" aria-labelledby="main-heading" tabindex="0">
                        <table class="table table-striped table-hover" role="table" aria-label="Lista de boletos">
                            <thead class="table-dark">
                                <tr role="row">
                                    <th scope="col" role="columnheader">Cliente</th>
                                    <th scope="col" role="columnheader" class="d-none d-sm-table-cell">Consultor</th>
                                    <th scope="col" role="columnheader">Valor</th>
                                    <th scope="col" role="columnheader" class="d-none d-md-table-cell">Taxa</th>
                                    <th scope="col" role="columnheader" class="d-none d-lg-table-cell">Comissão</th>
                                    <th scope="col" role="columnheader" class="d-none d-md-table-cell">Ativação</th>
                                    <th scope="col" role="columnheader">Vencimento</th>
                                    <th scope="col" role="columnheader">Status</th>
                                    <th scope="col" role="columnheader">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($boletos)): ?>
                                <tr role="row">
                                    <td colspan="9" class="text-center text-muted py-4 empty-state" role="cell">
                                        <i class="fas fa-inbox fa-2x mb-2" aria-hidden="true"></i>
                                        <p class="mb-0">Nenhum boleto encontrado</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($boletos as $index => $boleto): ?>
                                    <tr role="row" aria-rowindex="<?= $index + 2 ?>">
                                        <td role="cell">
                                            <div class="fw-medium"><?= htmlspecialchars($boleto['nome_cliente']) ?></div>
                                            <small class="text-muted d-sm-none">
                                                <?= htmlspecialchars($boleto['nome_consultor']) ?>
                                            </small>
                                        </td>
                                        <td role="cell" class="d-none d-sm-table-cell"><?= htmlspecialchars($boleto['nome_consultor']) ?></td>
                                        <td role="cell">
                                            <div class="fw-medium"><?= formatMoney($boleto['valor_boleto']) ?></div>
                                            <small class="text-muted d-md-none">
                                                Taxa: <?= formatMoney($boleto['taxa_empresa']) ?>
                                            </small>
                                            <small class="text-muted d-lg-none d-md-block">
                                                Com: <?= formatMoney($boleto['comissao_consultor']) ?>
                                            </small>
                                        </td>
                                        <td role="cell" class="d-none d-md-table-cell"><?= formatMoney($boleto['taxa_empresa']) ?></td>
                                        <td role="cell" class="d-none d-lg-table-cell"><?= formatMoney($boleto['comissao_consultor']) ?></td>
                                        <td role="cell" class="d-none d-md-table-cell"><?= formatDate($boleto['data_ativacao']) ?></td>
                                        <td role="cell">
                                            <div><?= formatDate($boleto['data_vencimento']) ?></div>
                                            <small class="text-muted d-md-none">
                                                Ativ: <?= formatDate($boleto['data_ativacao']) ?>
                                            </small>
                                        </td>
                                        <td role="cell">
                                            <span class="badge bg-<?= $boleto['status'] === 'Pago' ? 'success' : 'warning' ?>" 
                                                  aria-label="Status: <?= $boleto['status'] ?>">
                                                <?= $boleto['status'] ?>
                                            </span>
                                        </td>
                                        <td role="cell">
                                            <div class="action-buttons d-flex flex-column flex-sm-row gap-1" role="group" aria-label="Ações para boleto <?= $boleto['id'] ?>">
                                                <button type="button" class="btn btn-outline-primary btn-sm" 
                                                        onclick="editarBoleto(<?= $boleto['id'] ?>)" 
                                                        aria-label="Editar boleto de <?= htmlspecialchars($boleto['nome_cliente']) ?>">
                                                    <i class="fas fa-edit" aria-hidden="true"></i>
                                                    <span class="d-none d-md-inline ms-1">Editar</span>
                                                </button>
                                                <button type="button" class="btn btn-outline-<?= $boleto['status'] === 'Pago' ? 'warning' : 'success' ?> btn-sm" 
                                                        onclick="toggleStatus(<?= $boleto['id'] ?>, '<?= $boleto['status'] ?>')" 
                                                        aria-label="Alterar status para <?= $boleto['status'] === 'Pago' ? 'Pendente' : 'Pago' ?>">
                                                    <i class="fas fa-<?= $boleto['status'] === 'Pago' ? 'clock' : 'check' ?>" aria-hidden="true"></i>
                                                    <span class="d-none d-md-inline ms-1"><?= $boleto['status'] === 'Pago' ? 'Pendente' : 'Pago' ?></span>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" 
                                                        onclick="deletarBoleto(<?= $boleto['id'] ?>)" 
                                                        aria-label="Excluir boleto de <?= htmlspecialchars($boleto['nome_cliente']) ?>">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                    <span class="d-none d-md-inline ms-1">Excluir</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Mobile Card Layout (320px and below) -->
                    <div class="mobile-card-layout">
                        <?php if (empty($boletos)): ?>
                            <div class="mobile-empty-state">
                                <i class="fas fa-inbox" aria-hidden="true"></i>
                                <p>Nenhum boleto encontrado</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($boletos as $boleto): ?>
                                <div class="mobile-boleto-card">
                                    <div class="mobile-card-header">
                                        <div class="mobile-card-client" title="<?= htmlspecialchars($boleto['nome_cliente']) ?>">
                                            <?= htmlspecialchars($boleto['nome_cliente']) ?>
                                        </div>
                                        <span class="badge bg-<?= $boleto['status'] === 'Pago' ? 'success' : 'warning' ?> mobile-card-status">
                                            <?= $boleto['status'] ?>
                                        </span>
                                    </div>
                                    
                                    <div class="mobile-card-body">
                                        <div class="mobile-card-item">
                                            <div class="mobile-card-label">Valor</div>
                                            <div class="mobile-card-value">R$ <?= number_format($boleto['valor_boleto'], 2, ',', '.') ?></div>
                                        </div>
                                        <div class="mobile-card-item">
                                            <div class="mobile-card-label">Consultor</div>
                                            <div class="mobile-card-value" title="<?= htmlspecialchars($boleto['nome_consultor']) ?>">
                                                <?= htmlspecialchars(strlen($boleto['nome_consultor']) > 12 ? substr($boleto['nome_consultor'], 0, 12) . '...' : $boleto['nome_consultor']) ?>
                                            </div>
                                        </div>
                                        <div class="mobile-card-item">
                                            <div class="mobile-card-label">Vencimento</div>
                                            <div class="mobile-card-value"><?= date('d/m/Y', strtotime($boleto['data_vencimento'])) ?></div>
                                        </div>
                                        <div class="mobile-card-item">
                                            <div class="mobile-card-label">Taxa</div>
                                            <div class="mobile-card-value">R$ <?= number_format($boleto['taxa_empresa'], 2, ',', '.') ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="mobile-card-actions">
                                        <button type="button" class="btn btn-outline-primary btn-sm" 
                                                onclick="editarBoleto(<?= $boleto['id'] ?>)" 
                                                aria-label="Editar boleto de <?= htmlspecialchars($boleto['nome_cliente']) ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-<?= $boleto['status'] === 'Pago' ? 'warning' : 'success' ?> btn-sm" 
                                                onclick="toggleStatus(<?= $boleto['id'] ?>, '<?= $boleto['status'] ?>')" 
                                                aria-label="Alterar status para <?= $boleto['status'] === 'Pago' ? 'Pendente' : 'Pago' ?>">
                                            <i class="fas fa-<?= $boleto['status'] === 'Pago' ? 'clock' : 'check' ?>"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" 
                                                onclick="deletarBoleto(<?= $boleto['id'] ?>)" 
                                                aria-label="Excluir boleto de <?= htmlspecialchars($boleto['nome_cliente']) ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Paginação -->
            <?php if ($total_paginas > 1): ?>
                <nav class="mt-4 fade-in-up">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagina > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?pagina=<?= $pagina - 1 ?><?= !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['pagina' => ''])) : '' ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                            <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                                <a class="page-link" href="?pagina=<?= $i ?><?= !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['pagina' => ''])) : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($pagina < $total_paginas): ?>
                            <li class="page-item">
                                <a class="page-link" href="?pagina=<?= $pagina + 1 ?><?= !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['pagina' => ''])) : '' ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de Edição -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Boleto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="editForm"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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

        // Initialize unified loading screen
        const loadingScreen = new UnifiedLoadingScreen();
        
        // Show loading on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadingScreen.show('Carregando listagem...');
            
            setTimeout(() => {
                loadingScreen.hide();
            }, 800);
        });

        // Função para editar boleto
        function editarBoleto(id) {
            loadingScreen.show('Carregando dados do boleto...');

            fetch(`get_boleto.php?id=${id}`)
                .then(response => {
                    loadingScreen.hide();
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        document.getElementById('editForm').innerHTML = generateEditForm(data.boleto);
                        new bootstrap.Modal(document.getElementById('editModal')).show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro',
                            text: 'Erro ao carregar dados do boleto',
                            confirmButtonColor: '#ef4444'
                        });
                    }
                })
                .catch(error => {
                    loadingScreen.hide();
                    console.error('Erro:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro',
                        text: 'Erro ao carregar dados do boleto',
                        confirmButtonColor: '#ef4444'
                    });
                });
        }

        // Função para gerar formulário de edição
        function generateEditForm(boleto) {
            return `
                <form id="formEditBoleto" onsubmit="saveBoleto(event)">
                    <input type="hidden" name="id" value="${boleto.id}">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fas fa-user me-1"></i>
                                Cliente
                            </label>
                            <input type="text" class="form-control" name="nome_cliente" value="${boleto.nome_cliente}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fas fa-user-tie me-1"></i>
                                Consultor
                            </label>
                            <input type="text" class="form-control" name="nome_consultor" value="${boleto.nome_consultor}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fas fa-money-bill-wave me-1"></i>
                                Valor do Boleto
                            </label>
                            <input type="number" class="form-control" name="valor_boleto" value="${boleto.valor_boleto}" step="0.01" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fas fa-flag me-1"></i>
                                Status
                            </label>
                            <select class="form-select" name="status" required>
                                <option value="Pendente" ${boleto.status === 'Pendente' ? 'selected' : ''}>Pendente</option>
                                <option value="Pago" ${boleto.status === 'Pago' ? 'selected' : ''}>Pago</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fas fa-calendar-alt me-1"></i>
                                Data de Ativação
                            </label>
                            <input type="date" class="form-control" name="data_ativacao" value="${boleto.data_ativacao}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fas fa-calendar-alt me-1"></i>
                                Data de Vencimento
                            </label>
                            <input type="date" class="form-control" name="data_vencimento" value="${boleto.data_vencimento}" required>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>
                            Salvar Alterações
                        </button>
                    </div>
                </form>
            `;
        }

        // Função para salvar boleto editado
        function saveBoleto(event) {
            event.preventDefault();
            const formData = new FormData(event.target);

            loadingScreen.show('Salvando alterações...');

            fetch('salvar.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                loadingScreen.hide();
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
                    Toast.fire({
                        icon: 'success',
                        title: 'Boleto atualizado com sucesso!'
                    });
                    setTimeout(() => location.reload(), 1000);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro',
                        text: data.message,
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
        }

        // Função para alterar status
        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus === 'Pago' ? 'Pendente' : 'Pago';
            const statusIcon = newStatus === 'Pago' ? 'success' : 'warning';
            const statusColor = newStatus === 'Pago' ? '#28a745' : '#ffc107';
            
            Swal.fire({
                title: 'Alterar Status',
                text: `Deseja alterar o status para "${newStatus}"?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: statusColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Sim, alterar para ${newStatus}`,
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Alterando...',
                        text: 'Aguarde enquanto alteramos o status',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    fetch('toggle_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({id: id, status: newStatus})
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        Swal.close();
                        if (data.success) {
                            Toast.fire({
                                icon: statusIcon,
                                title: `Status alterado para ${newStatus}!`
                            });
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erro ao Alterar Status',
                                text: data.message || 'Erro desconhecido ao alterar status',
                                confirmButtonColor: '#ef4444'
                            });
                        }
                    })
                    .catch(error => {
                        Swal.close();
                        console.error('Erro:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro de Conexão',
                            text: 'Não foi possível conectar ao servidor. Tente novamente.',
                            confirmButtonColor: '#ef4444'
                        });
                    });
                }
            });
        }

        // Função para excluir boleto
        function deletarBoleto(id) {
            Swal.fire({
                title: 'Excluir Boleto',
                text: 'Esta ação não pode ser desfeita!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, excluir!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Excluindo...',
                        text: 'Aguarde enquanto excluímos o boleto',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    fetch('delete.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({id: id})
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        Swal.close();
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Excluído!',
                                text: 'Boleto excluído com sucesso',
                                confirmButtonColor: '#10b981',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erro ao Excluir',
                                text: data.message || 'Erro desconhecido ao excluir boleto',
                                confirmButtonColor: '#ef4444'
                            });
                        }
                    })
                    .catch(error => {
                        Swal.close();
                        console.error('Erro:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro de Conexão',
                            text: 'Não foi possível conectar ao servidor. Tente novamente.',
                            confirmButtonColor: '#ef4444'
                        });
                    });
                }
            });
        }

        // Adicionar loading states para botões de ação
        function addLoadingToButtons() {
            // Adicionar loading aos botões de exportar
            const exportButtons = document.querySelectorAll('.btn[onclick*="export"]');
            exportButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Exportando...';
                    this.disabled = true;
                    this.setAttribute('aria-busy', 'true');
                    
                    // Restaurar após 3 segundos (tempo estimado para export)
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                        this.removeAttribute('aria-busy');
                    }, 3000);
                });
            });
            
            // Adicionar feedback visual para filtros
            const filterForm = document.querySelector('form[method="GET"]');
            if (filterForm) {
                filterForm.addEventListener('submit', function() {
                    loadingScreen.show('Filtrando resultados...');
                });
            }
        }

        // Configurar navegação por teclado
        function setupKeyboardNavigation() {
            // Navegação por teclado na tabela
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach((row, index) => {
                row.setAttribute('tabindex', '0');
                row.addEventListener('keydown', function(e) {
                    switch(e.key) {
                        case 'ArrowDown':
                            e.preventDefault();
                            const nextRow = tableRows[index + 1];
                            if (nextRow) nextRow.focus();
                            break;
                        case 'ArrowUp':
                            e.preventDefault();
                            const prevRow = tableRows[index - 1];
                            if (prevRow) prevRow.focus();
                            break;
                        case 'Enter':
                        case ' ':
                            e.preventDefault();
                            const editButton = this.querySelector('.btn-outline-primary');
                            if (editButton) editButton.click();
                            break;
                    }
                });
            });

            // Atalhos de teclado globais
            document.addEventListener('keydown', function(e) {
                // Alt + F para focar no filtro de cliente
                if (e.altKey && e.key === 'f') {
                    e.preventDefault();
                    document.getElementById('cliente').focus();
                }
                // Alt + N para ir para cadastro
                if (e.altKey && e.key === 'n') {
                    e.preventDefault();
                    window.location.href = 'cadastro.php';
                }
                // Alt + D para ir para dashboard
                if (e.altKey && e.key === 'd') {
                    e.preventDefault();
                    window.location.href = 'dashboard.php';
                }
            });
        }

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
            
            // Configurar loading states
            addLoadingToButtons();
            
            // Configurar navegação por teclado
            setupKeyboardNavigation();
            
            // Anunciar atalhos de teclado para leitores de tela
            const skipLink = document.createElement('a');
            skipLink.href = '#main-heading';
            skipLink.textContent = 'Pular para conteúdo principal';
            skipLink.className = 'visually-hidden-focusable position-absolute top-0 start-0 bg-primary text-white p-2 text-decoration-none';
            skipLink.style.zIndex = '9999';
            document.body.insertBefore(skipLink, document.body.firstChild);
            
            // Adicionar informações de atalhos
            const keyboardHelp = document.createElement('div');
            keyboardHelp.className = 'visually-hidden';
            keyboardHelp.innerHTML = `
                <p>Atalhos de teclado disponíveis:</p>
                <ul>
                    <li>Alt + F: Focar no campo de filtro de cliente</li>
                    <li>Alt + N: Ir para página de cadastro</li>
                    <li>Alt + D: Ir para dashboard</li>
                    <li>Setas para cima/baixo: Navegar pela tabela</li>
                    <li>Enter ou Espaço: Editar item selecionado</li>
                </ul>
            `;
            document.body.appendChild(keyboardHelp);
            <?php if (isset($_SESSION['success_message'])): ?>
                Toast.fire({
                    icon: 'success',
                    title: '<?= addslashes($_SESSION['success_message']) ?>'
                });
                // Anunciar para leitores de tela
                const successAnnouncement = document.createElement('div');
                successAnnouncement.setAttribute('aria-live', 'polite');
                successAnnouncement.setAttribute('aria-atomic', 'true');
                successAnnouncement.className = 'visually-hidden';
                successAnnouncement.textContent = '<?= addslashes($_SESSION['success_message']) ?>';
                document.body.appendChild(successAnnouncement);
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Erro',
                    text: '<?= addslashes($_SESSION['error_message']) ?>',
                    confirmButtonColor: '#ef4444'
                });
                // Anunciar para leitores de tela
                const errorAnnouncement = document.createElement('div');
                errorAnnouncement.setAttribute('aria-live', 'assertive');
                errorAnnouncement.setAttribute('aria-atomic', 'true');
                errorAnnouncement.className = 'visually-hidden';
                errorAnnouncement.textContent = 'Erro: <?= addslashes($_SESSION['error_message']) ?>';
                document.body.appendChild(errorAnnouncement);
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>
