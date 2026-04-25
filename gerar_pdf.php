<?php
require_once 'config.php';
requireLogin();

// Verificar se o ID foi passado
if (!isset($_GET['id'])) {
    die("ID do orçamento não informado");
}

$orcamento_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

$conn = getConnection();

// Buscar dados do orçamento
$stmt = $conn->prepare("SELECT * FROM orcamentos WHERE id = ? AND usuario_id = ?");
$stmt->execute([$orcamento_id, $usuario_id]);
$orcamento = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$orcamento) {
    die("Orçamento não encontrado");
}

// Buscar itens do orçamento
$stmt = $conn->prepare("SELECT * FROM orcamento_itens WHERE orcamento_id = ?");
$stmt->execute([$orcamento_id]);
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar configurações da empresa
$stmt = $conn->prepare("SELECT * FROM config_empresa WHERE usuario_id = ?");
$stmt->execute([$usuario_id]);
$config = $stmt->fetch(PDO::FETCH_ASSOC);

// Função para converter caminho da logo para base64 (garante que funciona no PDF)
function getLogoBase64($caminho) {
    if (empty($caminho) || !file_exists($caminho)) {
        return '';
    }
    
    $tipo = mime_content_type($caminho);
    $dados = file_get_contents($caminho);
    return 'data:' . $tipo . ';base64,' . base64_encode($dados);
}

// Processar a logo
$logo_base64 = '';
if ($config && $config['logo_path'] && file_exists($config['logo_path'])) {
    $logo_base64 = getLogoBase64($config['logo_path']);
}

// Gerar conteúdo HTML para PDF
$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Orçamento ' . $orcamento['numero_orcamento'] . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #333;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo {
            max-width: 200px;
            max-height: 100px;
            margin-bottom: 10px;
        }
        .empresa-nome {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        .empresa-info {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        .orcamento-info {
            margin-bottom: 30px;
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
        }
        .cliente-info {
            margin-bottom: 30px;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
        }
        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #667eea;
            border-left: 4px solid #667eea;
            padding-left: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .total {
            text-align: right;
            font-size: 18px;
            font-weight: bold;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 2px solid #667eea;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        .info-row {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 100px;
        }
        .valor-destaque {
            font-size: 22px;
            color: #667eea;
        }
    </style>
</head>
<body>';

// Cabeçalho com logo
$html .= '<div class="header">';

// Logo em base64 (garantia de funcionamento)
if ($logo_base64) {
    $html .= '<div class="logo-container">';
    $html .= '<img src="' . $logo_base64 . '" class="logo">';
    $html .= '</div>';
}

// Informações da empresa
if ($config && $config['nome_empresa']) {
    $html .= '<div class="empresa-nome">' . htmlspecialchars($config['nome_empresa']) . '</div>';
}

if ($config) {
    if ($config['endereco']) {
        $html .= '<div class="empresa-info">' . nl2br(htmlspecialchars($config['endereco'])) . '</div>';
    }
    if ($config['telefone']) {
        $html .= '<div class="empresa-info">Tel: ' . htmlspecialchars($config['telefone']) . '</div>';
    }
    if ($config['email']) {
        $html .= '<div class="empresa-info">Email: ' . htmlspecialchars($config['email']) . '</div>';
    }
    if ($config['website']) {
        $html .= '<div class="empresa-info">Web: ' . htmlspecialchars($config['website']) . '</div>';
    }
    if ($config['cnpj']) {
        $html .= '<div class="empresa-info">CNPJ: ' . htmlspecialchars($config['cnpj']) . '</div>';
    }
}

$html .= '</div>';

// Informações do orçamento
$html .= '<div class="orcamento-info">
    <div class="section-title">Dados do Orçamento</div>
    <div class="info-row"><span class="info-label">Número:</span> ' . htmlspecialchars($orcamento['numero_orcamento']) . '</div>
    <div class="info-row"><span class="info-label">Data:</span> ' . date('d/m/Y', strtotime($orcamento['data_criacao'])) . '</div>
    <div class="info-row"><span class="info-label">Validade:</span> ' . date('d/m/Y', strtotime($orcamento['data_validade'])) . '</div>
</div>';

// Dados do cliente
$html .= '<div class="cliente-info">
    <div class="section-title">Dados do Cliente</div>
    <div class="info-row"><span class="info-label">Nome:</span> ' . htmlspecialchars($orcamento['cliente_nome']) . '</div>';
if ($orcamento['cliente_email']) {
    $html .= '<div class="info-row"><span class="info-label">Email:</span> ' . htmlspecialchars($orcamento['cliente_email']) . '</div>';
}
if ($orcamento['cliente_telefone']) {
    $html .= '<div class="info-row"><span class="info-label">Telefone:</span> ' . htmlspecialchars($orcamento['cliente_telefone']) . '</div>';
}
$html .= '</div>';

// Tabela de itens
$html .= '<div class="section-title">Itens do Orçamento</div>
<table>
    <thead>
        <tr>
            <th style="width: 50%">Descrição</th>
            <th style="width: 15%">Quantidade</th>
            <th style="width: 17%">Valor Unitário</th>
            <th style="width: 18%">Valor Total</th>
        </tr>
    </thead>
    <tbody>';

$subtotal = 0;
if (count($itens) > 0) {
    foreach ($itens as $item) {
        $valor_total = $item['quantidade'] * $item['valor_unitario'];
        $subtotal += $valor_total;
        $html .= '<tr>
            <td>' . htmlspecialchars($item['descricao']) . '</td>
            <td>' . number_format($item['quantidade'], 0, ',', '.') . '</td>
            <td>R$ ' . number_format($item['valor_unitario'], 2, ',', '.') . '</td>
            <td>R$ ' . number_format($valor_total, 2, ',', '.') . '</td>
        </tr>';
    }
} else {
    $html .= '<tr><td colspan="4" style="text-align: center;">Nenhum item encontrado</td>';
}

$html .= '</tbody>
</table>';

// Total
$html .= '<div class="total">
    <div class="info-row"><span class="info-label">Subtotal:</span> R$ ' . number_format($subtotal, 2, ',', '.') . '</div>';
if ($subtotal != $orcamento['total']) {
    $html .= '<div class="info-row"><span class="info-label">Total:</span> R$ ' . number_format($orcamento['total'], 2, ',', '.') . '</div>';
}
$html .= '<div class="info-row"><span class="info-label valor-destaque">Total do Orçamento:</span> <span class="valor-destaque">R$ ' . number_format($orcamento['total'], 2, ',', '.') . '</span></div>';
$html .= '</div>';

// Observações
if ($orcamento['observacoes']) {
    $html .= '<div style="margin-top: 30px;">
        <div class="section-title">Observações</div>
        <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
            ' . nl2br(htmlspecialchars($orcamento['observacoes'])) . '
        </div>
    </div>';
}

// Rodapé
$html .= '<div class="footer">
    <p>Este orçamento foi gerado automaticamente pelo Sistema de Orçamentos</p>
    <p>Documento gerado em: ' . date('d/m/Y H:i:s') . '</p>
</div>';

$html .= '</body></html>';

// Carregar biblioteca DOMPDF
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Configurar DOMPDF
$options = new Options();
$options->set('isRemoteEnabled', true);  // Permitir imagens remotas
$options->set('isHtml5ParserEnabled', true);  // Habilitar HTML5
$options->set('defaultFont', 'Arial');
$options->set('chroot', realpath(__DIR__));  // Permitir acesso aos arquivos locais

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Enviar PDF para download
$dompdf->stream("orcamento_{$orcamento['numero_orcamento']}.pdf", array("Attachment" => true));
?>