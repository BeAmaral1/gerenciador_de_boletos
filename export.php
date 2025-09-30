<?php
require_once 'config.php';

// Verificar tipo de exportação
$type = $_GET['type'] ?? '';
if (!in_array($type, ['excel', 'pdf'])) {
    $_SESSION['error_message'] = 'Tipo de exportação inválido.';
    header('Location: index.php');
    exit;
}

// Aplicar os mesmos filtros da listagem
$filter_cliente = isset($_GET['cliente']) ? trim($_GET['cliente']) : '';
$filter_consultor = isset($_GET['consultor']) ? trim($_GET['consultor']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

try {
    $db = getDB();
    
    // Construir query com filtros
    $where_conditions = [];
    $params = [];
    
    if (!empty($filter_cliente)) {
        $where_conditions[] = "nome_cliente ILIKE :cliente";
        $params[':cliente'] = "%{$filter_cliente}%";
    }
    
    if (!empty($filter_consultor)) {
        $where_conditions[] = "nome_consultor ILIKE :consultor";
        $params[':consultor'] = "%{$filter_consultor}%";
    }
    
    if (!empty($filter_status)) {
        $where_conditions[] = "status = :status";
        $params[':status'] = $filter_status;
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Buscar todos os registros para exportação
    $sql = "SELECT * FROM boletos {$where_clause} ORDER BY created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $boletos = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erro na exportação: " . $e->getMessage());
    $_SESSION['error_message'] = 'Erro ao buscar dados para exportação. Tente novamente.';
    header('Location: index.php');
    exit;
}

if ($type === 'excel') {
    exportExcel($boletos);
} elseif ($type === 'pdf') {
    exportPDF($boletos);
}

function exportExcel($boletos) {
    try {
        // Verificar se há dados para exportar
        if (empty($boletos)) {
            $_SESSION['error_message'] = 'Nenhum dado encontrado para exportação.';
            header('Location: index.php');
            exit;
        }
        
        // Verificar se a biblioteca PhpSpreadsheet está disponível
        if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            // Implementação alternativa usando CSV com extensão .xlsx
            exportCSVAsExcel($boletos);
            return;
        }
    
    // Implementação com PhpSpreadsheet (se disponível)
    require_once 'vendor/autoload.php';
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Cabeçalhos
    $headers = [
        'A1' => 'ID',
        'B1' => 'Cliente',
        'C1' => 'Consultor',
        'D1' => 'Valor Boleto',
        'E1' => 'Taxa Empresa',
        'F1' => 'Comissão Consultor',
        'G1' => 'Data Ativação',
        'H1' => 'Data Vencimento',
        'I1' => 'Status'
    ];
    
    foreach ($headers as $cell => $value) {
        $sheet->setCellValue($cell, $value);
    }
    
    // Dados
    $row = 2;
    foreach ($boletos as $boleto) {
        $sheet->setCellValue('A' . $row, $boleto['id']);
        $sheet->setCellValue('B' . $row, $boleto['nome_cliente']);
        $sheet->setCellValue('C' . $row, $boleto['nome_consultor']);
        $sheet->setCellValue('D' . $row, $boleto['valor_boleto']);
        $sheet->setCellValue('E' . $row, $boleto['taxa_empresa']);
        $sheet->setCellValue('F' . $row, $boleto['comissao_consultor']);
        $sheet->setCellValue('G' . $row, formatDate($boleto['data_ativacao']));
        $sheet->setCellValue('H' . $row, formatDate($boleto['data_vencimento']));
        $sheet->setCellValue('I' . $row, $boleto['status']);
        $row++;
    }
    
    // Estilizar cabeçalhos
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'startColor' => ['rgb' => '667eea']
        ]
    ];
    $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);
    
    // Auto-ajustar colunas
    foreach (range('A', 'I') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
        // Download
        $filename = 'boletos_' . date('Y-m-d_H-i-s') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        header('Expires: 0');
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
        
    } catch (Exception $e) {
        error_log("Erro na exportação Excel: " . $e->getMessage());
        $_SESSION['error_message'] = 'Erro ao gerar arquivo Excel. Tente novamente.';
        header('Location: index.php');
        exit;
    }
}

function exportCSVAsExcel($boletos) {
    try {
        // Verificar se há dados para exportar
        if (empty($boletos)) {
            $_SESSION['error_message'] = 'Nenhum dado encontrado para exportação.';
            header('Location: index.php');
            exit;
        }
        
        $filename = 'boletos_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        header('Expires: 0');
    
    // BOM para UTF-8
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // Cabeçalhos
    fputcsv($output, [
        'ID',
        'Cliente',
        'Consultor',
        'Valor Boleto',
        'Taxa Empresa',
        'Comissão Consultor',
        'Data Ativação',
        'Data Vencimento',
        'Status'
    ], ';');
    
    // Dados
    foreach ($boletos as $boleto) {
        fputcsv($output, [
            $boleto['id'],
            $boleto['nome_cliente'],
            $boleto['nome_consultor'],
            formatMoney($boleto['valor_boleto']),
            formatMoney($boleto['taxa_empresa']),
            formatMoney($boleto['comissao_consultor']),
            formatDate($boleto['data_ativacao']),
            formatDate($boleto['data_vencimento']),
            $boleto['status']
        ], ';');
    }
    
        fclose($output);
        exit;
        
    } catch (Exception $e) {
        error_log("Erro na exportação CSV: " . $e->getMessage());
        $_SESSION['error_message'] = 'Erro ao gerar arquivo CSV. Tente novamente.';
        header('Location: index.php');
        exit;
    }
}

function exportPDF($boletos) {
    try {
        // Verificar se há dados para exportar
        if (empty($boletos)) {
            $_SESSION['error_message'] = 'Nenhum dado encontrado para exportação.';
            header('Location: index.php');
            exit;
        }
        
        // Implementação simples com HTML para PDF
        $html = generatePDFHTML($boletos);
        
        // Verificar se a biblioteca Dompdf está disponível
        if (class_exists('Dompdf\Dompdf')) {
            require_once 'vendor/autoload.php';
            
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->getOptions()->setChroot(realpath('.'));
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            
            $filename = 'boletos_' . date('Y-m-d_H-i-s') . '.pdf';
            $dompdf->stream($filename, ['Attachment' => true]);
        } else {
            // Fallback: HTML simples para impressão
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            echo '<script>';
            echo 'window.onload = function() {';
            echo '    window.print();';
            echo '    setTimeout(function() { window.close(); }, 1000);';
            echo '};';
            echo '</script>';
        }
        exit;
        
    } catch (Exception $e) {
        error_log("Erro na exportação PDF: " . $e->getMessage());
        $_SESSION['error_message'] = 'Erro ao gerar arquivo PDF. Tente novamente.';
        header('Location: index.php');
        exit;
    }
}

function generatePDFHTML($boletos) {
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Relatório de Boletos</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { color: #333; margin: 0; }
            .header p { color: #666; margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #667eea; color: white; font-weight: bold; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .status-pago { color: #28a745; font-weight: bold; }
            .status-pendente { color: #ffc107; font-weight: bold; }
            .footer { margin-top: 30px; text-align: center; color: #666; font-size: 10px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Relatório de Boletos</h1>
            <p>Sistema de Gerenciamento de Boletos</p>
            <p>Gerado em: <?= date('d/m/Y H:i:s') ?></p>
            <p>Total de registros: <?= count($boletos) ?></p>
            <?php if (!empty($_GET['cliente']) || !empty($_GET['consultor']) || !empty($_GET['status'])): ?>
            <p><strong>Filtros aplicados:</strong>
                <?php if (!empty($_GET['cliente'])): ?>Cliente: <?= htmlspecialchars($_GET['cliente']) ?> <?php endif; ?>
                <?php if (!empty($_GET['consultor'])): ?>Consultor: <?= htmlspecialchars($_GET['consultor']) ?> <?php endif; ?>
                <?php if (!empty($_GET['status'])): ?>Status: <?= htmlspecialchars($_GET['status']) ?> <?php endif; ?>
            </p>
            <?php endif; ?>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Consultor</th>
                    <th>Valor</th>
                    <th>Taxa</th>
                    <th>Comissão</th>
                    <th>Ativação</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($boletos as $boleto): ?>
                <tr>
                    <td><?= $boleto['id'] ?></td>
                    <td><?= htmlspecialchars($boleto['nome_cliente']) ?></td>
                    <td><?= htmlspecialchars($boleto['nome_consultor']) ?></td>
                    <td><?= formatMoney($boleto['valor_boleto']) ?></td>
                    <td><?= formatMoney($boleto['taxa_empresa']) ?></td>
                    <td><?= formatMoney($boleto['comissao_consultor']) ?></td>
                    <td><?= formatDate($boleto['data_ativacao']) ?></td>
                    <td><?= formatDate($boleto['data_vencimento']) ?></td>
                    <td class="status-<?= strtolower($boleto['status']) ?>">
                        <?= $boleto['status'] ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Sistema de Gerenciamento de Boletos - <?= date('Y') ?></p>
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}
?>
