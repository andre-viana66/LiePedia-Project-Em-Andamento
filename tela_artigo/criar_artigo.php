<?php
// Recebe o formulário "Criar artigo" e salva no banco. Só quem fez login pode publicar.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
require_once '../config/validar_artigo.php';
$dados = json_decode(file_get_contents("php://input"), true) ?: [];

$usuario = usuarioLogado($pdo);
if (!$usuario) {
    echo json_encode(['sucesso' => false, 'precisaLogin' => true, 'mensagem' => 'Entre na sua conta para publicar um artigo.']);
    exit;
}

$v = validarArtigo($dados);
if (isset($v['erro'])) { echo json_encode(['sucesso' => false, 'mensagem' => $v['erro']]); exit; }
$campos = $v['dados'];

$imagem = $dados['imagem'] ?? null; // data URL opcional
if ($imagem !== null && $imagem !== '') {
    if ($erro = validarImagem($imagem)) { echo json_encode(['sucesso' => false, 'mensagem' => $erro]); exit; }
    $campos['imagem'] = $imagem;
} else {
    $campos['imagem'] = null;
}

try {
    $smt = $pdo->prepare("
        INSERT INTO artigos (usuario_id, titulo, resumo, conteudo, emoji, imagem)
        VALUES (:usuario_id, :titulo, :resumo, :conteudo, :emoji, :imagem) RETURNING id
    ");
    $smt->execute(['usuario_id' => $usuario['id']] + $campos); // o autor vem do cookie de login, nunca do formulário
    echo json_encode(['sucesso' => true, 'id' => $smt->fetchColumn(), 'mensagem' => 'Artigo publicado!']);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não foi possível publicar. Tente novamente.']);
}
