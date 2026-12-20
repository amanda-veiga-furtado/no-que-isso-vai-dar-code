<?php
session_start();
ob_start();

require_once __DIR__ . '/../../include_once.php';

if (!isset($conn) || !($conn instanceof PDO)) {
    http_response_code(503);
    echo '<p>Não foi possível acessar o banco de dados no momento.</p>';
    exit;
}

try {
    $categorias = $conn->query(
        'SELECT id_categoria_culinaria, nome_categoria_culinaria
         FROM categoria_culinaria
         ORDER BY nome_categoria_culinaria'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo '<p>Não foi possível carregar as categorias.</p>';
    exit;
}

$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$categoriaSelecionada = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT);
if ($categoriaSelecionada === false || ($categoriaSelecionada !== null && $categoriaSelecionada <= 0)) {
    $categoriaSelecionada = null;
}

if (
    $categoriaSelecionada !== null
    && !in_array((string) $categoriaSelecionada, array_map('strval', array_column($categorias, 'id_categoria_culinaria')), true)
) {
    $categoriaSelecionada = null;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>Receitas por categoria</title>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="container_background_image_grow">
        <div class="container_whitecard_grow">
            <div class="container_form">
                <div class="form-title-big">
                    <button style="font-size: 31px;">Receitas por categoria</button>
                    <div class="toggle-line-big"></div>
                </div>

                <div style="width: 90%; margin-bottom: 20px;">
                    <form method="GET" action="" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: end;">
                        <div style="flex: 1 1 220px;">
                            <label for="categoria">Categoria culinária</label>
                            <select name="categoria" id="categoria"
                                style="width: 100%; height: 40px; border-radius: 8px; border: 1px solid #ccc;">
                                <option value="">Todas as categorias</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo (int) $categoria['id_categoria_culinaria']; ?>"
                                        <?php echo (string) $categoriaSelecionada === (string) $categoria['id_categoria_culinaria'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($categoria['nome_categoria_culinaria'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="flex: 2 1 260px;">
                            <label for="search">Pesquisar receita</label>
                            <input type="search" name="search" id="search"
                                value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="Nome da receita"
                                style="width: 100%; height: 40px; border-radius: 8px; border: 1px solid #ccc; box-sizing: border-box;">
                        </div>
                        <button type="submit" class="button-search" style="height: 40px; padding: 0 20px;">
                            Filtrar
                        </button>
                    </form>
                </div>

                <?php
                $limite_resultado = 5;
                $paginaInformada = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
                $pagina = ($paginaInformada !== false && $paginaInformada !== null && $paginaInformada > 0)
                    ? $paginaInformada
                    : 1;

                try {
                    $condicoes = [];
                    $parametros = [];

                    if ($categoriaSelecionada !== null) {
                        $condicoes[] = 'r.categoria_receita = :categoria';
                        $parametros[':categoria'] = $categoriaSelecionada;
                    }

                    if ($search !== '') {
                        $condicoes[] = '(r.nome_receita LIKE :search_nome OR c.nome_categoria_culinaria LIKE :search_categoria)';
                        $parametros[':search_nome'] = '%' . $search . '%';
                        $parametros[':search_categoria'] = '%' . $search . '%';
                    }

                    $whereSql = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';
                    $fromSql = 'FROM receita r
                                LEFT JOIN categoria_culinaria c ON r.categoria_receita = c.id_categoria_culinaria
                                JOIN porcao_quantidade p ON r.tipoPorcao_receita = p.id_porcao';

                    $query_total = $conn->prepare("SELECT COUNT(*) {$fromSql} {$whereSql}");
                    foreach ($parametros as $placeholder => $valor) {
                        $query_total->bindValue(
                            $placeholder,
                            $valor,
                            is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
                        );
                    }
                    $query_total->execute();
                    $total_receitas = (int) $query_total->fetchColumn();
                    $total_paginas = max(1, (int) ceil($total_receitas / $limite_resultado));
                    $pagina = min($pagina, $total_paginas);
                    $inicio = ($pagina - 1) * $limite_resultado;

                    $query_receita = $conn->prepare(
                        "SELECT r.id_receita, r.nome_receita, r.numeroPorcao_receita,
                                p.nome_porcao, r.tempoPreparoHora_receita, r.tempoPreparoMinuto_receita,
                                c.nome_categoria_culinaria
                         {$fromSql}
                         {$whereSql}
                         ORDER BY r.nome_receita
                         LIMIT :inicio, :limite"
                    );
                    foreach ($parametros as $placeholder => $valor) {
                        $query_receita->bindValue(
                            $placeholder,
                            $valor,
                            is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
                        );
                    }
                    $query_receita->bindValue(':inicio', $inicio, PDO::PARAM_INT);
                    $query_receita->bindValue(':limite', $limite_resultado, PDO::PARAM_INT);
                    $query_receita->execute();
                    $receitas = $query_receita->fetchAll(PDO::FETCH_ASSOC);

                    if ($receitas) {
                        foreach ($receitas as $row_receita) {
                            extract($row_receita);

                            // Certifique-se de que os valores não são nulos
                            $nome_receita = $nome_receita ?? 'Nome da Receita Indisponível';
                            $numeroPorcao_receita = $numeroPorcao_receita ?? 'Porção Indisponível';
                            $tempoPreparoHora_receita = $tempoPreparoHora_receita ?? '0';
                            $tempoPreparoMinuto_receita = $tempoPreparoMinuto_receita ?? '0';
                            $categoria_receita = $nome_categoria_culinaria ?? 'Categoria não disponível';

                            $numeroPorcao = intval($numeroPorcao_receita);

                            // Verificar quantidade de porções para determinar plural ou singular
                            $porcao_nome = ($numeroPorcao_receita > 1) ? $nome_porcao : $nome_porcao;

                            $nome_receita = (strlen($nome_receita) > 17) ? substr($nome_receita, 0, 17) . '...' : $nome_receita;

                            // Exibir as receitas e categorias encontradas
                ?>
                            <div class="projcard-small">
                                <a href="registro_receita.php?id_receita=<?php echo htmlspecialchars($id_receita); ?>"
                                    style="text-decoration: none; display: block;">
                                    <div class="projcard-innerbox">
                                        <img class="projcard-img" src="<?php echo caminho_app('gerenciador_imagem.php', 'images'); ?>?tipo=receita&id=<?php echo (int) $id_receita; ?>"
                                            alt="Imagem da receita">
                                        <div class="projcard-textbox">
                                            <div class="projcard-title" style="color: var(--cinza-secundario); margin-bottom: 10px; margin-top: 10px" title="<?php echo htmlspecialchars($nome_receita); ?>">
                                                <?php echo htmlspecialchars($nome_receita); ?>
                                            </div>

                                            <div class="projcard-subtitle">
                                                <?php echo '<i class="fa-solid fa-utensils" style="color: #fe797b;"></i>&nbsp'
                                                    . htmlspecialchars($numeroPorcao) . " "
                                                    . htmlspecialchars($porcao_nome) . '<span style="margin-left: 10px;"></span><i class="fa-solid fa-clock" style="color: #ffb750;"></i>&nbsp' . htmlspecialchars($tempoPreparoHora_receita) . "h e " . htmlspecialchars($tempoPreparoMinuto_receita) . "min"; ?>
                                            </div>
                                            <div class="projcard-bar"></div>
                                            <div class="projcard-description">
                                                <?php
                                                echo '<div style="margin-bottom: 5px;">' .
                                                    '<i class="fa-solid fa-bookmark" style="color: #a587ca;"></i>&nbsp' . htmlspecialchars($categoria_receita) .
                                                    '</div>';
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                <?php
                        }

                        if ($total_paginas > 1) {
                            $parametrosPaginacao = [];
                            if ($categoriaSelecionada !== null) {
                                $parametrosPaginacao['categoria'] = $categoriaSelecionada;
                            }
                            if ($search !== '') {
                                $parametrosPaginacao['search'] = $search;
                            }

                            echo '<div class="pagination">';
                            if ($pagina > 1) {
                                $parametrosPaginacao['page'] = $pagina - 1;
                                echo '<a href="?' . htmlspecialchars(http_build_query($parametrosPaginacao), ENT_QUOTES, 'UTF-8') . '">Anterior</a>';
                            }

                            for ($i = 1; $i <= $total_paginas; $i++) {
                                $parametrosPaginacao['page'] = $i;
                                $urlPagina = '?' . htmlspecialchars(http_build_query($parametrosPaginacao), ENT_QUOTES, 'UTF-8');
                                if ($i === $pagina) {
                                    echo '<a href="' . $urlPagina . '" class="active" aria-current="page">' . $i . '</a>';
                                } else {
                                    echo '<a href="' . $urlPagina . '">' . $i . '</a>';
                                }
                            }

                            if ($pagina < $total_paginas) {
                                $parametrosPaginacao['page'] = $pagina + 1;
                                echo '<a href="?' . htmlspecialchars(http_build_query($parametrosPaginacao), ENT_QUOTES, 'UTF-8') . '">Próximo</a>';
                            }
                            echo '</div>';
                        }
                    } else {
                        echo '<p>Não foram encontradas receitas para os filtros selecionados.</p>';
                    }
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    echo '<p>Ocorreu um erro ao buscar as receitas. Por favor, tente novamente mais tarde.</p>';
                }
                ?>
            </div>
        </div>
    </div>
</body>

</html>