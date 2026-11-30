<?php
// Devolve um artigo completo pelo id, para a tela de leitura.
header("Content-Type: application/json");
require_once '../config/database.php';
$dados = json_decode(file_get_contents("php://input"), true);
$id = (int) ($dados['id'] ?? 0);

$smt = $pdo->prepare("
    SELECT a.titulo, a.resumo, a.conteudo, a.emoji, a.criado_em, u.usuario AS autor
    FROM artigos a JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = :id
");
$smt->execute(['id' => $id]);
$artigo = $smt->fetch(PDO::FETCH_ASSOC);

echo json_encode($artigo
    ? ['sucesso' => true, 'artigo' => $artigo]
    : ['sucesso' => false, 'mensagem' => 'Artigo não encontrado.']);
