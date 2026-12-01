<?php
// Entrega a imagem de um artigo como arquivo (ex.: <img src="imagem.php?id=5">).
// Assim a página principal não carrega todas as fotos dentro do JSON.
require_once '../config/database.php';

$smt = $pdo->prepare("SELECT imagem FROM artigos WHERE id = :id");
$smt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
$imagem = $smt->fetchColumn();

if (!$imagem || !preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#', $imagem, $m)) {
    http_response_code(404);
    exit;
}
header("Content-Type: " . $m[1]);
header("Cache-Control: public, max-age=300");
echo base64_decode($m[2]);
