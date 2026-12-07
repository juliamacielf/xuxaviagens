<?php
// Recebe o formulário de reserva/informações.
// Sempre grava no banco e depois devolve o link wa.me já com a mensagem pronta para o cliente enviar ao dono.
require_once __DIR__ . '/conexao.php';

exigir_post();
$d = ler_json();

if (!empty($d['site'])) {            // campo-isca anti-robô
    responder(['ok' => true]);
}

$nome      = limpar($d['nome'] ?? '', 100);
$telefone  = preg_replace('/\D+/', '', (string) ($d['telefone'] ?? ''));
$email     = limpar($d['email'] ?? '', 150);
$excursao  = (int) ($d['excursao_id'] ?? 0);
$pessoas   = (int) ($d['pessoas'] ?? 1);
$mensagem  = limpar($d['mensagem'] ?? '', 1000);
$canal     = 'whatsapp';

if (mb_strlen($nome) < 2)                         erro('Informe seu nome.');
if (strlen($telefone) < 10 || strlen($telefone) > 13) erro('Informe um telefone com DDD, ex.: (41) 99999-8888.');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) erro('O e-mail informado não parece válido.');
if ($pessoas < 1 || $pessoas > 50)                erro('Informe de 1 a 50 pessoas.');

try {
    $pdo = conectar();

    $tituloExcursao = 'Ainda não escolhi';
    if ($excursao > 0) {
        $q = $pdo->prepare('SELECT titulo, data_inicio FROM excursoes WHERE id = ? AND ativa = 1');
        $q->execute([$excursao]);
        $e = $q->fetch();
        if (!$e) erro('Excursão não encontrada.', 404);
        $tituloExcursao = $e['titulo'] . ' (' . date('d/m/Y', strtotime($e['data_inicio'])) . ')';
    } else {
        $excursao = 0;
    }

    limitar_envio('ultimo_contato');

    $ins = $pdo->prepare(
        'INSERT INTO contatos (nome, telefone, email, excursao_id, pessoas, mensagem, canal)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $nome, $telefone, $email !== '' ? $email : null,
        $excursao > 0 ? $excursao : null, $pessoas,
        $mensagem !== '' ? $mensagem : null, $canal,
    ]);
    $idContato = (int) $pdo->lastInsertId();

    // Texto único usado no e-mail e no WhatsApp
    $linhas = [
        'Olá! Quero reservar/saber mais sobre uma excursão.',
        '',
        'Nome: ' . $nome,
        'Telefone: ' . $telefone,
    ];
    if ($email !== '')    $linhas[] = 'E-mail: ' . $email;
    $linhas[] = 'Excursão: ' . $tituloExcursao;
    $linhas[] = 'Nº de pessoas: ' . $pessoas;
    if ($mensagem !== '') $linhas[] = 'Mensagem: ' . $mensagem;
    $texto = implode("\n", $linhas);

    $resposta = [
        'ok'           => true,
        'canal'        => $canal,
        'whatsapp_url' => 'https://wa.me/' . WHATSAPP_NUMERO . '?text=' . rawurlencode($texto),
        'mensagem'     => 'Pedido registrado! Abrindo o WhatsApp para você enviar a mensagem.',
    ];

    responder($resposta, 201);
} catch (Throwable $e) {
    error_log('contato.php: ' . $e->getMessage());
    erro('Erro ao enviar o pedido. Tente pelo WhatsApp.', 500);
}
