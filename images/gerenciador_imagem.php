<?php

function handleImageUpload(&$erro, $campo = 'imagem_receita_blob', $limiteTamanho = null)
{
    $arquivo = $_FILES[$campo] ?? null;

    if (!$arquivo || !isset($arquivo['error'])) {
        $erro .= 'O envio não incluiu um arquivo de imagem.';
        return null;
    }

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $errosUpload = [
            UPLOAD_ERR_INI_SIZE => 'A imagem excede o limite definido pelo PHP (upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE => 'A imagem excede o limite permitido pelo formulário.',
            UPLOAD_ERR_PARTIAL => 'O envio da imagem foi interrompido antes de terminar.',
            UPLOAD_ERR_NO_FILE => 'Nenhuma imagem foi selecionada.',
            UPLOAD_ERR_NO_TMP_DIR => 'O servidor não tem uma pasta temporária configurada.',
            UPLOAD_ERR_CANT_WRITE => 'O servidor não conseguiu gravar a imagem.',
            UPLOAD_ERR_EXTENSION => 'Uma configuração do PHP impediu o envio da imagem.',
        ];
        $erro .= $errosUpload[$arquivo['error']] ?? 'Não foi possível receber a imagem.';
        return null;
    }

    if ($limiteTamanho !== null && $arquivo['size'] > $limiteTamanho) {
        $erro .= 'A imagem excede o limite permitido.';
        return null;
    }

    $informacoes = getimagesize($arquivo['tmp_name']);
    $tipo = $informacoes['mime'] ?? '';
    $tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    if (!$informacoes || !in_array($tipo, $tiposPermitidos, true)) {
        $erro .= 'Formato de imagem inválido. Use JPG, PNG, GIF ou WebP.';
        return null;
    }

    $conteudo = file_get_contents($arquivo['tmp_name']);
    if ($conteudo === false) {
        $erro .= 'Não foi possível ler o arquivo da imagem.';
        return null;
    }

    return ['conteudo' => $conteudo, 'tipo' => $tipo];
}

if (!isset($_SERVER['SCRIPT_FILENAME']) || realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    return;
}

$tipoPermitido = ['receita', 'ingrediente', 'usuario', 'padrao'];
$tipoImagem = filter_input(INPUT_GET, 'tipo', FILTER_UNSAFE_RAW) ?: 'padrao';
$tipoImagem = strtolower(trim($tipoImagem));

if (!in_array($tipoImagem, $tipoPermitido, true)) {
    http_response_code(400);
    exit;
}

require_once __DIR__ . '/../src/conexao.php';

if (!isset($conn) || !($conn instanceof PDO)) {
    http_response_code(503);
    exit;
}

$tiposMimePermitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$conteudo = null;
$tipoMime = null;

function detectarTipoImagem($conteudo)
{
    if (strncmp($conteudo, "\xFF\xD8\xFF", 3) === 0) {
        return 'image/jpeg';
    }
    if (strncmp($conteudo, "\x89PNG\r\n\x1a\n", 8) === 0) {
        return 'image/png';
    }
    if (strncmp($conteudo, 'GIF87a', 6) === 0 || strncmp($conteudo, 'GIF89a', 6) === 0) {
        return 'image/gif';
    }
    if (strncmp($conteudo, 'RIFF', 4) === 0 && substr($conteudo, 8, 4) === 'WEBP') {
        return 'image/webp';
    }
    return null;
}

try {
    if ($tipoImagem === 'receita') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            exit;
        }
        $consulta = $conn->prepare(
            'SELECT imagem_receita_blob, imagem_receita_mime
             FROM receita
             WHERE id_receita = :id'
        );
        $consulta->bindValue(':id', $id, PDO::PARAM_INT);
        $consulta->execute();
        $linha = $consulta->fetch(PDO::FETCH_ASSOC);
        $conteudo = $linha['imagem_receita_blob'] ?? null;
        $tipoMime = $linha['imagem_receita_mime'] ?? null;
    } elseif ($tipoImagem === 'ingrediente') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            exit;
        }
        $consulta = $conn->prepare(
            'SELECT imagem_ingrediente_blob
             FROM ingrediente
             WHERE id_ingrediente = :id'
        );
        $consulta->bindValue(':id', $id, PDO::PARAM_INT);
        $consulta->execute();
        $linha = $consulta->fetch(PDO::FETCH_ASSOC);
        $conteudo = $linha['imagem_ingrediente_blob'] ?? null;
        $tipoMime = detectarTipoImagem((string) $conteudo);
    } elseif ($tipoImagem === 'usuario') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            exit;
        }
        $consulta = $conn->prepare(
            'SELECT imagem_usuario_blob, imagem_receita_mime
             FROM usuario
             WHERE id_usuario = :id'
        );
        $consulta->bindValue(':id', $id, PDO::PARAM_INT);
        $consulta->execute();
        $linha = $consulta->fetch(PDO::FETCH_ASSOC);
        $conteudo = $linha['imagem_usuario_blob'] ?? null;
        $tipoMime = $linha['imagem_receita_mime'] ?? null;
    } else {
        $consulta = $conn->prepare(
            'SELECT blob_imagem, mime_imagem
             FROM imagem_adicional
             WHERE imagem_id = 1
             LIMIT 1'
        );
        $consulta->execute();
        $linha = $consulta->fetch(PDO::FETCH_ASSOC);
        $conteudo = $linha['blob_imagem'] ?? null;
        $tipoMime = $linha['mime_imagem'] ?? null;
    }
} catch (PDOException $erro) {
    error_log('Falha ao carregar imagem: ' . $erro->getMessage());
    http_response_code(500);
    exit;
}

if (is_resource($conteudo)) {
    $conteudo = stream_get_contents($conteudo);
}

if (!is_string($conteudo) || $conteudo === '') {
    if ($tipoImagem !== 'padrao') {
        header('Location: /TCC/images/imagem.php?tipo=padrao', true, 302);
        exit;
    }
    http_response_code(404);
    exit;
}

$tipoDetectado = detectarTipoImagem($conteudo);
$tipoFinal = $tipoMime && in_array($tipoMime, $tiposMimePermitidos, true)
    ? $tipoMime
    : $tipoDetectado;

if (!$tipoFinal || !in_array($tipoFinal, $tiposMimePermitidos, true)) {
    http_response_code(415);
    exit;
}

$informacoes = @getimagesizefromstring($conteudo);
if (!$informacoes || $informacoes['mime'] !== $tipoFinal) {
    http_response_code(415);
    exit;
}

header('Content-Type: ' . $tipoFinal);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
echo $conteudo;
