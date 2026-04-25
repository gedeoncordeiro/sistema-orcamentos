<?php
require_once 'config.php';
requireLogin();

// Verificar se o ID foi passado
if (!isset($_GET['id'])) {
    header("Location: meus_orcamentos.php");
    exit();
}

$orcamento_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

$conn = getConnection();

try {
    // Verificar se o orçamento pertence ao usuário
    $stmt = $conn->prepare("SELECT id FROM orcamentos WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$orcamento_id, $usuario_id]);
    
    if ($stmt->fetch()) {
        // Excluir o orçamento (os itens serão excluídos automaticamente por CASCADE)
        $stmt = $conn->prepare("DELETE FROM orcamentos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$orcamento_id, $usuario_id]);
        $_SESSION['mensagem'] = "Orçamento excluído com sucesso!";
    } else {
        $_SESSION['erro'] = "Orçamento não encontrado!";
    }
} catch(PDOException $e) {
    $_SESSION['erro'] = "Erro ao excluir orçamento: " . $e->getMessage();
}

// Redirecionar de volta para a lista
header("Location: meus_orcamentos.php");
exit();
?>