<?php
// Lista todos os artigos para o painel do administrador. Só usuários com admin = true.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';

$usuario = usuarioLogado($pdo);
if (!$usuario || !$usuario['admin']) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso restrito ao administrador.']);
    exit;
}

$artigos = $pdo->query("
    SELECT a.id, a.titulo, a.emoji, a.criado_em, u.usuario AS autor
    FROM artigos a JOIN usuarios u ON u.id = a.usuario_id
    ORDER BY a.criado_em DESC
")->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['sucesso' => true, 'artigos' => $artigos]);
