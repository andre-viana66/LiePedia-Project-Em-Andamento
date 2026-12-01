<?php
// Edita um artigo. Só o autor ou um administrador pode.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
require_once '../config/validar_artigo.php';
$dados = json_decode(file_get_contents("php://input"), true) ?: [];

$usuario = usuarioLogado($pdo);
if (!$usuario) {
    echo json_encode(['sucesso' => false, 'precisaLogin' => true, 'mensagem' => 'Entre na sua conta para editar um artigo.']);
    exit;
}

$id = (int) ($dados['id'] ?? 0);
$smt = $pdo->prepare("SELECT usuario_id FROM artigos WHERE id = :id");
$smt->execute(['id' => $id]);
$autorId = $smt->fetchColumn();
if ($autorId === false) { echo json_encode(['sucesso' => false, 'mensagem' => 'Artigo não encontrado.']); exit; }
if (!podeGerenciar($usuario, (int) $autorId)) { echo json_encode(['sucesso' => false, 'mensagem' => 'Você não pode editar este artigo.']); exit; }

$v = validarArtigo($dados);
if (isset($v['erro'])) { echo json_encode(['sucesso' => false, 'mensagem' => $v['erro']]); exit; }
$campos = $v['dados'];

// imagem_acao: 'manter' (padrão), 'trocar' (manda a nova) ou 'remover'
$acao = $dados['imagem_acao'] ?? 'manter';
if ($acao === 'trocar') {
    if ($erro = validarImagem($dados['imagem'] ?? null)) { echo json_encode(['sucesso' => false, 'mensagem' => $erro]); exit; }
    $campos['imagem'] = $dados['imagem'];
} elseif ($acao === 'remover') {
    $campos['imagem'] = null;
}

try {
    // Os nomes das colunas vêm só das chaves fixas acima, nunca do usuário
    $sets = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($campos)));
    $pdo->prepare("UPDATE artigos SET $sets WHERE id = :id")->execute($campos + ['id' => $id]);
    echo json_encode(['sucesso' => true, 'id' => $id, 'mensagem' => 'Artigo atualizado!']);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não foi possível salvar. Tente novamente.']);
}
