<?php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];
$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cliente_nome = $_POST['cliente_nome'];
    $cliente_email = $_POST['cliente_email'];
    $cliente_telefone = $_POST['cliente_telefone'];
    $data_validade = $_POST['data_validade'];
    $observacoes = $_POST['observacoes'];
    $itens = $_POST['itens'];
    
    // Calcular total
    $total = 0;
    foreach ($itens as $item) {
        $total += $item['quantidade'] * $item['valor_unitario'];
    }
    
    try {
        $conn->beginTransaction();
        
        $numero_orcamento = gerarNumeroOrcamento($usuario_id);
        
        $stmt = $conn->prepare("INSERT INTO orcamentos (usuario_id, numero_orcamento, cliente_nome, cliente_email, cliente_telefone, data_validade, observacoes, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$usuario_id, $numero_orcamento, $cliente_nome, $cliente_email, $cliente_telefone, $data_validade, $observacoes, $total]);
        
        $orcamento_id = $conn->lastInsertId();
        
        foreach ($itens as $item) {
            if (!empty($item['descricao']) && $item['quantidade'] > 0 && $item['valor_unitario'] > 0) {
                $valor_total = $item['quantidade'] * $item['valor_unitario'];
                $stmt = $conn->prepare("INSERT INTO orcamento_itens (orcamento_id, descricao, quantidade, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$orcamento_id, $item['descricao'], $item['quantidade'], $item['valor_unitario'], $valor_total]);
            }
        }
        
        $conn->commit();
        $sucesso = "Orçamento criado com sucesso! Número: $numero_orcamento";
        
        // Redirecionar após 2 segundos
        header("refresh:2;url=dashboard.php");
    } catch(Exception $e) {
        $conn->rollBack();
        $erro = "Erro ao criar orçamento: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Orçamento - Sistema de Orçamentos</title>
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
        
        .form-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .form-title {
            font-size: 24px;
            margin-bottom: 20px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .item-row {
            background: #f9f9f9;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            display: grid;
            grid-template-columns: 1fr 120px 120px 50px;
            gap: 10px;
            align-items: center;
        }
        
        .btn-add-item {
            background: #2196f3;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .btn-submit {
            background: #4caf50;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        .error {
            background: #f44336;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .success {
            background: #4caf50;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .item-row {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">Sistema de Orçamentos - Novo Orçamento</div>
            <a href="dashboard.php" style="color: white; text-decoration: none;">← Voltar</a>
        </div>
    </div>
    
    <div class="container">
        <?php if($erro): ?>
            <div class="error"><?php echo $erro; ?></div>
        <?php endif; ?>
        
        <?php if($sucesso): ?>
            <div class="success"><?php echo $sucesso; ?></div>
        <?php endif; ?>
        
        <div class="form-card">
            <h2 class="form-title">Novo Orçamento</h2>
            
            <form method="POST" id="orcamentoForm">
                <h3>Dados do Cliente</h3>
                
                <div class="form-group">
                    <label>Nome do Cliente *</label>
                    <input type="text" name="cliente_nome" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="cliente_email">
                </div>
                
                <div class="form-group">
                    <label>Telefone</label>
                    <input type="tel" name="cliente_telefone">
                </div>
                
                <div class="form-group">
                    <label>Data de Validade *</label>
                    <input type="date" name="data_validade" required>
                </div>
                
                <div class="form-group">
                    <label>Observações</label>
                    <textarea name="observacoes" rows="3"></textarea>
                </div>
                
                <h3>Itens do Orçamento</h3>
                
                <div id="itens-container">
                    <div class="item-row">
                        <input type="text" name="itens[0][descricao]" placeholder="Descrição do item" required>
                        <input type="number" name="itens[0][quantidade]" placeholder="Quantidade" step="1" required>
                        <input type="number" name="itens[0][valor_unitario]" placeholder="Valor unitário" step="0.01" required>
                        <button type="button" onclick="removerItem(this)" style="background: #f44336; color: white; border: none; padding: 5px; border-radius: 3px;">X</button>
                    </div>
                </div>
                
                <button type="button" onclick="adicionarItem()" class="btn-add-item">+ Adicionar Item</button>
                
                <div>
                    <button type="submit" class="btn-submit">Salvar Orçamento</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let itemCount = 1;
        
        function adicionarItem() {
            const container = document.getElementById('itens-container');
            const newItem = document.createElement('div');
            newItem.className = 'item-row';
            newItem.innerHTML = `
                <input type="text" name="itens[${itemCount}][descricao]" placeholder="Descrição do item" required>
                <input type="number" name="itens[${itemCount}][quantidade]" placeholder="Quantidade" step="1" required>
                <input type="number" name="itens[${itemCount}][valor_unitario]" placeholder="Valor unitário" step="0.01" required>
                <button type="button" onclick="removerItem(this)" style="background: #f44336; color: white; border: none; padding: 5px; border-radius: 3px;">X</button>
            `;
            container.appendChild(newItem);
            itemCount++;
        }
        
        function removerItem(button) {
            button.parentElement.remove();
        }
    </script>
</body>
</html>