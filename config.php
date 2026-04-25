<?php
session_start();

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'orcamento_system');

// URL base do sistema
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']));

// Conexão com banco de dados
function getConnection() {
    try {
        $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->exec("set names utf8");
        return $conn;
    } catch(PDOException $e) {
        die("Erro na conexão: " . $e->getMessage());
    }
}

// Verificar se usuário está logado
function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

// Redirecionar se não estiver logado
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Função para gerar número único de orçamento
function gerarNumeroOrcamento($usuario_id) {
    $conn = getConnection();
    $ano = date('Y');
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM orcamentos WHERE usuario_id = ? AND YEAR(data_criacao) = ?");
    $stmt->execute([$usuario_id, $ano]);
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $numero = $total + 1;
    return "ORC-" . $ano . "-" . str_pad($numero, 4, '0', STR_PAD_LEFT);
}
?>