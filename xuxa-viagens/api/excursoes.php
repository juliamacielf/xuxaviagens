<?php
// Lista as excursões ativas, já com a nota média e o total de avaliações
require_once __DIR__ . '/conexao.php';

try {
    $sql = "SELECT e.id, e.titulo, e.resumo, e.data_inicio, e.dias, e.preco, e.duracao, e.inclui, e.imagem,
                   (SELECT ROUND(AVG(a.nota), 1) FROM avaliacoes a WHERE a.excursao_id = e.id) AS media_nota,
                   (SELECT COUNT(*) FROM avaliacoes a WHERE a.excursao_id = e.id) AS total_avaliacoes
            FROM excursoes e
            WHERE e.ativa = 1
            ORDER BY e.data_inicio ASC";
    $linhas = conectar()->query($sql)->fetchAll();
} catch (Throwable $e) {
    error_log('excursoes.php: ' . $e->getMessage());
    erro('Não foi possível carregar as excursões agora.', 500);
}

foreach ($linhas as &$l) {
    $l['id']               = (int) $l['id'];
    $l['dias']             = (int) $l['dias'];
    $l['preco']            = (float) $l['preco'];
    $l['media_nota']       = $l['media_nota'] !== null ? (float) $l['media_nota'] : null;
    $l['total_avaliacoes'] = (int) $l['total_avaliacoes'];
    $l['inclui']           = array_values(array_filter(array_map('trim', preg_split('/\R/', $l['inclui']))));
}
unset($l);

responder(['ok' => true, 'excursoes' => $linhas]);
