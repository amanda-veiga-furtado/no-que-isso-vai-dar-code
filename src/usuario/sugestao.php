<?php
session_start();
ob_start();

include_once '../include_once.php';

$tiposFeedback = ['ingredientes', 'melhorias', 'problemas'];
$abaAtiva = $_GET['form'] ?? 'ingredientes';
if (!is_string($abaAtiva) || !in_array($abaAtiva, $tiposFeedback, true)) {
    $abaAtiva = 'ingredientes';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['SendFeedback'])) {
    $tipoFeedback = $_POST['tipo_feedback'] ?? '';
    $texto = isset($_POST['nome_sugestao']) && is_string($_POST['nome_sugestao'])
        ? trim($_POST['nome_sugestao'])
        : '';
    $categoria = '';

    if (!is_string($tipoFeedback) || !in_array($tipoFeedback, $tiposFeedback, true)) {
        $_SESSION['mensagem'] = 'Selecione uma categoria válida.';
    } elseif (!isset($_SESSION['id_usuario'])) {
        $_SESSION['mensagem'] = 'Entre na sua conta para enviar sua contribuição.';
    } elseif (!isset($conn) || !($conn instanceof PDO)) {
        error_log('Falha ao salvar feedback: conexão com o banco indisponível.');
        $_SESSION['mensagem'] = 'Não foi possível enviar sua contribuição no momento.';
    } elseif ($texto === '' || mb_strlen($texto, 'UTF-8') > 220) {
        $_SESSION['mensagem'] = 'Preencha o campo com até 220 caracteres.';
    } else {
        if ($tipoFeedback === 'ingredientes') {
            $categoriaInformada = $_POST['categoria_sugestao'] ?? '';
            $categoriasPermitidas = [
                'Ingrediente',
                'Categoria de Ingrediente',
                'Categoria Culinária',
            ];
            if (!is_string($categoriaInformada) || !in_array($categoriaInformada, $categoriasPermitidas, true)) {
                $_SESSION['mensagem'] = 'Selecione uma categoria válida para sua sugestão.';
            } else {
                $categoria = $categoriaInformada;
            }
        } elseif ($tipoFeedback === 'melhorias') {
            $categoria = 'Sugestão de melhoria';
        } else {
            $categoria = 'Problema no site';
        }

        if ($categoria !== '') {
            try {
                $consultasDuplicidade = [
                    'Ingrediente' => 'SELECT nome_ingrediente FROM ingrediente WHERE nome_ingrediente = :nome LIMIT 1',
                    'Categoria de Ingrediente' => 'SELECT nome_categoria_ingrediente FROM categoria_ingrediente WHERE nome_categoria_ingrediente = :nome LIMIT 1',
                    'Categoria Culinária' => 'SELECT nome_categoria_culinaria FROM categoria_culinaria WHERE nome_categoria_culinaria = :nome LIMIT 1',
                ];
                $verificarExistente = $conn->prepare($consultasDuplicidade[$categoria]);
                $verificarExistente->execute([':nome' => $texto]);
                $nomeEncontrado = $verificarExistente->fetchColumn();

                if ($nomeEncontrado !== false) {
                    $_SESSION['mensagem'] = 'Obrigado pela sugestão! “' . $nomeEncontrado . '” já está cadastrado no banco de dados.';
                } else {
                    $salvarFeedback = $conn->prepare(
                        'INSERT INTO sugestao (nome_sugestao, categoria_sugestao, fk_id_usuario)
                         VALUES (:nome_sugestao, :categoria_sugestao, :fk_id_usuario)'
                    );
                    $salvarFeedback->execute([
                        ':nome_sugestao' => $texto,
                        ':categoria_sugestao' => $categoria,
                        ':fk_id_usuario' => (int) $_SESSION['id_usuario'],
                    ]);
                    $_SESSION['mensagem'] = 'Sua contribuição foi enviada. Obrigado!';
                }
            } catch (PDOException $erro) {
                error_log('Falha ao salvar feedback: ' . $erro->getMessage());
                $_SESSION['mensagem'] = 'Não foi possível enviar sua contribuição. Tente novamente.';
            }
        }
    }

    $abaAtiva = is_string($tipoFeedback) && in_array($tipoFeedback, $tiposFeedback, true)
        ? $tipoFeedback
        : 'ingredientes';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?form=' . rawurlencode($abaAtiva), true, 303);
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>Sugestões e problemas</title>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="container_background_image_medium">
        <div class="whitecard_form_type_1">
            <div class="container_form">
                <div class="form_switch">
                    <div class="form-toggle">
                        <button type="button" onclick="showForm('ingredientes')">Ingredientes e afins</button>
                        <button type="button" onclick="showForm('melhorias')">Melhorias</button>
                        <button type="button" onclick="showForm('problemas')">Problemas no site</button>
                        <div id="toggleLine" class="toggle-line-small" style="width: 33.333%;"></div>
                    </div>

                    <div id="form-ingredientes" class="form" style="display: none;">
                        <h2>Sugestões de ingredientes e afins</h2>
                        <?php if (isset($_SESSION['id_usuario'])): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="tipo_feedback" value="ingredientes">
                                <input type="text" name="nome_sugestao" maxlength="220" placeholder="Sua sugestão" required>
                                <select name="categoria_sugestao" required>
                                    <option value="Ingrediente">Ingrediente</option>
                                    <option value="Categoria de Ingrediente">Categoria de Ingrediente</option>
                                    <option value="Categoria Culinária">Categoria Culinária</option>
                                </select>
                                <div class="container-button-long">
                                    <input type="submit" name="SendFeedback" value="Enviar sugestão" class="button-long">
                                </div>
                            </form>
                        <?php else: ?>
                            <p>Entre na sua conta para enviar uma contribuição.</p>
                            <div class="div_link"><a href="login.php">Ir para Login ou Cadastro</a></div>
                        <?php endif; ?>
                    </div>

                    <div id="form-melhorias" class="form" style="display: none;">
                        <h2>Sugestões de melhorias</h2>
                        <?php if (isset($_SESSION['id_usuario'])): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="tipo_feedback" value="melhorias">
                                <input type="text" name="nome_sugestao" maxlength="220" placeholder="Que melhoria você sugere?" required>
                                <div class="container-button-long">
                                    <input type="submit" name="SendFeedback" value="Enviar sugestão" class="button-long">
                                </div>
                            </form>
                        <?php else: ?>
                            <p>Entre na sua conta para enviar uma contribuição.</p>
                            <div class="div_link"><a href="login.php">Ir para Login ou Cadastro</a></div>
                        <?php endif; ?>
                    </div>

                    <div id="form-problemas" class="form" style="display: none;">
                        <h2>Informar problemas no site</h2>
                        <?php if (isset($_SESSION['id_usuario'])): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="tipo_feedback" value="problemas">
                                <input type="text" name="nome_sugestao" maxlength="220" placeholder="Descreva o problema encontrado" required>
                                <div class="container-button-long">
                                    <input type="submit" name="SendFeedback" value="Enviar relato" class="button-long">
                                </div>
                            </form>
                        <?php else: ?>
                            <p>Entre na sua conta para enviar um relato.</p>
                            <div class="div_link"><a href="login.php">Ir para Login ou Cadastro</a></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['mensagem'])): ?>
        <script>
            window.onload = function () {
                alert(<?php echo json_encode($_SESSION['mensagem'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
            };
        </script>
        <?php unset($_SESSION['mensagem']); ?>
    <?php endif; ?>
    <script>
        function showForm(tipo) {
            const forms = {
                ingredientes: document.getElementById('form-ingredientes'),
                melhorias: document.getElementById('form-melhorias'),
                problemas: document.getElementById('form-problemas')
            };
            const posicoes = { ingredientes: 0, melhorias: 100, problemas: 200 };
            Object.keys(forms).forEach(function (chave) {
                forms[chave].style.display = chave === tipo ? 'block' : 'none';
            });
            document.getElementById('toggleLine').style.transform = 'translateX(' + posicoes[tipo] + '%)';
        }

        showForm(<?php echo json_encode($abaAtiva); ?>);
    </script>
</body>

</html>
