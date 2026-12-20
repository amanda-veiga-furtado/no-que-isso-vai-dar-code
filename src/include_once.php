<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ob_start();

require_once __DIR__ . '/caminhos.php';
require_once __DIR__ . '/functions/validacao_campos_texto.php';

require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/css/frontend.php';
require_once __DIR__ . '/menu.php';
?>
<script src="<?php echo htmlspecialchars(caminho_app('functions/validacao_campos_texto.js'), ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo filemtime(__DIR__ . '/functions/validacao_campos_texto.js'); ?>"></script>
