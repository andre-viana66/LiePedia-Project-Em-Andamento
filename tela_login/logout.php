<?php
// Encerra a sessão de quem está logado (apaga o login no banco e o cookie no navegador).
header("Content-Type: application/json");
require_once '../config/database.php';
require_once '../config/sessao.php';

encerrarSessao($pdo);
echo json_encode(['sucesso' => true, 'mensagem' => 'Você saiu da sua conta.']);
