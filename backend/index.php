<?php
declare(strict_types=1);

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Permite servir as páginas e arquivos estáticos do frontend pelo servidor embutido do PHP.
if ($metodo === 'GET') {
    $frontendRoot = realpath(__DIR__ . '/../frontend');
    if ($frontendRoot !== false) {
        $rotaArquivo = $caminho === '/' ? '/index.html' : $caminho;
        if (preg_match('#^/(index|torneios|equipes|partidas|classificacao)\.html$#', $rotaArquivo)
            || preg_match('#^/(css|js|img)/[a-zA-Z0-9._-]+$#', $rotaArquivo)
        ) {
            $arquivo = realpath($frontendRoot . $rotaArquivo);
            if ($arquivo !== false && str_starts_with($arquivo, $frontendRoot) && is_file($arquivo)) {
                $ext = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
                $mimes = [
                    'html' => 'text/html; charset=utf-8',
                    'css'  => 'text/css; charset=utf-8',
                    'js'   => 'application/javascript; charset=utf-8',
                    'png'  => 'image/png',
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'svg'  => 'image/svg+xml',
                ];
                if (isset($mimes[$ext])) {
                    header('Content-Type: ' . $mimes[$ext]);
                    readfile($arquivo);
                    exit;
                }
            }
        }
    }
}

require_once __DIR__ . '/routes/api.php';
