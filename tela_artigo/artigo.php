<?php
// Devolve um artigo completo pelo id (ou um artigo sorteado, se vier {"aleatorio": true}).
// Também diz se quem está vendo pode editar e excluir (dono ou administrador).
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
$dados = json_decode(file_get_contents("php://input"), true) ?: [];

$colunas = "SELECT a.id, a.titulo, a.resumo, a.conteudo, a.emoji, a.imagem, a.criado_em, a.usuario_id AS autor_id, u.usuario AS autor
    FROM artigos a JOIN usuarios u ON u.id = a.usuario_id";

if (!empty($dados['aleatorio'])) {
    $artigo = $pdo->query("$colunas ORDER BY random() LIMIT 1")->fetch(PDO::FETCH_ASSOC);
} else {
    $smt = $pdo->prepare("$colunas WHERE a.id = :id");
    $smt->execute(['id' => (int) ($dados['id'] ?? 0)]);
    $artigo = $smt->fetch(PDO::FETCH_ASSOC);
}

if (!$artigo) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Ainda não há artigos publicados.']);
    exit;
}
$artigo['podeGerenciar'] = podeGerenciar(usuarioLogado($pdo), (int) $artigo['autor_id']);
unset($artigo['autor_id']); // detalhe interno, não precisa ir para o navegador
echo json_encode(['sucesso' => true, 'artigo' => $artigo]);
