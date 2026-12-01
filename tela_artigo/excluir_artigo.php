<?php
// Apaga um artigo. Só o autor ou um administrador pode.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
$dados = json_decode(file_get_contents("php://input"), true) ?: [];

$usuario = usuarioLogado($pdo);
if (!$usuario) { echo json_encode(['sucesso' => false, 'precisaLogin' => true, 'mensagem' => 'Entre na sua conta para excluir um artigo.']); exit; }

$id = (int) ($dados['id'] ?? 0);
$smt = $pdo->prepare("SELECT usuario_id FROM artigos WHERE id = :id");
$smt->execute(['id' => $id]);
$autorId = $smt->fetchColumn();
if ($autorId === false) { echo json_encode(['sucesso' => false, 'mensagem' => 'Artigo não encontrado.']); exit; }
if (!podeGerenciar($usuario, (int) $autorId)) { echo json_encode(['sucesso' => false, 'mensagem' => 'Você não pode excluir este artigo.']); exit; }

$pdo->prepare("DELETE FROM artigos WHERE id = :id")->execute(['id' => $id]);
echo json_encode(['sucesso' => true, 'mensagem' => 'Artigo excluído.']);
