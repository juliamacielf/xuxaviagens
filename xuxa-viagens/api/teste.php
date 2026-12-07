<?php
// DIAGNÓSTICO — mostra por que o site não consegue acessar o banco.
// Abra: http://localhost/xuxa-viagens/api/teste.php
// APAGUE este arquivo antes de publicar o site na internet.
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';

function linha(bool $ok, string $texto): void {
    echo '<p style="font-family:Arial;font-size:18px;color:' . ($ok ? '#1F4B3F' : '#a12626') . '">'
       . ($ok ? '✅ ' : '❌ ') . $texto . '</p>';
}

echo '<h2 style="font-family:Arial">Diagnóstico — Xuxa Viagens</h2>';
linha(true, 'PHP funcionando (versão ' . PHP_VERSION . ').');
linha(extension_loaded('pdo_mysql'), 'Extensão pdo_mysql do PHP ' . (extension_loaded('pdo_mysql') ? 'ativa.' : 'NÃO está ativa. Ative no php.ini (extension=pdo_mysql) e reinicie o Apache.'));

// 1) MySQL ligado e usuário/senha corretos?
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    linha(true, 'Conectou ao MySQL com o usuário "' . DB_USER . '".');
} catch (Throwable $e) {
    $msg = $e->getMessage();
    if (stripos($msg, 'refused') !== false || stripos($msg, 'No connection') !== false || stripos($msg, '2002') !== false) {
        linha(false, 'O MySQL não está ligado. No XAMPP Control Panel, clique em <b>Start</b> ao lado de MySQL.');
    } elseif (stripos($msg, 'Access denied') !== false) {
        linha(false, 'Usuário ou senha do MySQL incorretos. Confira DB_USER e DB_PASS em <b>api/config.php</b>.');
    } else {
        linha(false, 'Erro ao conectar: ' . htmlspecialchars($msg));
    }
    exit;
}

// 2) Banco existe?
$existe = $pdo->query("SHOW DATABASES LIKE '" . DB_NOME . "'")->fetch();
if (!$existe) {
    linha(false, 'O banco <b>' . DB_NOME . '</b> não existe. No phpMyAdmin, aba SQL, execute o arquivo <b>database/schema.sql</b>.');
    exit;
}
linha(true, 'Banco "' . DB_NOME . '" encontrado.');

// 3) Tabelas e dados
try {
    $pdo->exec('USE `' . DB_NOME . '`');
    foreach (['excursoes', 'avaliacoes', 'contatos'] as $t) {
        $n = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        linha(true, "Tabela <b>$t</b>: $n registro(s).");
    }
} catch (Throwable $e) {
    linha(false, 'Faltam tabelas. Execute o arquivo <b>database/schema.sql</b> no phpMyAdmin. (' . htmlspecialchars($e->getMessage()) . ')');
    exit;
}

linha(true, 'Tudo certo! Volte para <a href="../index.html">o site</a> e atualize a página (Ctrl+F5).');
