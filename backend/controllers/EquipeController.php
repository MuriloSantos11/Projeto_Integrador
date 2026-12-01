<?php
declare(strict_types=1);

function validarDadosEquipe(PDO $pdo, array $dados): array
{
    exigirCampos($dados, [
        'nome' => 'nome da equipe',
        'torneio_id' => 'torneio',
        'responsavel' => 'responsável'
    ]);

    $torneioId = exigirInteiroPositivo($dados['torneio_id'], 'torneio');

    $stmt = $pdo->prepare('SELECT id FROM torneios WHERE id = :id');
    $stmt->execute(['id' => $torneioId]);

    if (!$stmt->fetch()) {
        resposta(['erro' => 'Torneio informado não existe.'], 404);
    }

    $email = trim((string) ($dados['email'] ?? ''));

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        resposta(['erro' => 'E-mail inválido.'], 400);
    }

    return [
        'nome' => trim((string) $dados['nome']),
        'torneio_id' => $torneioId,
        'responsavel' => trim((string) $dados['responsavel']),
        'telefone' => trim((string) ($dados['telefone'] ?? '')) ?: null,
        'email' => $email ?: null
    ];
}

function listarEquipes(PDO $pdo, ?int $torneioIdFiltro = null): never
{
    $condicoes = [];
    $params = [];

    $torneioId = $torneioIdFiltro ?? ($_GET['torneio_id'] ?? null);

    if ($torneioId !== null && $torneioId !== '') {
        $condicoes[] = 'e.torneio_id = :torneio_id';
        $params['torneio_id'] = exigirInteiroPositivo($torneioId, 'torneio');
    }

    if (!empty($_GET['busca'])) {
        $condicoes[] = '(LOWER(e.nome) LIKE LOWER(:busca) OR LOWER(e.responsavel) LIKE LOWER(:busca))';
        $params['busca'] = '%' . trim($_GET['busca']) . '%';
    }

    $where = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

    $sql = "SELECT e.*, t.nome AS torneio_nome, t.esporte AS torneio_esporte
            FROM equipes e
            INNER JOIN torneios t ON t.id = e.torneio_id
            $where ORDER BY e.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    resposta($stmt->fetchAll());
}

function buscarEquipe(PDO $pdo, int $id): never
{
    $sql = "SELECT e.*, t.nome AS torneio_nome, t.esporte AS torneio_esporte
            FROM equipes e
            INNER JOIN torneios t ON t.id = e.torneio_id
            WHERE e.id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $equipe = $stmt->fetch();

    if (!$equipe) resposta(['erro' => 'Equipe não encontrada.'], 404);

    resposta($equipe);
}

function criarEquipe(PDO $pdo): never
{
    $dados = validarDadosEquipe($pdo, lerCorpoJson());

    try {
        $sql = "INSERT INTO equipes (nome, torneio_id, responsavel, telefone, email)
                VALUES (:nome, :torneio_id, :responsavel, :telefone, :email)
                RETURNING *";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);

        resposta([
            'mensagem' => 'Equipe cadastrada com sucesso.',
            'equipe' => $stmt->fetch()
        ], 201);
    } catch (PDOException $e) {
        tratarErroBanco($e, [
            '23505' => 'Já existe uma equipe com esse nome neste torneio.'
        ]);
    }
}

function atualizarEquipe(PDO $pdo, int $id): never
{
    $dados = validarDadosEquipe($pdo, lerCorpoJson());
    $dados['id'] = $id;

    try {
        $sql = "UPDATE equipes SET nome = :nome, torneio_id = :torneio_id,
                responsavel = :responsavel, telefone = :telefone, email = :email
                WHERE id = :id RETURNING *";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);
        $equipe = $stmt->fetch();

        if (!$equipe) resposta(['erro' => 'Equipe não encontrada.'], 404);

        resposta([
            'mensagem' => 'Equipe atualizada com sucesso.',
            'equipe' => $equipe
        ]);
    } catch (PDOException $e) {
        tratarErroBanco($e, [
            '23505' => 'Já existe uma equipe com esse nome neste torneio.',
            '23503' => 'Não é possível alterar o torneio de uma equipe que possui partidas.'
        ]);
    }
}

function excluirEquipe(PDO $pdo, int $id): never
{
    try {
        $stmt = $pdo->prepare('DELETE FROM equipes WHERE id = :id RETURNING id');
        $stmt->execute(['id' => $id]);

        if (!$stmt->fetch()) resposta(['erro' => 'Equipe não encontrada.'], 404);

        resposta(['mensagem' => 'Equipe excluída com sucesso.']);
    } catch (PDOException $e) {
        tratarErroBanco($e, [
            '23503' => 'Não é possível excluir esta equipe pois possui partidas vinculadas.'
        ]);
    }
}
