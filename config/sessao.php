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

// Devolve ['id', 'usuario', 'admin'] de quem está logado, ou null.
function usuarioLogado(PDO $pdo): ?array {
    $token = $_COOKIE[COOKIE_SESSAO] ?? '';
    if ($token === '') return null;
    $smt = $pdo->prepare("
        SELECT u.id, u.usuario, CASE WHEN u.admin THEN 1 ELSE 0 END AS admin
        FROM sessoes s JOIN usuarios u ON u.id = s.usuario_id
        WHERE s.token_hash = :hash AND s.criado_em > now() - interval '30 days'
    ");
    $smt->execute(['hash' => hash('sha256', $token)]);
    $usuario = $smt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) return null;
    $usuario['id'] = (int) $usuario['id'];
    $usuario['admin'] = (int) $usuario['admin'] === 1; // vira true/false de verdade
    return $usuario;
}

// Dono do artigo ou administrador pode editar e excluir
function podeGerenciar(?array $usuario, int $autorId): bool {
    return $usuario !== null && ($usuario['admin'] || $usuario['id'] === $autorId);
}

// Apaga a sessão no banco e manda o navegador esquecer o cookie.
function encerrarSessao(PDO $pdo): void {
    $token = $_COOKIE[COOKIE_SESSAO] ?? '';
    if ($token !== '') {
        $pdo->prepare("DELETE FROM sessoes WHERE token_hash = :hash")
            ->execute(['hash' => hash('sha256', $token)]);
    }
    setcookie(COOKIE_SESSAO, '', [ // mesmos path/flags do cookie original; data no passado = apagar
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'secure'   => (bool) getenv('VERCEL'),
        'samesite' => 'Lax',
    ]);
}
