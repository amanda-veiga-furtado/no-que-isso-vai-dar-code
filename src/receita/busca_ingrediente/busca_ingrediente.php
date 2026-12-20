<?php
require_once __DIR__ . '/../../include_once.php';

$paginaInformada = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$pagina = is_int($paginaInformada) && $paginaInformada > 0 ? $paginaInformada : 1;
$quantidade_pg = 6;
$pesquisaInformada = filter_input(INPUT_GET, 'pesquisar', FILTER_UNSAFE_RAW);
$pesquisar = is_string($pesquisaInformada) ? trim($pesquisaInformada) : '';
$filtroPesquisa = '%' . $pesquisar . '%';

if ($pesquisar !== '') {
    $stmt = $conn->prepare(
        'SELECT COUNT(*)
         FROM ingrediente i
         LEFT JOIN categoria_ingrediente c
           ON i.fk_id_categoria_ingrediente = c.id_categoria_ingrediente
         WHERE i.nome_ingrediente LIKE :nome_ingrediente
            OR c.nome_categoria_ingrediente LIKE :nome_categoria'
    );
    $stmt->execute([
        ':nome_ingrediente' => $filtroPesquisa,
        ':nome_categoria' => $filtroPesquisa,
    ]);
} else {
    $stmt = $conn->query(
        'SELECT COUNT(*)
         FROM ingrediente i
         LEFT JOIN categoria_ingrediente c
           ON i.fk_id_categoria_ingrediente = c.id_categoria_ingrediente'
    );
}

$total_ingrediente = (int) $stmt->fetchColumn();
$num_pagina = max(1, (int) ceil($total_ingrediente / $quantidade_pg));
$pagina = min($pagina, $num_pagina);
$inicio = ($quantidade_pg * $pagina) - $quantidade_pg;

if ($pesquisar !== '') {
    $stmt = $conn->prepare(
        'SELECT i.id_ingrediente, i.nome_ingrediente, c.nome_categoria_ingrediente,
                CASE WHEN i.nome_ingrediente LIKE :prioridade THEN 1 ELSE 2 END AS prioridade
         FROM ingrediente i
         LEFT JOIN categoria_ingrediente c
           ON i.fk_id_categoria_ingrediente = c.id_categoria_ingrediente
         WHERE i.nome_ingrediente LIKE :nome_ingrediente
            OR c.nome_categoria_ingrediente LIKE :nome_categoria
         ORDER BY prioridade, i.nome_ingrediente, i.id_ingrediente
         LIMIT :inicio, :quantidade_pg'
    );
    $stmt->bindValue(':prioridade', $filtroPesquisa, PDO::PARAM_STR);
    $stmt->bindValue(':nome_ingrediente', $filtroPesquisa, PDO::PARAM_STR);
    $stmt->bindValue(':nome_categoria', $filtroPesquisa, PDO::PARAM_STR);
} else {
    $stmt = $conn->prepare(
        'SELECT i.id_ingrediente, i.nome_ingrediente, c.nome_categoria_ingrediente
         FROM ingrediente i
         LEFT JOIN categoria_ingrediente c
           ON i.fk_id_categoria_ingrediente = c.id_categoria_ingrediente
         ORDER BY i.nome_ingrediente, i.id_ingrediente
         LIMIT :inicio, :quantidade_pg'
    );
}

$stmt->bindValue(':inicio', $inicio, PDO::PARAM_INT);
$stmt->bindValue(':quantidade_pg', $quantidade_pg, PDO::PARAM_INT);
$stmt->execute();
$ingredientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesquisar Receita por Ingrediente</title>

    <style>
        .card {
            margin: 0 0 20px;
            box-sizing: border-box;
            box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2);
            transition: 0.3s;
            width: 100%;
            border-radius: 5px;
            margin-bottom: 20px;
            height: 300px;
            display: flex;
            flex-direction: column;
        }

        .card:hover {
            box-shadow: 0 8px 16px 0 rgba(0, 0, 0, 0.2);
        }

        .card img {
            border-radius: 5px 5px 0 0;
            width: 100%;
            height: 170px;
            /* Altura fixa para a imagem */
            object-fit: cover;
            /* Mantém a proporção e cobre o espaço */
        }

        .container {
            padding: 7px;
            text-align: center;
            flex-grow: 1;
            /* Preenche o espaço restante */
            flex-direction: column;
            /* Empilha elementos verticalmente */
            justify-content: space-between;
            /* Botões ficam na parte inferior */
        }

        .container_cards {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            /* margin: 5%; */
            margin-left: 5%;
            margin-right: 5%;
        }



        .card-wrapper {
            width: 16.6%;
            /* Aproximadamente 1/6 da largura para 6 por linha */
            box-sizing: border-box;
            padding: 5px;
        }

        .cart-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            /* ou space-around */
            margin: 0 -10px;
            /* Ajuste conforme a margem desejada */

            position: fixed;
            right: -300px;
            /* Inicialmente fora da tela */
            top: 0;
            width: 300px;
            height: 100%;
            background-color: white;
            border-left: 1px solid #ccc;
            padding: 12px;
            box-shadow: -2px 0px 5px rgba(0, 0, 0, 0.5);
            transition: right 0.3s ease;
            /* Transição suave */
            overflow-y: auto;
            z-index: 1000;
            border-radius: 8px;
        }

        .ingredient-search-toolbar {
            position: relative;
            z-index: 1001;
        }

        .card-container.less-than-six .card {
            width: 100%;
        }



        .container h3 {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            font-size: 18px;
            margin: 0.5em 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #292929;

            overflow: hidden;
            /* Esconde o texto que ultrapassar o limite */
            text-overflow: ellipsis;
            /* Adiciona "..." se o texto for muito longo */
            white-space: nowrap;
            /* Não quebra a linha */




        }

        @media (max-width: 1100px) {
            .card-wrapper {
                width: 25%;
            }
        }

        @media (max-width: 760px) {
            .card-wrapper {
                width: 50%;
            }
        }

        @media (max-width: 480px) {
            .card-wrapper {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="ingredient-search-toolbar" style="display: flex;"> <!-- Título, Barra de Pesquisar, Carrinho -->
        <div style="width: 50%;">
            <div class="form-title-big" style="margin:3%;">
                <button style="font-size: 30px;">Buscar Receitas pelos seus Ingredientes</button>
                <div style="position: absolute; bottom: -5px; left: 85%; width: 85%; height: 3px; background: linear-gradient(90deg, var(--vermelho-primario), var(--laranja-primario), var(--amarelo-primario), var(--verde-primario), var(--azul-primario), var(--roxo-primario)); 
 transition: transform 0.3s; transform: translateX(-91%);"></div>
            </div>
        </div>

        <div style="width: 40%; display: flex; justify-content: center; align-items: center;">
            <div style="width: 90%; position: relative;">
                <br>
                <form id="searchForm" name="searchForm" method="GET" action="" style="width: 100%; position: relative;">
                    <div style="display: flex;">
                        <label for="exampleInputName2" class="sr-only"></label>
                        <input type="text" name="pesquisar" id="exampleInputName2" placeholder="Pesquisar Ingrediente ou Tipo de Ingrediente" style="width: 100%; padding-left: 12px; padding-right: 40px; height: 40px; border-radius: 8px; border: 1px solid #ccc; font-size: 16px;" value="<?php echo htmlspecialchars($pesquisar, ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="button-search" style="position: absolute; right: 0; top: 0; height: 40px; width: 10%; border-radius: 0 8px 8px 0;">
                            <i class="fa fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div style="display: flex; justify-content: center; align-items: center;">
            <div class="form-title-big" style="margin-top: 20px; margin-bottom: 0px; margin-left: 7px;">
                <!-- style="margin:3%;" -->
                <button id="cartButton">
                    <i class="fa-solid fa-cart-shopping" id="cartIcon" style="color: #36cedc;"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="container_cards">
        <?php if (empty($ingredientes)) { ?>
            <p class="search-empty-state">Nenhum ingrediente encontrado.</p>
        <?php } else { ?>
            <?php foreach ($ingredientes as $ingrediente) { ?>
                <div class="card-wrapper">
                    <div class="card">
                        <img src="<?php echo caminho_app('gerenciador_imagem.php', 'images'); ?>?tipo=ingrediente&amp;id=<?php echo (int) $ingrediente['id_ingrediente']; ?>" alt="<?php echo htmlspecialchars($ingrediente['nome_ingrediente'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="container">
                            <h3 title="<?php echo htmlspecialchars(
                                            $ingrediente['nome_ingrediente']
                                                . (!empty($ingrediente['nome_categoria_ingrediente']) ? ' - ' . $ingrediente['nome_categoria_ingrediente'] : ''),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>">
                                <?php
                                $nomeIngrediente = $ingrediente['nome_ingrediente'];
                                $nomeExibicao = mb_strlen($nomeIngrediente, 'UTF-8') > 13
                                    ? mb_substr($nomeIngrediente, 0, 13, 'UTF-8') . '...'
                                    : $nomeIngrediente;
                                echo htmlspecialchars($nomeExibicao, ENT_QUOTES, 'UTF-8');
                                ?>
                            </h3>
                            <br>
                            <button class="button-short" data-id="<?php echo (int) $ingrediente['id_ingrediente']; ?>" data-name="<?php echo htmlspecialchars($ingrediente['nome_ingrediente'], ENT_QUOTES, 'UTF-8'); ?>" style="margin-bottom: 10px;">Adicionar</button>
                        </div>

                    </div>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
    <!-- Pagination -->
    <?php if ($total_ingrediente > 0): ?>
        <nav aria-label="Paginação dos ingredientes" style="background-color:white;">
            <div class="div_pagintion">
                <ul class="pagination" style="list-style-type: none; background-color:white;">
                    <?php
                    $inicio_pagina = max(1, $pagina - 2);
                    $fim_pagina = min($num_pagina, $pagina + 2);
                    $pesquisaUrl = rawurlencode($pesquisar);
                    if ($pagina > 1): ?>
                        <li><a href="?pagina=<?php echo $pagina - 1; ?>&amp;pesquisar=<?php echo $pesquisaUrl; ?>" aria-label="Anterior">Anterior</a></li>
                    <?php endif; ?>

                    <?php for ($i = $inicio_pagina; $i <= $fim_pagina; $i++): ?>
                        <li>
                            <?php if ($i === $pagina): ?>
                                <span class="active" aria-current="page"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?pagina=<?php echo $i; ?>&amp;pesquisar=<?php echo $pesquisaUrl; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endfor; ?>

                    <?php if ($pagina < $num_pagina): ?>
                        <li><a href="?pagina=<?php echo $pagina + 1; ?>&amp;pesquisar=<?php echo $pesquisaUrl; ?>" aria-label="Próxima">Próximo</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    <?php endif; ?>


    <!-- Cart Sidebar -->
    <div id="cartSidebar" class="cart-container">
        <span id="closeCart" class="cart-close"><i class="fa-solid fa-square-xmark"></i></span>
        <div class="cart-header">
            <div class="form-title-big">
                <!-- <button style="margin-left: auto;margin-right: auto; font-size: 30px;">Carrinho</button> -->
                <button style="font-size: 10px;"></button>

                <!-- linha -->


                <!-- <div style="position: absolute; top: 10; bottom: -5px; left: 85%; width: 85%; height: 3px; background: linear-gradient(90deg, var(--vermelho-primario), var(--laranja-primario), var(--amarelo-primario), var(--verde-primario), var(--azul-primario), var(--roxo-primario)); 
 transition: transform 0.3s; transform: translateX(-91%);"></div> -->
            </div>
        </div>
        <!-- 
        <div class="cart-header">
    <div class="form-title-big" style="margin-bottom: 0;">
        <button style="margin: 0 auto; font-size: 30px; display: block;">Carrinho</button>
        <div style="position: relative; margin-top: -5px; width: 85%; height: 3px; background: linear-gradient(90deg, var(--vermelho-primario), var(--laranja-primario), var(--amarelo-primario), var(--verde-primario), var(--azul-primario), var(--roxo-primario)); 
        transition: transform 0.3s; transform: translateX(0); margin-left: auto; margin-right: auto;"></div>
    </div>
</div> -->


        <ul id="cartItems" class="cart-items"></ul>
        <div style="width: 100%;">
            <br><button id="pesquisarReceitaButton" class="btn btn-primary button-long" target="_blank">Pesquisar Receita</button>
        </div>
    </div>

    <script id="cartItemTemplate" type="text/x-custom-template">
        <li 
            style="display: flex; align-items: center; justify-content: space-between; padding: 10px; border-bottom: 1px solid #ccc;">
        <span class="item-name" style="flex: 1; text-align: left; font-size: 16px;"></span>
        <button class="button remove-from-cart" type="button" style="padding: 6px; border: none; border-radius: 8px; color: white; font-size: 16px; 
            background-color: var(--vermelho-primario); cursor: pointer; transition: background-color 0.3s;">
            Remover
        </button>
    </li>
</script>


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            var cartItemsArray = [];

            function saveCart() {
                sessionStorage.setItem('cartItems', JSON.stringify(cartItemsArray));
            }



            function loadCart() {
                // Limpa os itens existentes na lista do carrinho
                $('#cartItems').empty();
                var storedCartItems = sessionStorage.getItem('cartItems');
                if (storedCartItems) {
                    var parsedCartItems;
                    try {
                        parsedCartItems = JSON.parse(storedCartItems);
                    } catch (error) {
                        console.error('Carrinho salvo inválido; os itens padrão serão carregados.', error);
                        sessionStorage.removeItem('cartItems');
                        addDefaultIngredientsToCart();
                        return;
                    }
                    if (!Array.isArray(parsedCartItems)) {
                        console.error('Formato inválido do carrinho salvo; os itens padrão serão carregados.');
                        sessionStorage.removeItem('cartItems');
                        addDefaultIngredientsToCart();
                        return;
                    }
                    cartItemsArray = parsedCartItems.filter(function(item) {
                        return item &&
                            typeof item.name === 'string' &&
                            Number.isInteger(Number(item.id)) &&
                            Number(item.id) > 0;
                    }).map(function(item) {
                        return { name: item.name, id: Number(item.id) };
                    });
                    saveCart();
                    cartItemsArray.forEach(function(item) {
                        addCartItemToDOM(item.name, item.id);
                        // Desabilita o botão "Adicionar" para os itens que já estão no carrinho
                        $('button[data-id="' + item.id + '"]')
                            .prop('disabled', true)
                            .html('<i class="fa-solid fa-cart-shopping" style="color: #8f8f8f;"></i>') // Usando html para incluir o ícone
                            .css('background-color', '#f9f9f9') // Mudando a cor de fundo para um tom de cinza claro
                            .attr('title', 'Ingrediente já adicionado'); // Definindo o título (tooltip)
                    });
                } else {
                    // Adicionar ingredientes padrão ao carrinho somente uma vez
                    addDefaultIngredientsToCart();
                }
            }

            function addDefaultIngredientsToCart() {
                <?php
                // Mantém os ingredientes padrão como um array
                $ingredientesPadrao = [];
                $stmt = $conn->query("SELECT id_ingrediente, nome_ingrediente FROM ingrediente WHERE id_ingrediente IN 
        (94, 396, 97, 98, 393, 394, 395, 189, 275, 276, 277, 215)");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $ingredientesPadrao[] = $row;
                }

                ?>

                <?php foreach ($ingredientesPadrao as $ingrediente) { ?>
                    // Adiciona os ingredientes padrão somente se ainda não estiverem no carrinho
                    if (!cartItemsArray.some(item => Number(item.id) === <?php echo (int) $ingrediente['id_ingrediente']; ?>)) {
                        addToCart(
                            <?php echo json_encode($ingrediente['nome_ingrediente'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
                            <?php echo (int) $ingrediente['id_ingrediente']; ?>
                        );
                    }
                <?php } ?>
            }

            function addToCart(itemName, itemId) {
                // Verifica se o ingrediente já está no carrinho
                if (!cartItemsArray.some(item => item.id == itemId)) {
                    cartItemsArray.push({
                        name: itemName,
                        id: itemId
                    });
                    addCartItemToDOM(itemName, itemId);
                    saveCart();
                    disableAddButton(itemId); // Desabilita o botão após adicionar ao carrinho
                } else {
                    alert("Este ingrediente já foi adicionado ao carrinho.");
                }
            }

            function disableAddButton(itemId) {
                // Desabilita o botão "Adicionar" para um determinado item
                $('button[data-id="' + itemId + '"]')
                    .prop('disabled', true)
                    .html('<i class="fa-solid fa-cart-shopping" style="color: #8f8f8f;"></i>') // Usando html para incluir o ícone
                    .css('background-color', '#f9f9f9') // Mudando a cor de fundo para um tom de cinza claro
                    .attr('title', 'Ingrediente já Adicionado'); // Definindo o título (tooltip)
            }

            function addCartItemToDOM(itemName, itemId) {
                var template = $('#cartItemTemplate').html();
                var newItem = $(template);
                newItem.find('.item-name').text(itemName);
                newItem.find('.remove-from-cart').attr('data-id', itemId);
                $('#cartItems').append(newItem);
            }



            $('#cartButton').on('click', function() {
                var cartSidebar = $('#cartSidebar');
                var isVisible = cartSidebar.css('right') === '0px'; // Verifica se está visível
                cartSidebar.css('right', isVisible ? '-300px' : '0'); // Se visível, esconde; caso contrário, mostra
                loadCart(); // Carrega os itens do carrinho ao abrir
            });

            $('#closeCart').on('click', function() {
                $('#cartSidebar').css('right', '-300px'); // Esconde o carrinho
            });

            $('#cartItems').on('click', '.remove-from-cart', function() {
                var itemId = String($(this).attr('data-id'));
                cartItemsArray = cartItemsArray.filter(item => String(item.id) !== itemId);
                saveCart();
                $('.button-short').filter(function() {
                    return String($(this).data('id')) === itemId;
                }).prop('disabled', false)
                    .text('Adicionar')
                    .css('background-color', '')
                    .removeAttr('title');
                $(this).parent().remove();
            });


            $('#pesquisarReceitaButton').on('click', function() {
                if (cartItemsArray.length === 0) {
                    alert("Adicione ao menos um ingrediente antes de pesquisar."); // Alerta se o carrinho estiver vazio
                    return false; // Impede o redirecionamento
                }

                // Coleta os IDs dos ingredientes selecionados
                var selectedIngredients = cartItemsArray.map(item => item.id);

                // Forma a URL para enviar os IDs como um array
                var url = "listagem_receita_ingrediente.php?ingredientes=" + encodeURIComponent(selectedIngredients.join(','));
                window.open(url, '_blank');
            });






            $('.button-short').click(function() {
                var itemName = $(this).data('name');
                var itemId = $(this).data('id');

                // Verifica se o ingrediente já está no carrinho
                if (!cartItemsArray.some(item => item.name === itemName && item.id == itemId)) {
                    addToCart(itemName, itemId);
                } else {
                    alert("Este ingrediente já foi adicionado ao carrinho.");
                }
            });


            loadCart(); // Carrega os itens do carrinho na inicialização
        });

    </script>
    <?php
    if (isset($_SESSION['mensagem'])) {
        echo '<script>window.onload = function() { alert('
            . json_encode($_SESSION['mensagem'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
            . '); }</script>';
        unset($_SESSION['mensagem']);
    }
    ?>
</body>

</html>