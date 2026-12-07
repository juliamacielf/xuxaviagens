<?php
// GET  ?excursao_id=1  -> lista avaliações (sem o parâmetro, lista de todas as excursões)
// POST (JSON)          -> registra uma nova avaliação
require_once __DIR__ . '/conexao.php';

$pdo = conectar();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = isset($_GET['excursao_id']) ? (int) $_GET['excursao_id'] : 0;

        $sql = "SELECT a.id, a.excursao_id, e.titulo AS excursao, a.nome, a.nota, a.comentario, a.criada_em
                FROM avaliacoes a
                JOIN excursoes e ON e.id = a.excursao_id";
        $params = [];
        if ($id > 0) {
            $sql .= " WHERE a.excursao_id = ?";
            $params[] = $id;
        }
        $sql .= " ORDER BY a.criada_em DESC, a.id DESC LIMIT 50";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $lista = $stmt->fetchAll();
        foreach ($lista as &$l) {
            $l['id']          = (int) $l['id'];
            $l['excursao_id'] = (int) $l['excursao_id'];
            $l['nota']        = (int) $l['nota'];
        }
        unset($l);

        responder(['ok' => true, 'avaliacoes' => $lista]);
    }

    exigir_post();
    $d = ler_json();

    // Campo-isca: pessoas não veem, robôs preenchem
    if (!empty($d['site'])) {
        responder(['ok' => true]);
    }

    $excursaoId = (int) ($d['excursao_id'] ?? 0);
    $nome       = limpar($d['nome'] ?? '', 80);
    $nota       = (int) ($d['nota'] ?? 0);
    $comentario = limpar($d['comentario'] ?? '', 500);

    if ($excursaoId <= 0)               erro('Escolha a excursão que você fez.');
    if (mb_strlen($nome) < 2)           erro('Informe seu nome.');
    if ($nota < 1 || $nota > 5)         erro('Escolha uma nota de 1 a 5 estrelas.');
    if (mb_strlen($comentario) < 5)     erro('Escreva um comentário com pelo menos 5 letras.');

    $existe = $pdo->prepare('SELECT COUNT(*) FROM excursoes WHERE id = ?');
    $existe->execute([$excursaoId]);
    if (!$existe->fetchColumn()) erro('Excursão não encontrada.', 404);

    limitar_envio('ultima_avaliacao');

    $ins = $pdo->prepare('INSERT INTO avaliacoes (excursao_id, nome, nota, comentario) VALUES (?, ?, ?, ?)');
    $ins->execute([$excursaoId, $nome, $nota, $comentario]);

    responder(['ok' => true, 'mensagem' => 'Obrigado pela avaliação!'], 201);
} catch (Throwable $e) {
    error_log('avaliacoes.php: ' . $e->getMessage());
    erro('Erro ao processar a avaliação.', 500);
}
