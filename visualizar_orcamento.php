<?php
require_once 'config.php';
requireLogin();

// Verificar se o ID foi passado
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$orcamento_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

$conn = getConnection();

// Buscar dados do orçamento
$stmt = $conn->prepare("SELECT * FROM orcamentos WHERE id = ? AND usuario_id = ?");
$stmt->execute([$orcamento_id, $usuario_id]);
$orcamento = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$orcamento) {
    header("Location: dashboard.php");
    exit();
}

// Buscar itens do orçamento
$stmt = $conn->prepare("SELECT * FROM orcamento_itens WHERE orcamento_id = ?");
$stmt->execute([$orcamento_id]);
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar configurações da empresa
$stmt = $conn->prepare("SELECT * FROM config_empresa WHERE usuario_id = ?");
$stmt->execute([$usuario_id]);
$config = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Orçamento - Sistema de Orçamentos</title>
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
            flex-wrap: wrap;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .orcamento-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .orcamento-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        
        .orcamento-header h2 {
            margin-bottom: 10px;
        }
        
        .orcamento-body {
            padding: 30px;
        }
        
        .info-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .info-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #667eea;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
            margin-bottom: 5px;
            font-size: 12px;
            text-transform: uppercase;
        }
        
        .info-value {
            font-size: 16px;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #f5f5f5;
            font-weight: bold;
            color: #555;
        }
        
        .total-section {
            text-align: right;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #667eea;
        }
        
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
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
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .company-logo {
            max-width: 150px;
            margin-bottom: 10px;
        }
        
        @media print {
            .header, .action-buttons, .btn {
                display: none;
            }
            
            body {
                background: white;
            }
            
            .orcamento-card {
                box-shadow: none;
            }
        }
        
        @media (max-width: 768px) {
            .orcamento-body {
                padding: 20px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px;
            }
            
            .action-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">Sistema de Orçamentos - Visualizar</div>
            <div>
                <a href="dashboard.php" style="color: white; text-decoration: none;">← Voltar</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="orcamento-card">
            <div class="orcamento-header">
                <h2>Orçamento #<?php echo htmlspecialchars($orcamento['numero_orcamento']); ?></h2>
                <p>Gerado em: <?php echo date('d/m/Y H:i:s', strtotime($orcamento['data_criacao'])); ?></p>
            </div>
            
            <div class="orcamento-body">
                <!-- Dados da Empresa -->
                <?php if($config && ($config['nome_empresa'] || $config['logo_path'])): ?>
                <div class="info-section">
                    <div class="info-title">Empresa</div>
                    <div class="info-grid">
                        <?php if($config['logo_path'] && file_exists($config['logo_path'])): ?>
                        <div class="info-item">
                            <div class="info-label">Logo</div>
                            <div class="info-value">
                                <img src="<?php echo $config['logo_path']; ?>" class="company-logo" alt="Logo">
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if($config['nome_empresa']): ?>
                        <div class="info-item">
                            <div class="info-label">Nome da Empresa</div>
                            <div class="info-value"><?php echo htmlspecialchars($config['nome_empresa']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($config['endereco']): ?>
                        <div class="info-item">
                            <div class="info-label">Endereço</div>
                            <div class="info-value"><?php echo nl2br(htmlspecialchars($config['endereco'])); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($config['telefone']): ?>
                        <div class="info-item">
                            <div class="info-label">Telefone</div>
                            <div class="info-value"><?php echo htmlspecialchars($config['telefone']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($config['email']): ?>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($config['email']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($config['cnpj']): ?>
                        <div class="info-item">
                            <div class="info-label">CNPJ</div>
                            <div class="info-value"><?php echo htmlspecialchars($config['cnpj']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Dados do Cliente -->
                <div class="info-section">
                    <div class="info-title">Dados do Cliente</div>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Nome</div>
                            <div class="info-value"><?php echo htmlspecialchars($orcamento['cliente_nome']); ?></div>
                        </div>
                        <?php if($orcamento['cliente_email']): ?>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($orcamento['cliente_email']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($orcamento['cliente_telefone']): ?>
                        <div class="info-item">
                            <div class="info-label">Telefone</div>
                            <div class="info-value"><?php echo htmlspecialchars($orcamento['cliente_telefone']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="info-item">
                            <div class="info-label">Data de Validade</div>
                            <div class="info-value"><?php echo date('d/m/Y', strtotime($orcamento['data_validade'])); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Itens do Orçamento -->
                <div class="info-section">
                    <div class="info-title">Itens do Orçamento</div>
                    
                    <?php if(count($itens) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Descrição</th>
                                    <th>Quantidade</th>
                                    <th>Valor Unitário</th>
                                    <th>Valor Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($itens as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['descricao']); ?></td>
                                    <td><?php echo $item['quantidade']; ?></td>
                                    <td>R$ <?php echo number_format($item['valor_unitario'], 2, ',', '.'); ?></td>
                                    <td>R$ <?php echo number_format($item['valor_total'], 2, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Total:</td>
                                    <td style="font-weight: bold; color: #667eea;">
                                        R$ <?php echo number_format($orcamento['total'], 2, ',', '.'); ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?php else: ?>
                        <p>Nenhum item encontrado neste orçamento.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Observações -->
                <?php if($orcamento['observacoes']): ?>
                <div class="info-section">
                    <div class="info-title">Observações</div>
                    <div class="info-item">
                        <div class="info-value"><?php echo nl2br(htmlspecialchars($orcamento['observacoes'])); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Ações -->
                <div class="action-buttons">
                    <a href="gerar_pdf.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-primary">📄 Baixar PDF</a>
                    <button onclick="window.print()" class="btn btn-secondary">🖨️ Imprimir</button>
                    <a href="meus_orcamentos.php" class="btn btn-secondary">← Voltar para Lista</a>
                    <a href="excluir_orcamento.php?id=<?php echo $orcamento['id']; ?>" class="btn btn-danger" onclick="return confirm('Tem certeza que deseja excluir este orçamento?')">🗑️ Excluir</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>