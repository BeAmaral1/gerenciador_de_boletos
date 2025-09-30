<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['id']) || !isset($input['status'])) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

$id = intval($input['id']);
$status = trim($input['status']);

if (!in_array($status, ['Pendente', 'Pago'])) {
    echo json_encode(['success' => false, 'message' => 'Status inválido']);
    exit;
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("UPDATE boletos SET status = :status WHERE id = :id");
    $stmt->bindParam(':status', $status, PDO::PARAM_STR);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => "Status alterado para '{$status}' com sucesso!"
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao alterar status'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro: ' . $e->getMessage()
    ]);
}
?>
