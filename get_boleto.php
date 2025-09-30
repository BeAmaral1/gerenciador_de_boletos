<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

try {
    $db = getDB();
    $id = intval($_GET['id']);
    
    $stmt = $db->prepare("SELECT * FROM boletos WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    $boleto = $stmt->fetch();
    
    if ($boleto) {
        echo json_encode([
            'success' => true,
            'boleto' => $boleto
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Boleto não encontrado'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar boleto: ' . $e->getMessage()
    ]);
}
?>
