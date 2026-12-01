<?php
// Regras de um artigo, usadas por criar_artigo.php e editar_artigo.php.
// Conta caracteres com acento como 1 (strlen contaria 2 e mb_strlen não existe na Vercel).
function tamanhoTexto($texto) { return preg_match_all('/./su', $texto); }

// Devolve ['dados' => [...]] ou ['erro' => mensagem]
function validarArtigo(array $d): array {
    $titulo   = trim($d['titulo'] ?? '');
    $resumo   = trim($d['resumo'] ?? '');
    $conteudo = trim($d['conteudo'] ?? '');
    $emoji    = trim($d['emoji'] ?? '') ?: '📄';

    if ($titulo === '' || $resumo === '' || $conteudo === '') {
        return ['erro' => 'Preencha título, resumo e conteúdo.'];
    }
    if (tamanhoTexto($titulo) > 120 || tamanhoTexto($resumo) > 300 || tamanhoTexto($emoji) > 16) {
        return ['erro' => 'Título até 120 caracteres e resumo até 300.'];
    }
    return ['dados' => compact('titulo', 'resumo', 'conteudo', 'emoji')];
}

// Imagem data URL: só JPG, PNG ou WEBP de até 1 MB, conferindo o conteúdo real (não a extensão).
// Devolve null se estiver ok, ou a mensagem de erro.
function validarImagem($imagem) {
    if (!is_string($imagem) || !preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=]+)$#', $imagem, $m)) {
        return 'Envie uma imagem JPG, PNG ou WEBP.';
    }
    $bytes = base64_decode($m[2], true);
    $info  = $bytes === false ? false : @getimagesizefromstring($bytes);
    if (!$info || $info['mime'] !== $m[1]) return 'Esse arquivo não é uma imagem válida.';
    if (strlen($bytes) > 1024 * 1024) return 'A imagem deve ter no máximo 1 MB.';
    return null;
}
