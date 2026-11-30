<?php
// Recebe o formulário "Criar artigo" e salva no banco. Só quem fez login pode publicar.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
$dados = json_decode(file_get_contents("php://input"), true);

$usuario = usuarioLogado($pdo);
if (!$usuario) {
    echo json_encode(['sucesso' => false, 'precisaLogin' => true, 'mensagem' => 'Entre na sua conta para publicar um artigo.']);
    exit;
}

$titulo   = trim($dados['titulo'] ?? '');
$resumo   = trim($dados['resumo'] ?? '');
$conteudo = trim($dados['conteudo'] ?? '');
$emoji    = trim($dados['emoji'] ?? '') ?: '📄';

if ($titulo === '' || $resumo === '' || $conteudo === '') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha título, resumo e conteúdo.']);
    exit;
}
// Limites iguais aos do banco. preg_match_all com /u conta letras com acento como 1 (strlen contaria 2)
function tamanho($texto) { return preg_match_all('/./su', $texto); }
if (tamanho($titulo) > 120 || tamanho($resumo) > 300 || tamanho($emoji) > 16) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Título até 120 caracteres e resumo até 300.']);
    exit;
}

try {
    $smt = $pdo->prepare("
        INSERT INTO artigos (usuario_id, titulo, resumo, conteudo, emoji)
        VALUES (:usuario_id, :titulo, :resumo, :conteudo, :emoji) RETURNING id
    ");
    $smt->execute([
        'usuario_id' => $usuario['id'], // o autor vem do cookie de login, nunca do formulário
        'titulo' => $titulo, 'resumo' => $resumo, 'conteudo' => $conteudo, 'emoji' => $emoji,
    ]);
    echo json_encode(['sucesso' => true, 'id' => $smt->fetchColumn(), 'mensagem' => 'Artigo publicado!']);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não foi possível publicar. Tente novamente.']);
}
