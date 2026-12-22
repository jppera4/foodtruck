# FoodTruck

Rede social para partilhar comida: fotografias, vídeos e áudios de pratos, com perfis, seguidores, gostos, comentários e notificações.

Aplicação web em **PHP 8.1** e **MySQL 8**, sem framework, pronta a correr com **Docker Compose**.

![Feed com publicações e filtros](docs/screenshots/feed.png)

## Funcionalidades

- **Publicações:** envio de vários ficheiros de uma vez (JPG, PNG, GIF, MP4, MP3), com categoria, tags e visibilidade pública ou privada
- **Feed:** pesquisa por título e filtros por tipo de conteúdo e de comida
- **Interação:** gostos, guardados e seguidores sem recarregar a página, comentários e notificações
- **Perfil:** biografia, fotografia, localização no Google Maps e gráfico de interações
- **Contas:** registo com ativação por email e reCAPTCHA
- **Administração:** gestão de utilizadores e cargos
- **Exportação:** transferência de todas as publicações do utilizador num ZIP
- **Partilha:** Facebook, X e WhatsApp, e tradução para inglês com o Google Tradutor

### Perfis de utilização

| Perfil | O que pode fazer |
|---|---|
| Convidado | Ver e pesquisar publicações públicas |
| Utilizador | Ver também as privadas, gostar, comentar, guardar e seguir |
| Simpatizante | Tudo o anterior e criar publicações |
| Administrador | Tudo o anterior, gerir utilizadores e moderar publicações |

| Publicação | Perfil |
|---|---|
| ![Página de uma publicação](docs/screenshots/publicacao.png) | ![Página de perfil](docs/screenshots/perfil.png) |

## Tecnologias

| Área | Tecnologia |
|---|---|
| Backend | PHP 8.1 (mysqli), Apache |
| Base de dados | MySQL 8 |
| Frontend | HTML, CSS, JavaScript (Fetch API), Chart.js |
| Serviços externos | Google reCAPTCHA, Maps e Tradutor |
| Ambiente | Docker Compose, phpMyAdmin, Mailpit |

## Como correr

É preciso ter o [Docker](https://www.docker.com/products/docker-desktop/) instalado.

1. Na pasta do projeto, cria o ficheiro de configuração e muda as passwords da base de dados:

   ```bash
   cp .env.example .env
   ```

2. Arranca os serviços:

   ```bash
   docker compose up -d --build
   ```

| Serviço | Endereço |
|---|---|
| Aplicação | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 |
| Mailpit (emails recebidos) | http://localhost:8025 |

Se a porta 8080 estiver ocupada, muda `WEB_PORT` e `APP_URL` no `.env`.

### Primeira conta

1. Regista-te na aplicação.
2. Abre o Mailpit e segue o link de ativação. Nenhum email sai do computador.
3. As contas novas têm o perfil Utilizador. Para tornares a primeira administradora, entra no phpMyAdmin com o `DB_USER` e a `DB_PASSWORD` do `.env`, abre `foodtruck_db` e corre no separador SQL:

   ```sql
   UPDATE `auth-permissions` SET idRole = 1 WHERE idUser = 1;
   ```

A base de dados é criada a partir de `database/init.sql` no primeiro arranque. Para recomeçar do zero, apagando todos os dados: `docker compose down -v`.

## Estrutura

```
├── src/                  Aplicação (raiz do Apache)
│   ├── lib/              Ligação à base de dados, autenticação e email
│   ├── form*.php         Formulários
│   ├── process*.php      Processamento de formulários e pedidos AJAX
│   └── uploads/          Ficheiros dos utilizadores (fora do Git)
├── database/init.sql     Estrutura da base de dados e dados base
├── docker/               Configuração do PHP e do Apache
├── Dockerfile
├── docker-compose.yml
└── .env.example          Modelo de configuração
```

## Segurança

- Passwords guardadas com `password_hash`
- Credenciais em variáveis de ambiente, fora do repositório
- Tokens de ativação guardados com hash e válidos por 24 horas
- `lib/` inacessível por URL e execução de PHP desativada em `uploads/`

### Melhorias previstas

- Validar no servidor o perfil de quem publica (hoje só o botão é escondido)
- Proteção CSRF nos formulários e pedidos AJAX
- Prepared statements em todas as queries
- Validar o conteúdo dos ficheiros enviados, além da extensão
- Testes automáticos

## Contexto

Projeto académico realizado em grupo de dois para a unidade curricular de Sistemas Multimédia para a Internet, da Licenciatura em Engenharia Informática e Multimédia do ISEL (2025/2026). Foi depois preparado para correr de forma independente com Docker.

A pasta `src/lib/` tem por base material fornecido pelos docentes da unidade curricular.
