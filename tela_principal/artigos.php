<?php
// Dados da página inicial: artigos recentes, artigo do dia e quem está logado.
// Se vier {"busca": "..."} no corpo, devolve só os resultados da pesquisa.
// As imagens não vêm aqui: a página pede cada uma em tela_artigo/imagem.php.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
$dados = json_decode(file_get_contents("php://input"), true);
$busca = trim($dados['busca'] ?? '');

// Troca tem_imagem (0/1) por temImagem (true/false)
function marcarImagem(array $a): array {
    $a['temImagem'] = (int) $a['tem_imagem'] === 1;
    unset($a['tem_imagem']);
    return $a;
}

try {
    if ($busca !== '') {
        // ILIKE = "contém", sem diferenciar maiúscula/minúscula. addcslashes impede que % e _ digitados virem curinga.
        $smt = $pdo->prepare("
            SELECT id, titulo, resumo, emoji, CASE WHEN imagem IS NULL THEN 0 ELSE 1 END AS tem_imagem FROM artigos
            WHERE titulo ILIKE :termo OR resumo ILIKE :termo OR conteudo ILIKE :termo
            ORDER BY criado_em DESC LIMIT 20
        ");
        $smt->execute(['termo' => '%' . addcslashes($busca, '%_\\') . '%']);
        $resultados = array_map('marcarImagem', $smt->fetchAll(PDO::FETCH_ASSOC));
        echo json_encode(['sucesso' => true, 'resultados' => $resultados]);
        exit;
    }

    $recentes = array_map('marcarImagem', $pdo->query("
        SELECT id, titulo, resumo, emoji, CASE WHEN imagem IS NULL THEN 0 ELSE 1 END AS tem_imagem
        FROM artigos ORDER BY criado_em DESC LIMIT 4
    ")->fetchAll(PDO::FETCH_ASSOC));

    // Artigo do dia: embaralha os artigos com a data de hoje como "semente".
    // O resultado é o mesmo o dia inteiro e muda sozinho à meia-noite (horário UTC).
    $artigoDoDia = $pdo->query("
        SELECT a.id, a.titulo, a.resumo, a.emoji, CASE WHEN a.imagem IS NULL THEN 0 ELSE 1 END AS tem_imagem, u.usuario AS autor
        FROM artigos a JOIN usuarios u ON u.id = a.usuario_id
        ORDER BY md5(a.id::text || current_date::text) LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC);
    $artigoDoDia = $artigoDoDia ? marcarImagem($artigoDoDia) : null;

    $usuario = usuarioLogado($pdo);

    echo json_encode([
        'sucesso'     => true,
        'recentes'    => $recentes,
        'artigoDoDia' => $artigoDoDia,
        'usuario'     => $usuario ? $usuario['usuario'] : null,
        'admin'       => $usuario ? $usuario['admin'] : false,
    ]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não foi possível carregar os artigos.']);
}
