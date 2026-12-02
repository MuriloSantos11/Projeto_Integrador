<?php
declare(strict_types=1);

// Carrega as configurações do arquivo .env
$caminhoEnv = dirname(__DIR__, 2) . '/.env';

if (file_exists($caminhoEnv)) {
    $linhas = file($caminhoEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($linhas as $linha) {
        $linha = trim($linha);

        if ($linha === '' || str_starts_with($linha, '#')) {
            continue;
        }

        $partes = explode('=', $linha, 2);

        if (count($partes) !== 2) {
            continue;
        }

        $chave = trim($partes[0]);

        // Remove o prefixo "export " quando presente.
        if (str_starts_with($chave, 'export ')) {
            $chave = trim(substr($chave, 7));
        }

        $valor = trim($partes[1]);

        // Remove aspas simples ou duplas que envolvem o valor.
        // Ex.: DB_PASSWORD="minha_senha" deve virar minha_senha.
        if (strlen($valor) >= 2) {
            $primeiro = $valor[0];
            $ultimo = $valor[strlen($valor) - 1];

            if (($primeiro === '"' && $ultimo === '"') || ($primeiro === "'" && $ultimo === "'")) {
                $valor = substr($valor, 1, -1);
            }
        }

        if ($chave !== '' && getenv($chave) === false) {
            putenv("$chave=$valor");
            $_ENV[$chave] = $valor;
        }
    }
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '5432';
$dbname = getenv('DB_NAME') ?: 'arenasports';
$user = getenv('DB_USER') ?: 'postgres';
$password = getenv('DB_PASSWORD');

if ($password === false || $password === '') {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'erro' => 'Variável DB_PASSWORD não configurada.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'erro' => 'Erro ao conectar ao banco de dados.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
