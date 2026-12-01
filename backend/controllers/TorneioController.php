<?php
declare(strict_types=1);

const TORNEIO_STATUS = ['aberto', 'em_andamento', 'finalizado', 'cancelado'];

function validarDadosTorneio(array $dados): array
{
    exigirCampos($dados, [
        'nome' => 'nome',
        'esporte' => 'esporte',
        'data_inicio' => 'data de início',
        'data_fim' => 'data de término',
        'local_torneio' => 'local do torneio'
    ]);

    $inicio = validarData((string) $dados['data_inicio'], 'data de início');
    $fim = validarData((string) $dados['data_fim'], 'data de término');

    if ($fim < $inicio) {
        resposta(['erro' => 'Data final não pode ser anterior à inicial.'], 400);
    }

    return [
        'nome' => trim((string) $dados['nome']),
        'esporte' => trim((string) $dados['esporte']),
        'data_inicio' => $inicio,
        'data_fim' => $fim,
        'local_torneio' => trim((string) $dados['local_torneio']),
        'descricao' => trim((string) ($dados['descricao'] ?? '')) ?: null,
        'status' => !empty($dados['status'])
            ? validarEnum((string) $dados['status'], TORNEIO_STATUS, 'status')
            : 'aberto'
    ];
}

function listarTorneios(PDO $pdo): never
{
    $condicoes = [];
    $params = [];

    if (!empty($_GET['status'])) {
        $condicoes[] = 't.status = :status';
        $params['status'] = validarEnum($_GET['status'], TORNEIO_STATUS, 'status');
    }

    if (!empty($_GET['esporte'])) {
        $condicoes[] = 'LOWER(t.esporte) LIKE LOWER(:esporte)';
        $params['esporte'] = '%' . trim($_GET['esporte']) . '%';
    }

    if (!empty($_GET['busca'])) {
        $condicoes[] = '(LOWER(t.nome) LIKE LOWER(:busca) OR LOWER(t.esporte) LIKE LOWER(:busca) OR LOWER(t.local_torneio) LIKE LOWER(:busca))';
        $params['busca'] = '%' . trim($_GET['busca']) . '%';
    }

    $where = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

    $sql = "SELECT t.*,
            (SELECT COUNT(*) FROM equipes e WHERE e.torneio_id = t.id) AS total_equipes,
            (SELECT COUNT(*) FROM partidas p WHERE p.torneio_id = t.id) AS total_partidas
            FROM torneios t $where ORDER BY t.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    resposta($stmt->fetchAll());
}

function buscarTorneio(PDO $pdo, int $id): never
{
    $sql = "SELECT t.*,
            (SELECT COUNT(*) FROM equipes e WHERE e.torneio_id = t.id) AS total_equipes,
            (SELECT COUNT(*) FROM partidas p WHERE p.torneio_id = t.id) AS total_partidas
            FROM torneios t WHERE t.id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $torneio = $stmt->fetch();

    if (!$torneio) resposta(['erro' => 'Torneio não encontrado.'], 404);

    resposta($torneio);
}

function criarTorneio(PDO $pdo): never
{
    $dados = validarDadosTorneio(lerCorpoJson());

    try {
        $sql = "INSERT INTO torneios
                (nome, esporte, data_inicio, data_fim, local_torneio, descricao, status)
                VALUES (:nome, :esporte, :data_inicio, :data_fim, :local_torneio, :descricao, :status)
                RETURNING *";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);
        $torneio = $stmt->fetch();

        $torneio['total_equipes'] = 0;
        $torneio['total_partidas'] = 0;

        resposta(['mensagem' => 'Torneio cadastrado com sucesso.', 'torneio' => $torneio], 201);
    } catch (PDOException $e) {
        tratarErroBanco($e);
    }
}

function atualizarTorneio(PDO $pdo, int $id): never
{
    $dados = validarDadosTorneio(lerCorpoJson());
    $dados['id'] = $id;

    try {
        $sql = "UPDATE torneios SET
                nome = :nome, esporte = :esporte,
                data_inicio = :data_inicio, data_fim = :data_fim,
                local_torneio = :local_torneio,
                descricao = :descricao, status = :status
                WHERE id = :id RETURNING *";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);
        $torneio = $stmt->fetch();

        if (!$torneio) resposta(['erro' => 'Torneio não encontrado.'], 404);

        resposta(['mensagem' => 'Torneio atualizado com sucesso.', 'torneio' => $torneio]);
    } catch (PDOException $e) {
        tratarErroBanco($e);
    }
}

function excluirTorneio(PDO $pdo, int $id): never
{
    $stmt = $pdo->prepare('DELETE FROM torneios WHERE id = :id RETURNING id');
    $stmt->execute(['id' => $id]);

    if (!$stmt->fetch()) resposta(['erro' => 'Torneio não encontrado.'], 404);

    resposta(['mensagem' => 'Torneio excluído com sucesso.']);
}

function classificacaoTorneio(PDO $pdo, int $torneioId): never
{
    $stmt = $pdo->prepare('SELECT id, nome, esporte, status FROM torneios WHERE id = :id');
    $stmt->execute(['id' => $torneioId]);
    $torneio = $stmt->fetch();

    if (!$torneio) resposta(['erro' => 'Torneio não encontrado.'], 404);

    $sql = "WITH resultados AS (
        SELECT equipe_casa_id AS equipe_id, placar_casa AS gp, placar_visitante AS gc,
            CASE WHEN placar_casa > placar_visitante THEN 1 ELSE 0 END AS v,
            CASE WHEN placar_casa = placar_visitante THEN 1 ELSE 0 END AS e,
            CASE WHEN placar_casa < placar_visitante THEN 1 ELSE 0 END AS d
        FROM partidas
        WHERE torneio_id = :torneio_id AND status = 'finalizada'

        UNION ALL

        SELECT equipe_visitante_id, placar_visitante, placar_casa,
            CASE WHEN placar_visitante > placar_casa THEN 1 ELSE 0 END,
            CASE WHEN placar_visitante = placar_casa THEN 1 ELSE 0 END,
            CASE WHEN placar_visitante < placar_casa THEN 1 ELSE 0 END
        FROM partidas
        WHERE torneio_id = :torneio_id AND status = 'finalizada'
    )
    SELECT eq.id AS equipe_id, eq.nome AS equipe_nome, eq.responsavel,
        COUNT(r.equipe_id) AS jogos,
        COALESCE(SUM(r.v), 0) AS vitorias,
        COALESCE(SUM(r.e), 0) AS empates,
        COALESCE(SUM(r.d), 0) AS derrotas,
        COALESCE(SUM(r.gp), 0) AS gols_pro,
        COALESCE(SUM(r.gc), 0) AS gols_contra,
        COALESCE(SUM(r.gp) - SUM(r.gc), 0) AS saldo_gols,
        COALESCE(SUM(r.v) * 3 + SUM(r.e), 0) AS pontos
    FROM equipes eq
    LEFT JOIN resultados r ON r.equipe_id = eq.id
    WHERE eq.torneio_id = :torneio_id
    GROUP BY eq.id, eq.nome, eq.responsavel
    ORDER BY pontos DESC, vitorias DESC, saldo_gols DESC, gols_pro DESC, eq.nome";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['torneio_id' => $torneioId]);

    resposta([
        'torneio' => $torneio,
        'classificacao' => $stmt->fetchAll()
    ]);
}
