<?php
declare(strict_types=1);

const DESTINATARIO_SAC = 'admneliquimica@gmail.com';
const REMETENTE_SITE = 'vendas@suaresquimica.com.br';
const MAX_FILE_SIZE = 5242880;

function limpar(string $valor): string {
    return trim(str_replace(["\r", "\n"], ' ', strip_tags($valor)));
}
function campo(string $nome): string {
    return isset($_POST[$nome]) ? limpar((string) $_POST[$nome]) : '';
}
function falhar(): never {
    header('Location: sac.php?erro=1#formulario-sac');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sac.php');
    exit;
}
if (!empty($_POST['bot-field'])) {
    header('Location: sac.php?enviado=1#formulario-sac');
    exit;
}

$nome = campo('nome');
$email = campo('email');
$telefone = campo('telefone');
$empresa = campo('empresa');
$tipo = campo('tipo_atendimento');
$linha = campo('linha');
$produto = campo('produto');
$lote = campo('lote');
$validade = campo('validade');
$mensagem = isset($_POST['mensagem']) ? trim(strip_tags((string) $_POST['mensagem'])) : '';
$consentimento = isset($_POST['consentimento']) ? 'Sim' : 'Não';

if ($nome === '' || $telefone === '' || $tipo === '' || $mensagem === '' || $consentimento !== 'Sim') {
    falhar();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    falhar();
}

$protocolo = 'SAC-' . date('Ymd') . '-' . random_int(100000, 999999);
$assunto = "Novo atendimento SAC Grupo Suares - {$protocolo}";
$corpo = "NOVO ATENDIMENTO SAC - GRUPO SUARES\n";
$corpo .= "=====================================\n\n";
$corpo .= "Protocolo: {$protocolo}\nData/Hora: " . date('d/m/Y H:i:s') . "\n\n";
$corpo .= "DADOS DO SOLICITANTE\nNome: {$nome}\nE-mail: {$email}\nTelefone/WhatsApp: {$telefone}\nEmpresa: " . ($empresa ?: 'Não informado') . "\n\n";
$corpo .= "DADOS DO ATENDIMENTO\nTipo: {$tipo}\nLinha: " . ($linha ?: 'Não informado') . "\nProduto: " . ($produto ?: 'Não informado') . "\nLote: " . ($lote ?: 'Não informado') . "\nValidade: " . ($validade ?: 'Não informado') . "\nConsentimento: {$consentimento}\n\n";
$corpo .= "MENSAGEM\n{$mensagem}\n";

$headers = ['MIME-Version: 1.0', 'From: Site Grupo Suares <' . REMETENTE_SITE . '>', 'Reply-To: ' . $email];
$temAnexo = isset($_FILES['foto_produto']) && $_FILES['foto_produto']['error'] !== UPLOAD_ERR_NO_FILE;

if ($temAnexo) {
    $arquivo = $_FILES['foto_produto'];
    if ($arquivo['error'] !== UPLOAD_ERR_OK || $arquivo['size'] > MAX_FILE_SIZE) falhar();

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($arquivo['tmp_name']);
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($permitidos[$mime])) falhar();

    $boundary = '=_GrupoSuares_' . md5((string) microtime(true));
    $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';
    $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n{$corpo}\r\n";
    $nomeArquivo = 'foto-sac-' . $protocolo . '.' . $permitidos[$mime];
    $arquivo64 = chunk_split(base64_encode((string) file_get_contents($arquivo['tmp_name'])));
    $body .= "--{$boundary}\r\nContent-Type: {$mime}; name=\"{$nomeArquivo}\"\r\nContent-Disposition: attachment; filename=\"{$nomeArquivo}\"\r\nContent-Transfer-Encoding: base64\r\n\r\n{$arquivo64}\r\n--{$boundary}--\r\n";
} else {
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $body = $corpo;
}

if (!mail(DESTINATARIO_SAC, $assunto, $body, implode("\r\n", $headers))) falhar();

header('Location: sac.php?enviado=1&protocolo=' . urlencode($protocolo) . '#formulario-sac');
exit;
