<?php
// Dados públicos de contato (o número fica só no config.php)
require_once __DIR__ . '/conexao.php';

responder([
    'ok'             => true,
    'whatsapp'       => WHATSAPP_NUMERO,
    'whatsapp_texto' => WHATSAPP_EXIBIR,
    'email'          => EMAIL_DONO,
]);
