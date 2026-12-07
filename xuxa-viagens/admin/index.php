<?php
// Painel do dono — Xuxa Viagens & Excursões
//   Inscritos   : quem pediu vaga e para qual viagem (com filtro e exportação CSV)
//   Excursões   : cadastrar, editar, ativar/desativar e apagar viagens (com foto)
//   Avaliações  : ver e apagar avaliações
// Acesse em http://localhost/xuxa-viagens/admin/
require_once __DIR__ . '/../api/conexao.php';

const PASTA_UPLOAD = __DIR__ . '/../img/uploads';
const URL_UPLOAD   = 'img/uploads/';
const IMAGEM_PADRAO = 'img/padrao.svg';

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function ir(string $url): void { header('Location: ' . $url); exit; }
function avisar(string $msg, string $tipo = 'ok'): void { $_SESSION['aviso'] = [$msg, $tipo]; }

// ---------- Sair ----------
if (isset($_GET['sair'])) {
    $_SESSION = [];
    session_destroy();
    ir('index.php');
}

// ---------- Login ----------
$erroLogin = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['senha'])) {
    if (!empty($_SESSION['login_tentativa']) && time() - $_SESSION['login_tentativa'] < 2) {
        $erroLogin = 'Aguarde um instante e tente de novo.';
    } elseif (password_verify($_POST['senha'], ADMIN_SENHA_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf']  = bin2hex(random_bytes(16));
        ir('index.php');
    } else {
        $_SESSION['login_tentativa'] = time();
        $erroLogin = 'Senha incorreta.';
    }
}

$logado = !empty($_SESSION['admin']);
$abas = ['inscritos', 'excursoes', 'avaliacoes'];
$aba = in_array($_GET['aba'] ?? '', $abas, true) ? $_GET['aba'] : 'inscritos';

// ---------- Funções do painel ----------
function guardar_imagem(array $arq): ?string
{
    if (($arq['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($arq['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Não foi possível enviar a imagem. Tente outro arquivo.');
    if ($arq['size'] > 3 * 1024 * 1024) throw new RuntimeException('A imagem é grande demais (máximo 3 MB).');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arq['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($arq['tmp_name'])) throw new RuntimeException('Envie uma imagem JPG, PNG ou WEBP.');

    if (!is_dir(PASTA_UPLOAD) && !mkdir(PASTA_UPLOAD, 0755, true)) throw new RuntimeException('Não consegui criar a pasta img/uploads.');
    $nome = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($arq['tmp_name'], PASTA_UPLOAD . '/' . $nome)) throw new RuntimeException('Não consegui salvar a imagem.');
    return URL_UPLOAD . $nome;
}

function apagar_imagem_enviada(?string $caminho): void
{
    // só apaga arquivos que o painel enviou (nunca as imagens originais do site)
    if ($caminho && strpos($caminho, URL_UPLOAD) === 0 && basename($caminho) === substr($caminho, strlen(URL_UPLOAD))) {
        @unlink(PASTA_UPLOAD . '/' . basename($caminho));
    }
}

function csv_seguro($v): string
{
    $v = (string) $v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;   // evita fórmulas no Excel
}

function link_whats(string $tel): string
{
    return 'https://wa.me/' . (strlen($tel) >= 12 ? $tel : '55' . ltrim($tel, '0'));
}

// ---------- Ações (POST) ----------
if ($logado && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        avisar('Sessão expirada. Tente de novo.', 'erro');
        ir('index.php');
    }
    $pdo  = conectar();
    $acao = $_POST['acao'];
    $id   = (int) ($_POST['id'] ?? 0);

    try {
        if ($acao === 'apagar_contato') {
            $pdo->prepare('DELETE FROM contatos WHERE id = ?')->execute([$id]);
            avisar('Inscrição apagada.');
            ir('index.php?aba=inscritos&excursao=' . urlencode($_POST['volta'] ?? '0'));
        }

        if ($acao === 'apagar_avaliacao') {
            $pdo->prepare('DELETE FROM avaliacoes WHERE id = ?')->execute([$id]);
            avisar('Avaliação apagada.');
            ir('index.php?aba=avaliacoes');
        }

        if ($acao === 'alternar_excursao') {
            $pdo->prepare('UPDATE excursoes SET ativa = 1 - ativa WHERE id = ?')->execute([$id]);
            avisar('Visibilidade da excursão atualizada.');
            ir('index.php?aba=excursoes');
        }

        if ($acao === 'apagar_excursao') {
            $q = $pdo->prepare('SELECT imagem FROM excursoes WHERE id = ?');
            $q->execute([$id]);
            $img = $q->fetchColumn();
            $pdo->prepare('DELETE FROM excursoes WHERE id = ?')->execute([$id]);
            apagar_imagem_enviada($img ?: null);
            avisar('Excursão apagada.');
            ir('index.php?aba=excursoes');
        }

        if ($acao === 'salvar_excursao') {
            $titulo  = limpar($_POST['titulo'] ?? '', 120);
            $resumo  = limpar($_POST['resumo'] ?? '', 255);
            $data    = trim($_POST['data_inicio'] ?? '');
            $dias    = (int) ($_POST['dias'] ?? 1);
            $preco   = filter_var(str_replace(',', '.', trim($_POST['preco'] ?? '')), FILTER_VALIDATE_FLOAT);
            $duracao = limpar($_POST['duracao'] ?? '', 80);
            $inclui  = implode("\n", array_filter(array_map(fn($l) => limpar($l, 120), preg_split('/\R/', (string) ($_POST['inclui'] ?? '')))));

            $dt = DateTime::createFromFormat('Y-m-d', $data);
            $erros = [];
            if (mb_strlen($titulo) < 2)                        $erros[] = 'Informe o nome da excursão.';
            if ($resumo === '')                                $erros[] = 'Escreva um resumo curto.';
            if (!$dt || $dt->format('Y-m-d') !== $data)        $erros[] = 'Data inválida.';
            if ($dias < 1 || $dias > 30)                       $erros[] = 'Dias deve ser de 1 a 30.';
            if ($preco === false || $preco < 0 || $preco > 99999) $erros[] = 'Informe um valor válido.';
            if ($duracao === '')                               $erros[] = 'Informe a duração (ex.: 1 dia).';
            if ($inclui === '')                                $erros[] = 'Liste o que está incluído (um item por linha).';

            $antiga = null;
            if ($id > 0) {
                $q = $pdo->prepare('SELECT imagem FROM excursoes WHERE id = ?');
                $q->execute([$id]);
                $antiga = $q->fetchColumn();
                if ($antiga === false) $erros[] = 'Excursão não encontrada.';
            }

            $nova = null;
            if (!$erros) {
                try { $nova = guardar_imagem($_FILES['imagem'] ?? []); }
                catch (RuntimeException $e) { $erros[] = $e->getMessage(); }
            }

            if ($erros) {
                $_SESSION['form_excursao'] = $_POST;
                avisar(implode(' ', $erros), 'erro');
                ir('index.php?aba=excursoes' . ($id > 0 ? '&editar=' . $id : '') . '#form');
            }

            if ($id > 0) {
                $imagem = $nova ?? $antiga;
                $pdo->prepare('UPDATE excursoes SET titulo=?, resumo=?, data_inicio=?, dias=?, preco=?, duracao=?, inclui=?, imagem=? WHERE id=?')
                    ->execute([$titulo, $resumo, $data, $dias, $preco, $duracao, $inclui, $imagem, $id]);
                if ($nova) apagar_imagem_enviada($antiga ?: null);
                avisar('Excursão atualizada.');
            } else {
                $pdo->prepare('INSERT INTO excursoes (titulo, resumo, data_inicio, dias, preco, duracao, inclui, imagem) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$titulo, $resumo, $data, $dias, $preco, $duracao, $inclui, $nova ?? IMAGEM_PADRAO]);
                avisar('Excursão cadastrada! Já aparece no site.');
            }
            unset($_SESSION['form_excursao']);
            ir('index.php?aba=excursoes');
        }
    } catch (Throwable $e) {
        error_log('admin: ' . $e->getMessage());
        avisar('Algo deu errado ao salvar. Veja o log do Apache.', 'erro');
        ir('index.php?aba=' . $aba);
    }
}

// ---------- Exportar inscritos (CSV) ----------
function consultar_inscritos(PDO $pdo, string $filtro): array
{
    $sql = "SELECT c.*, e.titulo AS excursao, e.data_inicio FROM contatos c
            LEFT JOIN excursoes e ON e.id = c.excursao_id";
    $params = [];
    if ($filtro === 'sem') {
        $sql .= ' WHERE c.excursao_id IS NULL';
    } elseif ((int) $filtro > 0) {
        $sql .= ' WHERE c.excursao_id = ?';
        $params[] = (int) $filtro;
    }
    $sql .= ' ORDER BY c.criado_em DESC, c.id DESC LIMIT 1000';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

$filtro = (string) ($_GET['excursao'] ?? '0');
if ($filtro !== 'sem') $filtro = (string) max(0, (int) $filtro);

if ($logado && $aba === 'inscritos' && isset($_GET['csv'])) {
    $linhas = consultar_inscritos(conectar(), $filtro);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inscritos-xuxa-viagens.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Data do pedido', 'Nome', 'Telefone', 'E-mail', 'Excursão', 'Data da excursão', 'Pessoas', 'Mensagem', 'Canal'], ';');
    foreach ($linhas as $c) {
        fputcsv($out, array_map('csv_seguro', [
            date('d/m/Y H:i', strtotime($c['criado_em'])), $c['nome'], $c['telefone'], $c['email'],
            $c['excursao'] ?? 'Não escolheu', $c['data_inicio'] ? date('d/m/Y', strtotime($c['data_inicio'])) : '',
            $c['pessoas'], $c['mensagem'], $c['canal'],
        ]), ';');
    }
    fclose($out);
    exit;
}

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex" />
  <title>Painel — Xuxa Viagens & Excursões</title>
  <link rel="icon" type="image/svg+xml" href="../img/favicon.svg" />
  <link rel="stylesheet" href="../css/style.css" />
  <link rel="stylesheet" href="admin.css" />
</head>
<body class="admin">
<header>
  <div class="container header-conteudo">
    <span class="logo">Painel · Xuxa Viagens & Excursões</span>
    <?php if ($logado): ?>
      <nav class="menu-admin">
        <a href="index.php?aba=inscritos" <?= $aba === 'inscritos' ? 'class="ativo"' : '' ?>>Inscritos</a>
        <a href="index.php?aba=excursoes" <?= $aba === 'excursoes' ? 'class="ativo"' : '' ?>>Excursões</a>
        <a href="index.php?aba=avaliacoes" <?= $aba === 'avaliacoes' ? 'class="ativo"' : '' ?>>Avaliações</a>
        <a href="../index.html" target="_blank" rel="noopener">Ver site</a>
        <a href="index.php?sair=1">Sair</a>
      </nav>
    <?php endif; ?>
  </div>
</header>

<main class="container">
<?php if ($aviso): ?><p class="aviso-admin <?= h($aviso[1]) ?>" role="status"><?= h($aviso[0]) ?></p><?php endif; ?>

<?php if (!$logado): ?>
  <h2>Entrar</h2>
  <form method="post" class="form-admin-login">
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" required autofocus />
    <?php if ($erroLogin): ?><p class="msg-erro"><?= h($erroLogin) ?></p><?php endif; ?>
    <button class="botao" type="submit">Entrar</button>
  </form>

<?php elseif ($aba === 'inscritos'):
  $pdo = conectar();
  $resumo = $pdo->query(
    "SELECT e.id, e.titulo, e.data_inicio, e.ativa, COUNT(c.id) AS pedidos, COALESCE(SUM(c.pessoas), 0) AS pessoas
     FROM excursoes e LEFT JOIN contatos c ON c.excursao_id = e.id
     GROUP BY e.id, e.titulo, e.data_inicio, e.ativa
     ORDER BY e.data_inicio ASC"
  )->fetchAll();
  $semEscolha = (int) $pdo->query('SELECT COUNT(*) FROM contatos WHERE excursao_id IS NULL')->fetchColumn();
  $inscritos = consultar_inscritos($pdo, $filtro);
  $totalPessoas = array_sum(array_map(fn($c) => (int) $c['pessoas'], $inscritos));
?>
  <h2>Inscritos por viagem</h2>

  <div class="resumo-viagens">
    <?php foreach ($resumo as $r): ?>
      <a class="resumo-card <?= $filtro === (string) $r['id'] ? 'ativo' : '' ?>" href="index.php?aba=inscritos&amp;excursao=<?= (int) $r['id'] ?>">
        <strong><?= h($r['titulo']) ?></strong>
        <span><?= h(date('d/m/Y', strtotime($r['data_inicio']))) ?><?= $r['ativa'] ? '' : ' · oculta' ?></span>
        <span class="numero"><?= (int) $r['pessoas'] ?> pessoa(s)</span>
        <span><?= (int) $r['pedidos'] ?> pedido(s)</span>
      </a>
    <?php endforeach; ?>
    <?php if ($semEscolha): ?>
      <a class="resumo-card <?= $filtro === 'sem' ? 'ativo' : '' ?>" href="index.php?aba=inscritos&amp;excursao=sem">
        <strong>Sem excursão escolhida</strong>
        <span class="numero"><?= $semEscolha ?> pedido(s)</span>
      </a>
    <?php endif; ?>
  </div>

  <div class="barra-acoes">
    <form method="get" class="filtro-admin">
      <input type="hidden" name="aba" value="inscritos" />
      <label for="f-exc">Mostrar:</label>
      <select id="f-exc" name="excursao" onchange="this.form.submit()">
        <option value="0">Todas as excursões</option>
        <?php foreach ($resumo as $r): ?>
          <option value="<?= (int) $r['id'] ?>" <?= $filtro === (string) $r['id'] ? 'selected' : '' ?>><?= h($r['titulo']) ?> — <?= h(date('d/m/Y', strtotime($r['data_inicio']))) ?></option>
        <?php endforeach; ?>
        <option value="sem" <?= $filtro === 'sem' ? 'selected' : '' ?>>Sem excursão escolhida</option>
      </select>
    </form>
    <a class="botao-detalhes botao-link" href="index.php?aba=inscritos&amp;excursao=<?= h($filtro) ?>&amp;csv=1">Baixar planilha (CSV)</a>
  </div>

  <p><strong><?= count($inscritos) ?></strong> pedido(s) · <strong><?= $totalPessoas ?></strong> pessoa(s) na lista abaixo.</p>

  <?php if (!$inscritos): ?><p>Nenhum pedido ainda.</p>
  <?php else: ?>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Data do pedido</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>Excursão</th><th>Pessoas</th><th>Mensagem</th><th>Canal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($inscritos as $c): ?>
      <tr>
        <td><?= h(date('d/m/Y H:i', strtotime($c['criado_em']))) ?></td>
        <td><?= h($c['nome']) ?></td>
        <td><a href="<?= h(link_whats($c['telefone'])) ?>" target="_blank" rel="noopener"><?= h($c['telefone']) ?></a></td>
        <td><?= h($c['email']) ?></td>
        <td><?= $c['excursao'] ? h($c['excursao']) . '<br><small>' . h(date('d/m/Y', strtotime($c['data_inicio']))) . '</small>' : '—' ?></td>
        <td><?= (int) $c['pessoas'] ?></td>
        <td><?= h($c['mensagem']) ?></td>
        <td><?= h($c['canal']) ?><?= $c['canal'] === 'email' ? ($c['email_enviado'] ? ' ✓' : ' (e-mail não saiu)') : '' ?></td>
        <td>
          <form method="post" onsubmit="return confirm('Apagar este pedido?')">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="acao" value="apagar_contato" />
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>" />
            <input type="hidden" name="volta" value="<?= h($filtro) ?>" />
            <button class="botao-detalhes">Apagar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>

<?php elseif ($aba === 'excursoes'):
  $pdo = conectar();
  $lista = $pdo->query('SELECT * FROM excursoes ORDER BY data_inicio DESC, id DESC')->fetchAll();
  $editando = null;
  if (isset($_GET['editar'])) {
      $q = $pdo->prepare('SELECT * FROM excursoes WHERE id = ?');
      $q->execute([(int) $_GET['editar']]);
      $editando = $q->fetch() ?: null;
  }
  // se a validação falhou, reaproveita o que a pessoa digitou
  $sobra = $_SESSION['form_excursao'] ?? null;
  unset($_SESSION['form_excursao']);
  $v = fn(string $campo, $padrao = '') => $sobra[$campo] ?? ($editando[$campo] ?? $padrao);
?>
  <h2>Excursões</h2>
  <p>Excursões <strong>ativas</strong> aparecem no site. Para tirar uma do site sem perder os pedidos e avaliações, use <strong>Ocultar</strong>.</p>

  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Foto</th><th>Excursão</th><th>Data</th><th>Valor</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $e): ?>
      <tr>
        <td><img class="mini" src="../<?= h($e['imagem']) ?>" alt="" /></td>
        <td><strong><?= h($e['titulo']) ?></strong><br><small><?= h($e['duracao']) ?></small></td>
        <td><?= h(date('d/m/Y', strtotime($e['data_inicio']))) ?><?= (int) $e['dias'] > 1 ? '<br><small>' . (int) $e['dias'] . ' dias</small>' : '' ?></td>
        <td>R$ <?= number_format((float) $e['preco'], 2, ',', '.') ?></td>
        <td><?= $e['ativa'] ? 'No site' : 'Oculta' ?></td>
        <td class="acoes-linha">
          <a class="botao-detalhes botao-link" href="index.php?aba=excursoes&amp;editar=<?= (int) $e['id'] ?>#form">Editar</a>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="acao" value="alternar_excursao" />
            <input type="hidden" name="id" value="<?= (int) $e['id'] ?>" />
            <button class="botao-detalhes"><?= $e['ativa'] ? 'Ocultar' : 'Mostrar' ?></button>
          </form>
          <form method="post" onsubmit="return confirm('Apagar esta excursão? As avaliações dela serão apagadas e os pedidos ficarão sem excursão. Prefira Ocultar se tiver dúvida.')">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="acao" value="apagar_excursao" />
            <input type="hidden" name="id" value="<?= (int) $e['id'] ?>" />
            <button class="botao-detalhes perigo">Apagar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>

  <h3 id="form" class="titulo-form"><?= $editando ? 'Editar excursão' : 'Adicionar nova excursão' ?></h3>
  <form method="post" enctype="multipart/form-data" class="formulario form-admin">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
    <input type="hidden" name="acao" value="salvar_excursao" />
    <input type="hidden" name="id" value="<?= $editando ? (int) $editando['id'] : 0 ?>" />

    <div class="campo">
      <label for="x-titulo">Nome da excursão *</label>
      <input type="text" id="x-titulo" name="titulo" maxlength="120" required value="<?= h($v('titulo')) ?>" />
    </div>
    <div class="campo">
      <label for="x-resumo">Resumo curto * (aparece no card)</label>
      <input type="text" id="x-resumo" name="resumo" maxlength="255" required value="<?= h($v('resumo')) ?>" />
    </div>
    <div class="grade-form">
      <div class="campo">
        <label for="x-data">Data de saída *</label>
        <input type="date" id="x-data" name="data_inicio" required value="<?= h($v('data_inicio')) ?>" />
      </div>
      <div class="campo">
        <label for="x-dias">Quantos dias? *</label>
        <input type="number" id="x-dias" name="dias" min="1" max="30" required value="<?= h($v('dias', 1)) ?>" />
      </div>
      <div class="campo">
        <label for="x-preco">Valor (R$) *</label>
        <input type="number" id="x-preco" name="preco" min="0" step="0.01" required value="<?= h($v('preco')) ?>" />
      </div>
      <div class="campo">
        <label for="x-duracao">Duração (texto) *</label>
        <input type="text" id="x-duracao" name="duracao" maxlength="80" required placeholder="Ex.: 1 dia (saída e retorno no mesmo dia)" value="<?= h($v('duracao')) ?>" />
      </div>
    </div>
    <div class="campo">
      <label for="x-inclui">O que está incluído * (um item por linha)</label>
      <textarea id="x-inclui" name="inclui" rows="4" required placeholder="Ônibus ida e volta&#10;Guia local&#10;Seguro viagem"><?= h($v('inclui')) ?></textarea>
    </div>
    <div class="campo">
      <label for="x-imagem">Foto da excursão (JPG, PNG ou WEBP, até 3 MB)</label>
      <?php if ($editando): ?>
        <img class="previa" src="../<?= h($editando['imagem']) ?>" alt="Foto atual" />
        <small>Deixe em branco para manter a foto atual.</small>
      <?php else: ?>
        <small>Se não enviar, o site usa uma imagem padrão.</small>
      <?php endif; ?>
      <input type="file" id="x-imagem" name="imagem" accept="image/jpeg,image/png,image/webp" />
    </div>

    <button class="botao botao-form" type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar excursão' ?></button>
    <?php if ($editando): ?><a class="botao-detalhes botao-link" href="index.php?aba=excursoes">Cancelar</a><?php endif; ?>
  </form>

<?php else:
  $avals = conectar()->query(
    "SELECT a.*, e.titulo AS excursao FROM avaliacoes a
     JOIN excursoes e ON e.id = a.excursao_id
     ORDER BY a.criada_em DESC, a.id DESC LIMIT 200"
  )->fetchAll(); ?>
  <h2>Avaliações (<?= count($avals) ?>)</h2>
  <?php if (!$avals): ?><p>Nenhuma avaliação ainda.</p><?php else: ?>
  <div class="tabela-rolagem">
  <table>
    <thead><tr><th>Data</th><th>Excursão</th><th>Nome</th><th>Nota</th><th>Comentário</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($avals as $a): ?>
      <tr>
        <td><?= h(date('d/m/Y H:i', strtotime($a['criada_em']))) ?></td>
        <td><?= h($a['excursao']) ?></td>
        <td><?= h($a['nome']) ?></td>
        <td><?= (int) $a['nota'] ?>/5</td>
        <td><?= h($a['comentario']) ?></td>
        <td>
          <form method="post" onsubmit="return confirm('Apagar esta avaliação?')">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="acao" value="apagar_avaliacao" />
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>" />
            <button class="botao-detalhes">Apagar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
