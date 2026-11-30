<?php
// Dados da página inicial: artigos recentes, artigo do dia e quem está logado.
// Se vier {"busca": "..."} no corpo, devolve só os resultados da pesquisa.
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';
$dados = json_decode(file_get_contents("php://input"), true);
$busca = trim($dados['busca'] ?? '');

try {
    if ($busca !== '') {
        // ILIKE = "contém", sem diferenciar maiúscula/minúscula. addcslashes impede que % e _ digitados virem curinga.
        $smt = $pdo->prepare("
            SELECT id, titulo, resumo, emoji FROM artigos
            WHERE titulo ILIKE :termo OR resumo ILIKE :termo OR conteudo ILIKE :termo
            ORDER BY criado_em DESC LIMIT 20
        ");
        $smt->execute(['termo' => '%' . addcslashes($busca, '%_\\') . '%']);
        echo json_encode(['sucesso' => true, 'resultados' => $smt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    $recentes = $pdo->query("
        SELECT id, titulo, resumo, emoji FROM artigos ORDER BY criado_em DESC LIMIT 4
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Artigo do dia: embaralha os artigos com a data de hoje como "semente".
    // O resultado é o mesmo o dia inteiro e muda sozinho à meia-noite (horário UTC).
    $artigoDoDia = $pdo->query("
        SELECT a.id, a.titulo, a.resumo, a.emoji, u.usuario AS autor
        FROM artigos a JOIN usuarios u ON u.id = a.usuario_id
        ORDER BY md5(a.id::text || current_date::text) LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC) ?: null;

    $usuario = usuarioLogado($pdo);

    echo json_encode([
        'sucesso'     => true,
        'recentes'    => $recentes,
        'artigoDoDia' => $artigoDoDia,
        'usuario'     => $usuario ? $usuario['usuario'] : null,
    ]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não foi possível carregar os artigos.']);
}
