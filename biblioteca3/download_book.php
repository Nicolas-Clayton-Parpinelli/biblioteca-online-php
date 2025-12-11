<?php
require_once 'config.php';

$livro_id = (int)($_GET['id'] ?? 0);

if (!$livro_id) {
    header('Location: index.php');
    exit;
}

// Buscar livro
$stmt = $pdo->prepare("SELECT * FROM livros WHERE idliv = ? AND ativo = 1");
$stmt->execute([$livro_id]);
$livro = $stmt->fetch();

if (!$livro) {
    header('Location: index.php');
    exit;
}

// Verificar se arquivo existe
if (!file_exists($livro['pdf'])) {
    $_SESSION['error'] = 'Arquivo não encontrado.';
    header('Location: index.php');
    exit;
}

// Registrar download se usuário estiver logado
if (isLoggedIn()) {
    registrarAcesso($pdo, $_SESSION['usuario_id'], $livro_id, 'download');
}

// Headers para download
$filename = sanitize($livro['titulo']) . '.pdf';
$filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($livro['pdf']));
header('Cache-Control: private');
header('Expires: 0');
header('Pragma: cache');

// Enviar arquivo
readfile($livro['pdf']);
exit;