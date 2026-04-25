<?php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$usuario_id = $_SESSION['usuario_id'];
$erro = '';
$sucesso = '';

// Buscar configurações atuais
$stmt = $conn->prepare("SELECT * FROM config_empresa WHERE usuario_id = ?");
$stmt->execute([$usuario_id]);
$config = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome_empresa = $_POST['nome_empresa'];
    $endereco = $_POST['endereco'];
    $telefone = $_POST['telefone'];
    $email = $_POST['email'];
    $website = $_POST['website'];
    $cnpj = $_POST['cnpj'];
    
    // Upload da logo
    $logo_path = $config['logo_path'] ?? '';
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
        $extensao = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        
        if (in_array($extensao, $extensoes_permitidas)) {
            $upload_dir = 'uploads/logos/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $nome_arquivo = $usuario_id . '_' . time() . '.' . $extensao;
            $caminho_arquivo = $upload_dir . $nome_arquivo;
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $caminho_arquivo)) {
                $logo_path = $caminho_arquivo;
            } else {
                $erro = "Erro ao fazer upload da logo";
            }
        } else {
            $erro = "Formato de imagem não permitido. Use JPG, PNG ou GIF";
        }
    }
    
    if (!$erro) {
        if ($config) {
            $stmt = $conn->prepare("UPDATE config_empresa SET nome_empresa = ?, endereco = ?, telefone = ?, email = ?, website = ?, cnpj = ?, logo_path = ? WHERE usuario_id = ?");
            $stmt->execute([$nome_empresa, $endereco, $telefone, $email, $website, $cnpj, $logo_path, $usuario_id]);
        } else {
            $stmt = $conn->prepare("INSERT INTO config_empresa (usuario_id, nome_empresa, endereco, telefone, email, website, cnpj, logo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$usuario_id, $nome_empresa, $endereco, $telefone, $email, $website, $cnpj, $logo_path]);
        }
        $sucesso = "Configurações salvas com sucesso!";
        
        // Recarregar configurações
        $stmt = $conn->prepare("SELECT * FROM config_empresa WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
        $config = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar Empresa - Sistema de Orçamentos</title>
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
        
        input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .logo-preview {
            max-width: 200px;
            margin-bottom: 10px;
        }
        
        .logo-preview img {
            max-width: 100%;
            border-radius: 5px;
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
            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">Sistema de Orçamentos - Configurar Empresa</div>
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
            <h2 class="form-title">Configurações da Empresa</h2>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Logo da Empresa</label>
                    <?php if($config && $config['logo_path'] && file_exists($config['logo_path'])): ?>
                        <div class="logo-preview">
                            <img src="<?php echo $config['logo_path']; ?>" alt="Logo atual">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="logo" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label>Nome da Empresa</label>
                    <input type="text" name="nome_empresa" value="<?php echo htmlspecialchars($config['nome_empresa'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Endereço</label>
                    <textarea name="endereco" rows="3"><?php echo htmlspecialchars($config['endereco'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Telefone</label>
                    <input type="tel" name="telefone" value="<?php echo htmlspecialchars($config['telefone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($config['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Website</label>
                    <input type="url" name="website" value="<?php echo htmlspecialchars($config['website'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>CNPJ</label>
                    <input type="text" name="cnpj" value="<?php echo htmlspecialchars($config['cnpj'] ?? ''); ?>">
                </div>
                
                <div>
                    <button type="submit" class="btn-submit">Salvar Configurações</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>