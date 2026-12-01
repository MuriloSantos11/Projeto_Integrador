<?php
declare(strict_types=1);

const PARTIDA_STATUS = ['agendada', 'em_andamento', 'finalizada', 'cancelada'];

function validarDadosPartida(PDO $pdo, array $dados): array
{
    exigirCampos($dados, [
        'torneio_id' => 'torneio',
        'equipe_casa_id' => 'equipe da casa',
        'equipe_visitante_id' => 'equipe visitante',
        'data_partida' => 'data e hora da partida'
    ]);

    $torneioId = exigirInteiroPositivo($dados['torneio_id'], 'torneio');
    $casaId = exigirInteiroPositivo($dados['equipe_casa_id'], 'equipe da casa');
    $visitanteId = exigirInteiroPositivo($dados['equipe_visitante_id'], 'equipe visitante');

    if ($casaId === $visitanteId) {
        resposta(['erro' => 'As equipes devem ser diferentes.'], 400);
    }

    $stmt = $pdo->prepare('SELECT id FROM torneios WHERE id = :id');
    $stmt->execute(['id' => $torneioId]);

    if (!$stmt->fetch()) {
        resposta(['erro' => 'Torneio informado não existe.'], 404);
    }

    $stmt = $pdo->prepare(
        'SELECT id FROM equipes WHERE torneio_id = :torneio AND id IN (:casa, :visitante)'
    );
    $stmt->execute([
        'torneio' => $torneioId,
        'casa' => $casaId,
        'visitante' => $visitanteId
    ]);

    if (count($stmt->fetchAll()) !== 2) {
        resposta(['erro' => 'As equipes devem pertencer ao torneio selecionado.'], 400);
    }

    return [
        'torneio_id' => $torneioId,
        'equipe_casa_id' => $casaId,
        'equipe_visitante_id' => $visitanteId,
        'data_partida' => normalizarDataHora((string) $dados['data_partida']),
        'placar_casa' => validarPlacar($dados['placar_casa'] ?? 0, 'placar da casa'),
        'placar_visitante' => validarPlacar($dados['placar_visitante'] ?? 0, 'placar visitante'),
        'status' => !empty($dados['status'])
            ? validarEnum($dados['status'], PARTIDA_STATUS, 'status')
            : 'agendada'
    ];
}

function listarPartidas(PDO $pdo, ?int $torneioIdFiltro = null): never
{
    $condicoes = [];
    $params = [];

    $torneioId = $torneioIdFiltro ?? ($_GET['torneio_id'] ?? null);

    if ($torneioId !== null && $torneioId !== '') {
        $condicoes[] = 'p.torneio_id = :torneio';
        $params['torneio'] = exigirInteiroPositivo($torneioId, 'torneio');
    }

    if (!empty($_GET['status'])) {
        $condicoes[] = 'p.status = :status';
        $params['status'] = validarEnum($_GET['status'], PARTIDA_STATUS, 'status');
    }

    if (!empty($_GET['equipe_id'])) {
        $condicoes[] = '(p.equipe_casa_id = :equipe_casa OR p.equipe_visitante_id = :equipe_visitante)';
        $equipeId = exigirInteiroPositivo($_GET['equipe_id'], 'equipe');
        $params['equipe_casa'] = $equipeId;
        $params['equipe_visitante'] = $equipeId;
    }

    $where = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

    $sql = "SELECT p.*, t.nome AS torneio_nome, t.esporte AS torneio_esporte,
            ec.nome AS equipe_casa_nome, ev.nome AS equipe_visitante_nome
            FROM partidas p
            INNER JOIN torneios t ON t.id = p.torneio_id
            INNER JOIN equipes ec ON ec.id = p.equipe_casa_id
            INNER JOIN equipes ev ON ev.id = p.equipe_visitante_id
            $where ORDER BY p.data_partida DESC, p.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    resposta($stmt->fetchAll());
}

function buscarPartida(PDO $pdo, int $id): never
{
    $sql = "SELECT p.*, t.nome AS torneio_nome, t.esporte AS torneio_esporte,
            ec.nome AS equipe_casa_nome, ev.nome AS equipe_visitante_nome
            FROM partidas p
            INNER JOIN torneios t ON t.id = p.torneio_id
            INNER JOIN equipes ec ON ec.id = p.equipe_casa_id
            INNER JOIN equipes ev ON ev.id = p.equipe_visitante_id
            WHERE p.id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $partida = $stmt->fetch();

    if (!$partida) resposta(['erro' => 'Partida não encontrada.'], 404);

    resposta($partida);
}

function criarPartida(PDO $pdo): never
{
    $dados = validarDadosPartida($pdo, lerCorpoJson());

    try {
        $sql = "INSERT INTO partidas
                (torneio_id, equipe_casa_id, equipe_visitante_id, data_partida,
                 placar_casa, placar_visitante, status)
                VALUES (:torneio_id, :equipe_casa_id, :equipe_visitante_id,
                        :data_partida, :placar_casa, :placar_visitante, :status)
                RETURNING *";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);

        resposta([
            'mensagem' => 'Partida cadastrada com sucesso.',
            'partida' => $stmt->fetch()
        ], 201);
    } catch (PDOException $e) {
        tratarErroBanco($e);
    }
}

function atualizarPartida(PDO $pdo, int $id): never
{
    $dados = validarDadosPartida($pdo, lerCorpoJson());
    $dados['id'] = $id;

    try {
        $sql = "UPDATE partidas SET
                torneio_id = :torneio_id,
                equipe_casa_id = :equipe_casa_id,
                equipe_visitante_id = :equipe_visitante_id,
                data_partida = :data_partida,
                placar_casa = :placar_casa,
                placar_visitante = :placar_visitante,
                status = :status
                WHERE id = :id RETURNING *";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);
        $partida = $stmt->fetch();

        if (!$partida) resposta(['erro' => 'Partida não encontrada.'], 404);

        resposta([
            'mensagem' => 'Partida atualizada com sucesso.',
            'partida' => $partida
        ]);
    } catch (PDOException $e) {
        tratarErroBanco($e);
    }
}

function atualizarPlacarPartida(PDO $pdo, int $id): never
{
    $dados = lerCorpoJson();

    $casa = validarPlacar($dados['placar_casa'] ?? null, 'placar da casa');
    $visitante = validarPlacar($dados['placar_visitante'] ?? null, 'placar visitante');

    $stmt = $pdo->prepare('SELECT status FROM partidas WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $partida = $stmt->fetch();

    if (!$partida) resposta(['erro' => 'Partida não encontrada.'], 404);

    $status = !empty($dados['status'])
        ? validarEnum($dados['status'], PARTIDA_STATUS, 'status')
        : $partida['status'];

    $stmt = $pdo->prepare(
        'UPDATE partidas SET placar_casa = :casa, placar_visitante = :visitante,
         status = :status WHERE id = :id RETURNING *'
    );
    $stmt->execute([
        'id' => $id,
        'casa' => $casa,
        'visitante' => $visitante,
        'status' => $status
    ]);

    resposta([
        'mensagem' => 'Placar atualizado com sucesso.',
        'partida' => $stmt->fetch()
    ]);
}

function excluirPartida(PDO $pdo, int $id): never
{
    $stmt = $pdo->prepare('DELETE FROM partidas WHERE id = :id RETURNING id');
    $stmt->execute(['id' => $id]);

    if (!$stmt->fetch()) resposta(['erro' => 'Partida não encontrada.'], 404);

    resposta(['mensagem' => 'Partida excluída com sucesso.']);
}
