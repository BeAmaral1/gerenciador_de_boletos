<?php
require_once 'config.php';

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro.php');
    exit;
}

// Função para sanitizar e validar dados
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function validateDate($date) {
    if (empty($date)) return false;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function validateName($name) {
    // Nome deve ter entre 2 e 100 caracteres e apenas letras, espaços e acentos
    return preg_match('/^[\p{L}\s]{2,100}$/u', $name);
}

function validateMoney($value) {
    // Valor deve ser numérico positivo com até 2 casas decimais
    return is_numeric($value) && $value > 0 && $value <= 999999.99;
}

function validateDateRange($start_date, $end_date) {
    if (!validateDate($start_date) || !validateDate($end_date)) {
        return false;
    }
    
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $today = new DateTime();
    
    // Data de ativação não pode ser muito no passado (mais de 1 ano)
    $oneYearAgo = clone $today;
    $oneYearAgo->sub(new DateInterval('P1Y'));
    
    // Data de vencimento não pode ser muito no futuro (mais de 5 anos)
    $fiveYearsFromNow = clone $today;
    $fiveYearsFromNow->add(new DateInterval('P5Y'));
    
    return $start >= $oneYearAgo && 
           $end <= $fiveYearsFromNow && 
           $start <= $end;
}

// Inicializar variáveis de resposta
$response = [
    'success' => false,
    'message' => '',
    'redirect' => ''
];

try {
    // Validar e sanitizar dados de entrada
    $nome_cliente = sanitizeInput($_POST['nome_cliente'] ?? '');
    $nome_consultor = sanitizeInput($_POST['nome_consultor'] ?? '');
    $valor_boleto = floatval($_POST['valor_boleto'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? 'Pendente');
    $data_ativacao = sanitizeInput($_POST['data_ativacao'] ?? '');
    $data_vencimento = sanitizeInput($_POST['data_vencimento'] ?? '');

    // Validações aprimoradas
    $errors = [];

    // Validação do nome do cliente
    if (empty($nome_cliente)) {
        $errors[] = "Nome do cliente é obrigatório";
    } elseif (!validateName($nome_cliente)) {
        $errors[] = "Nome do cliente deve conter apenas letras e espaços, entre 2 e 100 caracteres";
    }

    // Validação do nome do consultor
    if (empty($nome_consultor)) {
        $errors[] = "Nome do consultor é obrigatório";
    } elseif (!validateName($nome_consultor)) {
        $errors[] = "Nome do consultor deve conter apenas letras e espaços, entre 2 e 100 caracteres";
    }

    // Validação do valor do boleto
    if (!validateMoney($valor_boleto)) {
        $errors[] = "Valor do boleto deve ser um número positivo até R$ 999.999,99";
    }

    // Validação do status
    if (!in_array($status, ['Pendente', 'Pago'])) {
        $errors[] = "Status deve ser 'Pendente' ou 'Pago'";
    }

    // Validação das datas
    if (!validateDate($data_ativacao)) {
        $errors[] = "Data de ativação deve estar no formato válido (AAAA-MM-DD)";
    }

    if (!validateDate($data_vencimento)) {
        $errors[] = "Data de vencimento deve estar no formato válido (AAAA-MM-DD)";
    }

    // Validação do intervalo de datas
    if (validateDate($data_ativacao) && validateDate($data_vencimento)) {
        if (!validateDateRange($data_ativacao, $data_vencimento)) {
            $errors[] = "Datas inválidas: verifique se a ativação não é anterior a 1 ano e o vencimento não é posterior a 5 anos";
        }
    }

    // Verificação adicional de segurança contra duplicatas (opcional)
    if (empty($errors) && $id === 0) {
        $db_check = getDB();
        $check_sql = "SELECT COUNT(*) FROM boletos WHERE nome_cliente = :cliente AND nome_consultor = :consultor AND valor_boleto = :valor AND data_ativacao = :ativacao";
        $check_stmt = $db_check->prepare($check_sql);
        $check_stmt->execute([
            ':cliente' => $nome_cliente,
            ':consultor' => $nome_consultor, 
            ':valor' => $valor_boleto,
            ':ativacao' => $data_ativacao
        ]);
        
        if ($check_stmt->fetchColumn() > 0) {
            $errors[] = "Já existe um boleto idêntico cadastrado para este cliente";
        }
    }

    // Se houver erros, retornar
    if (!empty($errors)) {
        throw new Exception(implode(', ', $errors));
    }

    // Calcular taxa e comissão automaticamente
    $taxa_empresa = calculateTaxa($valor_boleto);
    $comissao_consultor = calculateComissao($taxa_empresa);

    // Conectar ao banco
    $db = getDB();

    // Verificar se é edição ou novo cadastro
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if ($id > 0) {
        // Atualizar registro existente
        $sql = "UPDATE boletos SET 
                nome_cliente = :nome_cliente,
                nome_consultor = :nome_consultor,
                valor_boleto = :valor_boleto,
                taxa_empresa = :taxa_empresa,
                comissao_consultor = :comissao_consultor,
                data_ativacao = :data_ativacao,
                data_vencimento = :data_vencimento,
                status = :status
                WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $action = 'atualizado';
    } else {
        // Inserir novo registro
        $sql = "INSERT INTO boletos (
                nome_cliente, nome_consultor, valor_boleto, taxa_empresa, 
                comissao_consultor, data_ativacao, data_vencimento, status
                ) VALUES (
                :nome_cliente, :nome_consultor, :valor_boleto, :taxa_empresa,
                :comissao_consultor, :data_ativacao, :data_vencimento, :status
                )";

        $stmt = $db->prepare($sql);
        $action = 'cadastrado';
    }

    // Bind dos parâmetros com tipos apropriados
    $stmt->bindParam(':nome_cliente', $nome_cliente, PDO::PARAM_STR);
    $stmt->bindParam(':nome_consultor', $nome_consultor, PDO::PARAM_STR);
    $stmt->bindValue(':valor_boleto', $valor_boleto, PDO::PARAM_STR);
    $stmt->bindValue(':taxa_empresa', $taxa_empresa, PDO::PARAM_STR);
    $stmt->bindValue(':comissao_consultor', $comissao_consultor, PDO::PARAM_STR);
    $stmt->bindParam(':data_ativacao', $data_ativacao, PDO::PARAM_STR);
    $stmt->bindParam(':data_vencimento', $data_vencimento, PDO::PARAM_STR);
    $stmt->bindParam(':status', $status, PDO::PARAM_STR);
    
    // Log da operação para auditoria
    error_log(sprintf(
        "Boleto %s: Cliente=%s, Consultor=%s, Valor=%.2f, Status=%s",
        $action,
        $nome_cliente,
        $nome_consultor,
        $valor_boleto,
        $status
    ));

    // Executar query
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = "Boleto {$action} com sucesso!";
        $response['redirect'] = 'index.php';
        
        // Se for novo cadastro, pegar o ID gerado
        if ($id === 0) {
            $response['new_id'] = $db->lastInsertId();
        }
    } else {
        throw new Exception("Erro ao salvar no banco de dados");
    }

} catch (PDOException $e) {
    $response['success'] = false;
    $response['message'] = "Erro no banco de dados. Tente novamente.";
    error_log("Erro PDO ao salvar boleto: " . $e->getMessage());
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    error_log("Erro ao salvar boleto: " . $e->getMessage());
}

// Se for uma requisição AJAX, retornar JSON
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Redirecionamento tradicional com mensagem na sessão
session_start();
if ($response['success']) {
    $_SESSION['success_message'] = $response['message'];
    header('Location: ' . $response['redirect']);
} else {
    $_SESSION['error_message'] = $response['message'];
    header('Location: cadastro.php');
}
exit;
?>
