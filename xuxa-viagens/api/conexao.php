<?php
// Conexão com o MySQL (PDO) + funções de apoio usadas por todas as APIs
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function responder(array $dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function erro(string $mensagem, int $status = 400): void
{
    responder(['ok' => false, 'erro' => $mensagem], $status);
}

// Lê o corpo da requisição (JSON enviado pelo fetch)
function ler_json(): array
{
    $bruto = file_get_contents('php://input');
    $dados = json_decode($bruto ?: '', true);
    return is_array($dados) ? $dados : [];
}

// Remove espaços extras e quebras perigosas
function limpar(?string $texto, int $max): string
{
    $texto = trim((string) $texto);
    $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $texto) ?? '';
    return mb_substr($texto, 0, $max);
}

// Impede envios repetidos em sequência (anti-spam simples, por sessão)
function limitar_envio(string $chave, int $segundos = 15): void
{
    $agora = time();
    if (isset($_SESSION[$chave]) && $agora - $_SESSION[$chave] < $segundos) {
        erro('Aguarde alguns segundos antes de enviar novamente.', 429);
    }
    $_SESSION[$chave] = $agora;
}

function exigir_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        erro('Método não permitido.', 405);
    }
}
