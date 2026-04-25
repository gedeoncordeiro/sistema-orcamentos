<?php
require_once 'config.php';
requireLogin();

// Exibir mensagens de feedback
$mensagem = '';
$erro = '';

if (isset($_SESSION['mensagem'])) {
    $mensagem = $_SESSION['mensagem'];
    unset($_SESSION['mensagem']);
}

if (isset($_SESSION['erro'])) {
    $erro = $_SESSION['erro'];
    unset($_SESSION['erro']);
}

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];

// Buscar todos os orçamentos do usuário
$stmt = $conn->prepare("SELECT * FROM orcamentos WHERE usuario_id = ? ORDER BY data_criacao DESC");
$stmt->execute([$usuario_id]);
$orcamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Orçamentos - Sistema de Orçamentos</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .orcamentos-list {
            background: white;
            border-radius: 10px;
            padding: 20px;
        }
        
        .title {
            font-size: 24px;
            margin-bottom: 20px;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #f5f5f5;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
            color: white;
            font-size: 12px;
        }
        
        .btn-view {
            background: #2196f3;
        }
        
        .btn-pdf {
            background: #4caf50;
        }
        
        .btn-delete {
            background: #f44336;
        }
        
        @media (max-width: 768px) {
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">Sistema de Orçamentos - Meus Orçamentos</div>
            <a href="dashboard.php" style="color: white; text-decoration: none;">← Voltar</a>
        </div>
    </div>
    
    <div class="container">
        <?php if($mensagem): ?>
    <div style="background: #4caf50; color: white; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
        <?php echo $mensagem; ?>
    </div>
<?php endif; ?>

<?php if($erro): ?>
    <div style="background: #f44336; color: white; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
        <?php echo $erro; ?>
    </div>
<?php endif; ?>

        <div class="orcamentos-list">
            <h2 class="title">Meus Orçamentos</h2>
            
            <?php if(count($orcamentos) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Cliente</th>
                            <th>Data</th>
                            <th>Validade</th>
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orcamentos as $orcamento): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($orcamento['numero_orcamento']); ?></td>
                                <td><?php echo htmlspecialchars($orcamento['cliente_nome']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($orcamento['data_criacao'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($orcamento['data_validade'])); ?></td>
                                <td>R$ <?php echo number_format($orcamento['total'], 2, ',', '.'); ?></td>
                                <td class="action-buttons">
                                    <a href="visualizar_orcamento.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-view">Visualizar</a>
                                    <a href="gerar_pdf.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-pdf">PDF</a>
                                    <a href="excluir_orcamento.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-delete" onclick="return confirm(\'Tem certeza que deseja excluir este orçamento?\')">Excluir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Nenhum orçamento encontrado. <a href="novo_orcamento.php">Crie seu primeiro orçamento</a></p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>