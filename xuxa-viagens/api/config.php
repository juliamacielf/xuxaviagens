<?php
// ============================================================
//  CONFIGURAÇÕES DO SITE — é só aqui que você precisa mexer
// ============================================================

// Banco de dados (padrão do XAMPP: usuário root, sem senha)
const DB_HOST = 'localhost';
const DB_NOME = 'viagens';
const DB_USER = 'root';
const DB_PASS = '';

// WhatsApp do dono: só números, com código do país e DDD. Ex.: 5541999998888
const WHATSAPP_NUMERO = '5500000000000';
// Como aparece escrito no site
const WHATSAPP_EXIBIR = '(00) 00000-0000';

// E-mail que recebe os formulários de contato
const EMAIL_DONO = 'contato@xuxaviagens.com.br';
// Remetente dos e-mails enviados pelo site (use um e-mail do seu domínio quando hospedar)
const EMAIL_REMETENTE = 'nao-responda@xuxaviagens.com.br';

// Senha do painel /admin (hash). Senha inicial: trocar123
// Para trocar: rode  php -r "echo password_hash('SUA_SENHA', PASSWORD_DEFAULT);"  e cole o resultado abaixo.
const ADMIN_SENHA_HASH = '$2y$10$hi/r0VpUJtJIOdwqVurraO/KOzrV1alCHuUyPBaVHwuxUbxwFbzQ.';
