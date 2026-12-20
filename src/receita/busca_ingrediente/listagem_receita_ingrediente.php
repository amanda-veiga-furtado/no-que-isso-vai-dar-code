<?php
require_once __DIR__ . '/../../include_once.php';

$ingredientesInformados = filter_input(INPUT_GET, 'ingredientes', FILTER_UNSAFE_RAW);
$selectedIngredients = [];
if (is_string($ingredientesInformados)) {
    foreach (explode(',', $ingredientesInformados) as $ingredienteInformado) {
        $idIngrediente = filter_var(trim($ingredienteInformado), FILTER_VALIDATE_INT);
        if ($idIngrediente !== false && $idIngrediente > 0) {
            $selectedIngredients[] = $idIngrediente;
        }
    }
}
$selectedIngredients = array_values(array_unique($selectedIngredients));

if (empty($selectedIngredients)) {
    $_SESSION['mensagem'] = "Nenhum ingrediente foi selecionado.";
    header('Location: busca_ingrediente.php', true, 303);
    exit;
}

function exibirIngredientes($ingredientes)
{
    if (!empty($ingredientes)) {
        echo '<div class="form-title-big" style="display: flex; flex-wrap: wrap; gap: 10px; margin-top:0;">';
        global $conn;
        $placeholders = implode(',', array_fill(0, count($ingredientes), '?'));
        $stmt = $conn->prepare(
            "SELECT id_ingrediente, nome_ingrediente
             FROM ingrediente
             WHERE id_ingrediente IN ($placeholders)"
        );
        $stmt->execute($ingredientes);
        $ingredientesPorId = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ingrediente) {
            $ingredientesPorId[(int) $ingrediente['id_ingrediente']] = $ingrediente;
        }

        foreach ($ingredientes as $id) {
            $ingrediente = $ingredientesPorId[$id] ?? null;
            if ($ingrediente) {
                echo '<button style="font-size: 16px; display: inline-flex; align-items: center; gap: 8px;">'
                    . '<img src="' . caminho_app('gerenciador_imagem.php', 'images') . '?tipo=ingrediente&id=' . (int) $ingrediente['id_ingrediente'] . '" alt="" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%;">'
                    . htmlspecialchars($ingrediente['nome_ingrediente'], ENT_QUOTES, 'UTF-8')
                    . '</button>';
            }
        }
        echo '</div>';
    }
}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>Receitas Compatíveis Com Sua Pesquisa</title>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="container_background_image_grow_2">
        <div class="container_whitecard_grow">
            <div class="container_form">
                <div class="form-title-big">
                    <button style="font-size: 31px;">Receitas Compatíveis Com Sua Pesquisa</button>
                    <div class="toggle-line-big"></div>
                </div>

                <?php
                $paginaInformada = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
                $pagina = is_int($paginaInformada) && $paginaInformada > 0 ? $paginaInformada : 1;
                $limite_resultado = 1;
                $inicio = 0;

                $receitasComIngredientes = [];
                $receitasExibidas = [];
                $totalPaginas = 0;
                $erroBusca = false;

                try {
                    exibirIngredientes($selectedIngredients);

                    $placeholdersIngredientes = [];
                    foreach ($selectedIngredients as $indice => $idIngrediente) {
                        $placeholdersIngredientes[] = ':ingrediente_' . $indice;
                    }
                    $listaPlaceholders = implode(',', $placeholdersIngredientes);

                    $query_matching_receitas = "
                        SELECT li.fk_id_receita 
                        FROM lista_de_ingredientes li 
                        WHERE li.fk_id_ingrediente IN ($listaPlaceholders)
                        GROUP BY li.fk_id_receita
                        ORDER BY li.fk_id_receita";

                    $stmt = $conn->prepare($query_matching_receitas);
                    foreach ($selectedIngredients as $indice => $idIngrediente) {
                        $stmt->bindValue(':ingrediente_' . $indice, $idIngrediente, PDO::PARAM_INT);
                    }
                    $stmt->execute();
                    $matchingReceitas = $stmt->fetchAll(PDO::FETCH_COLUMN);

                    if ($matchingReceitas) {
                        $placeholdersReceitas = [];
                        foreach ($matchingReceitas as $indice => $idReceita) {
                            $placeholdersReceitas[] = ':receita_' . $indice;
                        }

                        $stmtIngredientes = $conn->prepare(
                            'SELECT fk_id_receita, fk_id_ingrediente
                             FROM lista_de_ingredientes
                             WHERE fk_id_receita IN (' . implode(',', $placeholdersReceitas) . ')'
                        );
                        foreach ($matchingReceitas as $indice => $idReceita) {
                            $stmtIngredientes->bindValue(':receita_' . $indice, (int) $idReceita, PDO::PARAM_INT);
                        }
                        $stmtIngredientes->execute();

                        $ingredientesPorReceita = [];
                        foreach ($stmtIngredientes->fetchAll(PDO::FETCH_ASSOC) as $linhaIngrediente) {
                            $ingredientesPorReceita[(int) $linhaIngrediente['fk_id_receita']][] =
                                (int) $linhaIngrediente['fk_id_ingrediente'];
                        }

                        foreach ($matchingReceitas as $idReceita) {
                            $ingredientesDaReceita = $ingredientesPorReceita[(int) $idReceita] ?? [];
                            if (empty(array_diff($ingredientesDaReceita, $selectedIngredients))) {
                                $receitasComIngredientes[] = (int) $idReceita;
                            }
                        }
                    }

                    $totalReceitas = count($receitasComIngredientes);
                    $totalPaginas = (int) ceil($totalReceitas / $limite_resultado);
                    $pagina = min($pagina, max(1, $totalPaginas));
                    $inicio = ($limite_resultado * $pagina) - $limite_resultado;
                    $receitasExibidas = array_slice($receitasComIngredientes, $inicio, $limite_resultado);
                } catch (PDOException $e) {
                    error_log('Falha ao buscar receitas por ingredientes: ' . $e->getMessage());
                    $erroBusca = true;
                }

                if (!empty($receitasExibidas)) {
                    foreach ($receitasExibidas as $idReceita) {
                        try {
                            $query_receita_detalhes = "SELECT r.id_receita, r.nome_receita, r.numeroPorcao_receita, 
                                p.nome_porcao, 
                                r.tempoPreparoHora_receita, r.tempoPreparoMinuto_receita, 
                                c.nome_categoria_culinaria
                                FROM receita r
                                LEFT JOIN categoria_culinaria c ON r.categoria_receita = c.id_categoria_culinaria
                                JOIN porcao_quantidade p ON r.tipoPorcao_receita = p.id_porcao
                                WHERE r.id_receita = :id_receita";

                            $stmt_detalhes = $conn->prepare($query_receita_detalhes);
                            $stmt_detalhes->bindValue(':id_receita', $idReceita, PDO::PARAM_INT);
                            $stmt_detalhes->execute();
                            $receita = $stmt_detalhes->fetch(PDO::FETCH_ASSOC);

                            if ($receita) {
                ?>
                                <div class="projcard-small">
                                    <a href="../CRUD_receita/registro_receita.php?id_receita=<?php echo (int) $idReceita; ?>"
                                        style="text-decoration: none; display: block;">
                                        <div class="projcard-innerbox">
                                            <img class="projcard-img" src="<?php echo caminho_app('gerenciador_imagem.php', 'images'); ?>?tipo=receita&id=<?php echo (int) $idReceita; ?>" alt="Imagem da receita">
                                            <div class="projcard-textbox">
                                                <div class="projcard-title" style="color: var(--cinza-secundario); margin-bottom: 10px; margin-top: 10px" title="<?php echo htmlspecialchars($receita['nome_receita'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?php
                                                    $nomeReceita = $receita['nome_receita'];
                                                    $nomeExibicao = mb_strlen($nomeReceita, 'UTF-8') > 17
                                                        ? mb_substr($nomeReceita, 0, 17, 'UTF-8') . '...'
                                                        : $nomeReceita;
                                                    echo htmlspecialchars($nomeExibicao, ENT_QUOTES, 'UTF-8');
                                                    ?>
                                                </div>


                                                <div class="projcard-subtitle">
                                                    <?php
                                                    // Exibe a porção sem os zeros após a vírgula
                                                    $porcao = floatval($receita['numeroPorcao_receita']); // Converte para número
                                                    echo '<i class="fa-solid fa-utensils" style="color: #fe797b;"></i>&nbsp'
                                                        . number_format($porcao, 0, ',', '') . " " // Mostra a porção sem decimais
                                                        . htmlspecialchars($receita['nome_porcao'], ENT_QUOTES, 'UTF-8') . '<span style="margin-left: 10px;"></span><i class="fa-solid fa-clock" style="color: #ffb750;"></i>&nbsp'
                                                        . htmlspecialchars($receita['tempoPreparoHora_receita'], ENT_QUOTES, 'UTF-8') . "h e " . htmlspecialchars($receita['tempoPreparoMinuto_receita'], ENT_QUOTES, 'UTF-8') . "min";
                                                    ?>
                                                </div>
                                                <div class="projcard-bar"></div>
                                                <div class="projcard-description">
                                                    <?php
                                                    echo '<div style="margin-bottom: 5px;">' .
                                                        '<i class="fa-solid fa-bookmark" style="color: #a587ca;"></i>&nbsp' . htmlspecialchars($receita['nome_categoria_culinaria'] ?? 'Categoria não disponível', ENT_QUOTES, 'UTF-8') .
                                                        '</div>';
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                <?php
                            }
                        } catch (PDOException $e) {
                            error_log('Falha ao buscar detalhes da receita: ' . $e->getMessage());
                            $erroBusca = true;
                            echo '<p>Não foi possível carregar os detalhes da receita no momento.</p>';
                        }
                    }
                } elseif ($erroBusca) {
                    echo '<p>Não foi possível buscar receitas no momento. Tente novamente mais tarde.</p>';
                } else {
                    echo "<p>Nenhuma receita encontrada com os ingredientes selecionados.</p>";
                }
                ?>

                <!-- Paginação -->
                <div class="pagination">
                    <?php
                    $intervalo_paginas = 2;
                    $inicio_pag = max(1, $pagina - $intervalo_paginas);
                    $fim_pag = min($totalPaginas, $pagina + $intervalo_paginas);

                    if ($pagina > 1) {
                        echo '<a href="?page=' . ($pagina - 1) . '&ingredientes=' . urlencode(implode(',', $selectedIngredients)) . '">Anterior</a>';
                    }

                    if ($inicio_pag > 1) {
                        echo '<a href="?page=1&ingredientes=' . urlencode(implode(',', $selectedIngredients)) . '">1</a>';
                        if ($inicio_pag > 2) echo '<span></span>';
                    }

                    for ($i = $inicio_pag; $i <= $fim_pag; $i++) {
                        if ($i == $pagina) {
                            echo '<a href="#" class="active">' . $i . '</a>';
                        } else {
                            echo '<a href="?page=' . $i . '&ingredientes=' . urlencode(implode(',', $selectedIngredients)) . '">' . $i . '</a>';
                        }
                    }

                    if ($fim_pag < $totalPaginas) {
                        if ($fim_pag < $totalPaginas - 1) echo '<span></span>';
                        echo '<a href="?page=' . $totalPaginas . '&ingredientes=' . urlencode(implode(',', $selectedIngredients)) . '">' . $totalPaginas . '</a>';
                    }

                    if ($pagina < $totalPaginas) {
                        echo '<a href="?page=' . ($pagina + 1) . '&ingredientes=' . urlencode(implode(',', $selectedIngredients)) . '">Próximo</a>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>