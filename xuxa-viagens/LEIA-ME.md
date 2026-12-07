# Xuxa Viagens & Excursões — portal web

HTML + CSS + JavaScript (interface), PHP (API) e MySQL (dados), rodando no XAMPP.

## Instalação (5 passos)

1. Abra o **XAMPP Control Panel** e inicie **Apache** e **MySQL**.
2. Copie a pasta `xuxa-viagens` inteira para `C:\xampp\htdocs\`.
3. Abra `http://localhost/phpmyadmin` → aba **SQL** → cole o conteúdo de `database/schema.sql` → **Executar**.
   (Isso cria o banco `xuxa_viagens`, as tabelas e as 3 excursões.)
4. Edite `api/config.php`: coloque o **WhatsApp** e o **e-mail** do dono (e a senha do MySQL, se você tiver definido uma).
5. Acesse `http://localhost/xuxa-viagens/` (site) e `http://localhost/xuxa-viagens/admin/` (painel, senha inicial `trocar123`).

> Abra sempre pelo endereço `http://localhost/...`. Abrir o `index.html` com duplo clique não funciona, porque o PHP precisa do Apache.

## O que o site faz

| Código | Funcionalidade |
|---|---|
| RF01 | Listar excursões vindas do banco (data, valor, resumo) |
| RF02 | Ver detalhes de cada excursão (duração e o que inclui) |
| RF03 | Imagem em cada excursão |
| RF04 | Botões de WhatsApp (topo, contato e botão flutuante) |
| RF05 | Formulário de reserva/dúvidas com validação |
| RF06 | Registro de todo pedido no banco de dados |
| RF07 | Envio do formulário por WhatsApp (mensagem pronta) |
| RF08 | Registrar avaliação (nota de 1 a 5 e comentário) |
| RF09 | Ver avaliações, com filtro por excursão |
| RF10 | Nota média e total de avaliações em cada excursão |
| RF11 | Painel do dono (com senha): ver os inscritos por viagem, com filtro e planilha CSV |
| RF12 | Painel do dono: apagar avaliações indevidas |
| RF13 | Painel do dono: cadastrar e editar excursões, com upload de foto |
| RF14 | Painel do dono: ocultar/mostrar e apagar excursões |

Todo pedido do formulário é **gravado no banco**, mesmo que o e-mail falhe. No painel o dono vê tudo.

## Como funciona o envio

- **WhatsApp:** o site grava o pedido e abre o `wa.me` com a mensagem pronta (nome, telefone, excursão, nº de pessoas). O cliente só aperta "enviar". O WhatsApp não permite envio automático sem a API paga, por isso esse passo final é do cliente.
- **E-mail:** o PHP usa `mail()`. No XAMPP isso precisa de configuração (veja abaixo). Se não estiver configurado, o pedido continua salvo no banco e aparece no painel.

### Configurar e-mail no XAMPP (Gmail)
1. Na conta Google do dono, ative a verificação em 2 etapas e crie uma **senha de app**.
2. Edite `C:\xampp\sendmail\sendmail.ini`:
   ```
   smtp_server=smtp.gmail.com
   smtp_port=587
   smtp_ssl=tls
   auth_username=SEU_EMAIL@gmail.com
   auth_password=SENHA_DE_APP
   force_sender=SEU_EMAIL@gmail.com
   ```
3. Edite `C:\xampp\php\php.ini`: `sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"`
4. Reinicie o Apache. Quando hospedar o site, o `mail()` costuma funcionar direto pela hospedagem.

## Trocar as imagens
As imagens das 3 excursões iniciais em `img/` são ilustrações. Para usar fotos reais, abra o painel, vá em **Excursões → Editar** e envie a foto nova.

## Painel do dono (`/admin/`)
- **Inscritos:** cards com o total de pedidos e de pessoas por viagem. Clique num card (ou use o filtro) para ver quem se inscreveu naquela viagem, com telefone (link direto para o WhatsApp da pessoa). O botão "Baixar planilha (CSV)" abre no Excel.
- **Excursões:** cadastre uma nova viagem (nome, resumo, data, dias, valor, duração, o que inclui e foto), edite, oculte do site ou apague. Ela aparece no site na hora.
- **Avaliações:** veja e apague avaliações.

Fotos enviadas ficam em `img/uploads/` (JPG, PNG ou WEBP, até 3 MB).

## Antes de publicar
- Troque a senha do painel (instruções em `api/config.php`).
- As 3 avaliações iniciais são os depoimentos de exemplo do site antigo. Apague pelo painel e deixe só avaliações reais.
- Coloque o WhatsApp e o e-mail reais em `api/config.php`.

## Segurança já incluída
Consultas com PDO (contra SQL injection), textos exibidos sem interpretar HTML (contra XSS), campo-isca e intervalo mínimo entre envios (contra robôs), painel com senha em hash e token CSRF.

## Estrutura
```
index.html          página principal
css/style.css       estilos (mesmas cores do site original)
js/script.js        carrega excursões/avaliações e envia formulários
api/                config.php, conexao.php, excursoes.php, avaliacoes.php, contato.php, info.php, teste.php (diagnóstico)
admin/              painel do dono (inscritos, excursões, avaliações)
database/schema.sql banco de dados
img/                imagens
```
