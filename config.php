<?php
/**
 * Configuração de conexão com PostgreSQL
 * Sistema de Gerenciamento de Boletos
 */

// Configurações do banco de dados
$host = 'localhost';
$dbname = 'gerenciador_boletos';
$username = 'postgres';
$password = 'sua_senha';

// Modo de teste (defina como true para usar dados mock)
define('MOCK_MODE', false); // Altere para true para testar sem banco

function getDB() {
    global $host, $dbname, $username, $password;
    
    if (MOCK_MODE) {
        // Retorna null em modo mock - será tratado pelas funções mock
        return null;
    }
    
    try {
        $dsn = "pgsql:host=$host;dbname=$dbname;charset=utf8";
        $pdo = new PDO($dsn, $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Erro na conexão com o banco de dados: " . $e->getMessage());
    }
}

// Função para gerar dados mock
function getMockBoletos() {
    return [
        [
            'id' => 1,
            'nome_cliente' => 'João Silva',
            'nome_consultor' => 'Maria Santos',
            'valor_boleto' => 1000.00,
            'taxa_empresa' => 150.00,
            'comissao_consultor' => 45.00,
            'data_ativacao' => '2024-01-15',
            'data_vencimento' => '2024-02-15',
            'status' => 'Pendente'
        ],
        [
            'id' => 2,
            'nome_cliente' => 'Ana Costa',
            'nome_consultor' => 'Carlos Oliveira',
            'valor_boleto' => 2500.00,
            'taxa_empresa' => 375.00,
            'comissao_consultor' => 112.50,
            'data_ativacao' => '2024-01-20',
            'data_vencimento' => '2024-02-20',
            'status' => 'Pago'
        ],
        [
            'id' => 3,
            'nome_cliente' => 'Pedro Almeida',
            'nome_consultor' => 'Maria Santos',
            'valor_boleto' => 750.00,
            'taxa_empresa' => 112.50,
            'comissao_consultor' => 33.75,
            'data_ativacao' => '2024-02-01',
            'data_vencimento' => '2024-03-01',
            'status' => 'Pendente'
        ],
        [
            'id' => 4,
            'nome_cliente' => 'Lucia Ferreira',
            'nome_consultor' => 'Roberto Lima',
            'valor_boleto' => 3200.00,
            'taxa_empresa' => 480.00,
            'comissao_consultor' => 144.00,
            'data_ativacao' => '2024-02-10',
            'data_vencimento' => '2024-03-10',
            'status' => 'Pago'
        ],
        [
            'id' => 5,
            'nome_cliente' => 'Marcos Souza',
            'nome_consultor' => 'Carlos Oliveira',
            'valor_boleto' => 1800.00,
            'taxa_empresa' => 270.00,
            'comissao_consultor' => 81.00,
            'data_ativacao' => '2024-02-15',
            'data_vencimento' => '2024-03-15',
            'status' => 'Pendente'
        ],
        [
            'id' => 6,
            'nome_cliente' => 'Fernanda Rocha',
            'nome_consultor' => 'Maria Santos',
            'valor_boleto' => 950.00,
            'taxa_empresa' => 142.50,
            'comissao_consultor' => 42.75,
            'data_ativacao' => '2024-03-01',
            'data_vencimento' => '2024-04-01',
            'status' => 'Pendente'
        ]
    ];
}

// Função para simular consultas do dashboard em modo mock
function getMockDashboardStats() {
    $boletos = getMockBoletos();
    
    $stats = [
        'total_boletos' => count($boletos),
        'total_valor' => array_sum(array_column($boletos, 'valor_boleto')),
        'total_taxa' => array_sum(array_column($boletos, 'taxa_empresa')),
        'total_comissao' => array_sum(array_column($boletos, 'comissao_consultor')),
        'status' => [],
        'vencendo' => 0
    ];
    
    // Contar por status
    foreach ($boletos as $boleto) {
        $status = $boleto['status'];
        $stats['status'][$status] = ($stats['status'][$status] ?? 0) + 1;
        
        // Verificar vencimentos próximos (próximos 30 dias)
        $vencimento = new DateTime($boleto['data_vencimento']);
        $hoje = new DateTime();
        $diff = $hoje->diff($vencimento)->days;
        
        if ($boleto['status'] === 'Pendente' && $diff <= 30 && $vencimento >= $hoje) {
            $stats['vencendo']++;
        }
    }
    
    return $stats;
}

// Função para dados mock de consultores
function getMockConsultoresData() {
    $boletos = getMockBoletos();
    $consultores = [];
    
    foreach ($boletos as $boleto) {
        $nome = $boleto['nome_consultor'];
        if (!isset($consultores[$nome])) {
            $consultores[$nome] = [
                'nome_consultor' => $nome,
                'count' => 0,
                'total_valor' => 0,
                'total_comissao' => 0
            ];
        }
        
        $consultores[$nome]['count']++;
        $consultores[$nome]['total_valor'] += $boleto['valor_boleto'];
        $consultores[$nome]['total_comissao'] += $boleto['comissao_consultor'];
    }
    
    // Ordenar por comissão
    uasort($consultores, function($a, $b) {
        return $b['total_comissao'] <=> $a['total_comissao'];
    });
    
    return array_values($consultores);
}

// Função para dados mock mensais
function getMockMensalData() {
    return [
        ['mes' => '2024-01', 'count' => 2, 'total_valor' => 3500.00],
        ['mes' => '2024-02', 'count' => 3, 'total_valor' => 6750.00],
        ['mes' => '2024-03', 'count' => 1, 'total_valor' => 950.00]
    ];
}

// Função para top clientes mock
function getMockTopClientes() {
    $boletos = getMockBoletos();
    $clientes = [];
    
    foreach ($boletos as $boleto) {
        $nome = $boleto['nome_cliente'];
        if (!isset($clientes[$nome])) {
            $clientes[$nome] = [
                'nome_cliente' => $nome,
                'count' => 0,
                'total_valor' => 0
            ];
        }
        
        $clientes[$nome]['count']++;
        $clientes[$nome]['total_valor'] += $boleto['valor_boleto'];
    }
    
    // Ordenar por valor total
    uasort($clientes, function($a, $b) {
        return $b['total_valor'] <=> $a['total_valor'];
    });
    
    return array_slice(array_values($clientes), 0, 5);
}

// Configurações da aplicação
define('TIMEZONE', 'America/Sao_Paulo');
date_default_timezone_set(TIMEZONE);

// Classe para gerenciar conexão com banco
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        global $host, $dbname, $username, $password;
        try {
            $dsn = "pgsql:host=" . $host . ";dbname=" . $dbname;
            $this->connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            die("Erro na conexão com o banco de dados: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// Funções auxiliares
function formatMoney($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function formatDate($date) {
    if ($date) {
        return date('d/m/Y', strtotime($date));
    }
    return '';
}

function formatDateForDB($date) {
    if ($date) {
        $dateObj = DateTime::createFromFormat('d/m/Y', $date);
        return $dateObj ? $dateObj->format('Y-m-d') : null;
    }
    return null;
}

function calculateTaxa($valor_boleto) {
    return $valor_boleto * 0.15; // 15% do valor do boleto
}

function calculateComissao($taxa_empresa) {
    return $taxa_empresa * 0.30; // 30% da taxa da empresa
}

// Verificar se a conexão está funcionando (apenas se não estiver em modo mock)
if (!MOCK_MODE) {
    try {
        $db = getDB();
        // Teste simples de conexão
        if ($db) {
            $stmt = $db->query("SELECT 1");
        }
    } catch (Exception $e) {
        error_log("Erro de conexão: " . $e->getMessage());
    }
}
?>
