<?php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];

// Buscar orçamentos do usuário
$stmt = $conn->prepare("SELECT * FROM orcamentos WHERE usuario_id = ? ORDER BY data_criacao DESC");
$stmt->execute([$usuario_id]);
$orcamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Orçamentos</title>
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
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.3s;
        }
        
        .btn-primary {
            background: #4caf50;
            color: white;
        }
        
        .btn-secondary {
            background: #2196f3;
            color: white;
        }
        
        .btn-danger {
            background: #f44336;
            color: white;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
            color: #333;
            display: block;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .menu-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .menu-title {
            font-size: 18px;
            font-weight: bold;
        }
        
        .orcamentos-list {
            background: white;
            border-radius: 10px;
            padding: 20px;
        }
        
        .orcamentos-title {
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
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 10px;
            }
            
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
            <div class="logo">Sistema de Orçamentos</div>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="configurar_empresa.php" class="btn btn-secondary">Configurar Empresa</a>
                <a href="logout.php" class="btn btn-danger">Sair</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="menu">
            <a href="novo_orcamento.php" class="menu-card">
                <div class="menu-icon">📄</div>
                <div class="menu-title">Novo Orçamento</div>
            </a>
            <a href="configurar_empresa.php" class="menu-card">
                <div class="menu-icon">🏢</div>
                <div class="menu-title">Configurar Empresa</div>
            </a>
            <a href="meus_orcamentos.php" class="menu-card">
                <div class="menu-icon">📋</div>
                <div class="menu-title">Meus Orçamentos</div>
            </a>
        </div>
        
        <div class="orcamentos-list">
            <h2 class="orcamentos-title">Últimos Orçamentos</h2>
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
                        <?php foreach(array_slice($orcamentos, 0, 10) as $orcamento): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($orcamento['numero_orcamento']); ?></td>
                                <td><?php echo htmlspecialchars($orcamento['cliente_nome']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($orcamento['data_criacao'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($orcamento['data_validade'])); ?></td>
                                <td>R$ <?php echo number_format($orcamento['total'], 2, ',', '.'); ?></td>
                                <td class="action-buttons">
                                    <a href="visualizar_orcamento.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-secondary btn-sm">Ver</a>
                                    <a href="gerar_pdf.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-primary btn-sm">PDF</a>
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