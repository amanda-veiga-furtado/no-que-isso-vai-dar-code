# No Que Isso Vai Dar?

Sistema web de receitas desenvolvido como Trabalho de Conclusão de Curso em PHP, MySQL e JavaScript. O projeto permite pesquisar receitas por ingredientes e gerenciar usuários, receitas e avaliações em uma área administrativa.

## Funcionalidades

### Usuários

- Cadastro e autenticação
- Recuperação de senha por token enviado por e-mail
- Dashboard e edição do perfil
- Publicação, edição e exclusão de receitas próprias
- Busca por nome, categoria e ingredientes
- Avaliação de receitas
- Envio de sugestões

### Administração

- Gestão de usuários
- Suspensão de usuários
- Exclusão de receitas
- Cadastro de usuários administradores

## Tecnologias

- PHP
- MySQL com PDO
- HTML e CSS
- JavaScript
- PHPMailer
- Apache pelo WAMP ou outro servidor compatível

## Estrutura

```text
no-que-isso-vai-dar/
├── code/
│   ├── README.md
│   ├── arquivos_do_projeto.txt
│   ├── composer.lock
│   ├── docs/
│   ├── images/
│   └── src/
│       ├── admin/
│       ├── css/
│       ├── functions/
│       ├── home/
│       ├── receita/
│       ├── usuario/
│       ├── conexao.php
│       ├── include_once.php
│       ├── menu.php
│       └── caminhos.php
└── database/
    ├── tcc_receitas.sql
    ├── recipes-images/
    └── recipes-master/
```

Uma lista detalhada dos principais arquivos está em [`arquivos_do_projeto.txt`](./arquivos_do_projeto.txt).

## Requisitos

- PHP 8 ou superior
- MySQL 8 ou compatível
- Apache pelo WAMP, XAMPP ou configuração equivalente
- Composer
- Extensões PHP recomendadas: `pdo_mysql`, `openssl` e `mbstring`

## Instalação no WAMP

### 1. Prepare os arquivos

Coloque o projeto dentro da pasta `www` do WAMP. Este repositório usa os diretórios `code` e `database` separadamente.

Exemplo:

```text
C:\wamp64\www\no-que-isso-vai-dar\
```

### 2. Crie o banco de dados

1. Inicie Apache e MySQL no WAMP.
2. Abra `http://localhost/phpmyadmin`.
3. Crie um banco chamado `tcc_receitas`.
4. Importe o arquivo `database/tcc_receitas.sql`.

O arquivo SQL já contém as tabelas e os dados necessários para o funcionamento básico do projeto.

### 3. Configure a conexão

Edite [`src/conexao.php`](./src/conexao.php) caso o MySQL local não use a configuração padrão:

```php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "tcc_receitas";
$port = 3306;
```

Não registre senhas reais em um repositório público.

### 4. Instale o PHPMailer

O projeto possui `composer.lock`, mas não inclui `composer.json` nesta versão. Execute dentro da pasta `code`:

```powershell
composer require phpmailer/phpmailer:^6.12
```

Isso cria o arquivo de dependências e a pasta `vendor`. A aplicação procura o autoloader em `vendor/autoload.php`.

### 5. Acesse a aplicação

Com os arquivos diretamente em `C:\wamp64\www\no-que-isso-vai-dar\code`, acesse:

```text
http://localhost/no-que-isso-vai-dar/code/src/home/home.php
```

Se renomear ou mover a pasta `code`, ajuste o endereço da mesma forma. Os links internos usam `src/caminhos.php` para identificar a base da aplicação.

## Recuperação de senha

A recuperação está disponível em:

```text
src/usuario/recuperar_senha/recuperar_senha.php
```

O envio utiliza PHPMailer e SMTP. Configure estas variáveis de ambiente no sistema operacional ou no servidor:

```text
TCC_SMTP_HOST=smtp.exemplo.com
TCC_SMTP_PORT=587
TCC_SMTP_ENCRYPTION=tls
TCC_SMTP_USER=usuario@exemplo.com
TCC_SMTP_PASSWORD=sua-senha
TCC_EMAIL_FROM=usuario@exemplo.com
TCC_BASE_URL=http://localhost/no-que-isso-vai-dar/code
```

Use `ssl` com a porta `465`, se esse for o método exigido pelo provedor. Nunca envie credenciais reais para o repositório.

O link de recuperação expira após uma hora e fica associado ao usuário que solicitou o processo.

## Principais páginas

- Página inicial: `src/home/home.php`
- Login e cadastro: `src/usuario/login.php`
- Dashboard: `src/usuario/dashboard.php`
- Cadastro de receita: `src/receita/CRUD_receita/cadastrar_receita.php`
- Busca por ingredientes: `src/receita/busca_ingrediente/busca_ingrediente.php`
- Painel administrativo: `src/admin/painel_administrativo.php`

## Segurança

- Senhas cadastradas com `password_hash()`
- Verificação de senha com `password_verify()`
- Consultas parametrizadas com PDO
- Validações no front-end e no back-end
- Controle de acesso nas áreas administrativas
- Tokens de recuperação armazenados como hash SHA-256

## Documentação

A documentação acadêmica original está em:

```text
docs/No Que Isso Vai Dar Site - De Receitas Com Busca Por Ingrediente.pdf
```

## Próximos passos

- Implementar favoritos
- Implementar denúncias de receitas
- Expandir comentários e avaliações
- Criar uma navegação dedicada por categorias
- Ajustar proporcionalmente os ingredientes pela quantidade de porções
- Criar uma versão responsiva ou aplicativo para dispositivos móveis

## Repositório

https://github.com/amanda-veiga-furtado/no-que-isso-vai-dar-code

## Autoria

Projeto desenvolvido por Amanda Veiga Furtado como Trabalho de Conclusão de Curso para o curso de Análise e Desenvolvimento de Sistemas da Faculdade de Tecnologia do Ipiranga.