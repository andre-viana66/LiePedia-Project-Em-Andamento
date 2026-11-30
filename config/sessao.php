<?php
// Sessão de login guardada no banco (a Vercel não guarda arquivos entre pedidos, então $_SESSION não serve).
// O navegador recebe um token aleatório num cookie; no banco fica só o hash dele (mesma ideia do token de senha).
const COOKIE_SESSAO = 'liepedia_sessao';

function criarSessao(PDO $pdo, int $usuarioId): void {
    $token = bin2hex(random_bytes(32)); // 64 caracteres impossíveis de adivinhar
    $pdo->prepare("INSERT INTO sessoes (token_hash, usuario_id) VALUES (:hash, :id)")
        ->execute(['hash' => hash('sha256', $token), 'id' => $usuarioId]);
    setcookie(COOKIE_SESSAO, $token, [
        'expires'  => time() + 60 * 60 * 24 * 30, // 30 dias
        'path'     => '/',
        'httponly' => true,                       // o JavaScript da página não consegue ler o cookie
        'secure'   => (bool) getenv('VERCEL'),    // na nuvem só trafega por https
        'samesite' => 'Lax',
    ]);
}

// Devolve ['id' => ..., 'usuario' => ...] de quem está logado, ou null.
function usuarioLogado(PDO $pdo): ?array {
    $token = $_COOKIE[COOKIE_SESSAO] ?? '';
    if ($token === '') return null;
    $smt = $pdo->prepare("
        SELECT u.id, u.usuario FROM sessoes s JOIN usuarios u ON u.id = s.usuario_id
        WHERE s.token_hash = :hash AND s.criado_em > now() - interval '30 days'
    ");
    $smt->execute(['hash' => hash('sha256', $token)]);
    return $smt->fetch(PDO::FETCH_ASSOC) ?: null;
}
