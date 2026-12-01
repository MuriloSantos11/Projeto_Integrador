<?php
declare(strict_types=1);

function resposta(mixed $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function lerCorpoJson(): array
{
    $bruto = file_get_contents('php://input');

    if (!$bruto || !is_array($dados = json_decode($bruto, true))) {
        if (!$bruto) return [];
        resposta(['erro' => 'JSON inválido.'], 400);
    }

    return $dados;
}

function exigirCampos(array $dados, array $campos): void
{
    foreach ($campos as $campo => $rotulo) {
        if (!isset($dados[$campo]) || (is_string($dados[$campo]) && trim($dados[$campo]) === '')) {
            resposta(['erro' => "Preencha o campo {$rotulo}."], 400);
        }
    }
}

function validarData(string $data, string $rotulo): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $data);

    if (!$dt || $dt->format('Y-m-d') !== $data) {
        resposta(['erro' => "Data inválida para {$rotulo}. Use AAAA-MM-DD."], 400);
    }

    return $data;
}

function normalizarDataHora(string $valor, string $rotulo = 'data da partida'): string
{
    $valor = trim($valor);

    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $formato) {
        $dt = DateTimeImmutable::createFromFormat($formato, $valor);

        if ($dt && $dt->format($formato) === $valor) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    resposta(['erro' => "Data inválida para {$rotulo}. Use AAAA-MM-DDTHH:MM."], 400);
}

function validarEnum(string $valor, array $permitidos, string $rotulo): string
{
    if (!in_array($valor, $permitidos, true)) {
        resposta(['erro' => "Valor inválido para {$rotulo}."], 400);
    }

    return $valor;
}

function exigirInteiroPositivo(mixed $valor, string $rotulo): int
{
    if ($valor === null || $valor === '' || filter_var($valor, FILTER_VALIDATE_INT) === false) {
        resposta(['erro' => "{$rotulo} inválido."], 400);
    }

    $int = (int) $valor;

    if ($int <= 0) {
        resposta(['erro' => "{$rotulo} deve ser maior que zero."], 400);
    }

    return $int;
}

function validarPlacar(mixed $valor, string $rotulo): int
{
    if ($valor === null || $valor === '') return 0;

    if (filter_var($valor, FILTER_VALIDATE_INT) === false || $valor < 0) {
        resposta(['erro' => "{$rotulo} deve ser um inteiro maior ou igual a zero."], 400);
    }

    return (int) $valor;
}

function tratarErroBanco(PDOException $e, array $mensagens = []): never
{
    $codigo = $e->getCode();

    $erros = [
        '23505' => [$mensagens['23505'] ?? 'Registro duplicado.', 409],
        '23503' => [$mensagens['23503'] ?? 'Registro vinculado a outros dados.', 409],
        '23514' => [$mensagens['23514'] ?? 'Dados inválidos.', 400],
        '22P02' => ['Formato de dado inválido.', 400],
        '22001' => ['Texto maior que o permitido.', 400]
    ];

    [$mensagem, $status] = $erros[$codigo] ?? ['Erro interno no banco de dados.', 500];

    resposta(['erro' => $mensagem], $status);
}
