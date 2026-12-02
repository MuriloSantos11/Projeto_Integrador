# ArenaSports

Sistema web para criação e gerenciamento de torneios esportivos, equipes e partidas.

## Tecnologias utilizadas

- HTML5
- CSS3
- JavaScript
- PHP
- PostgreSQL

## Funcionalidades

- Cadastro, consulta, edição e exclusão de torneios.
- Gerenciamento de equipes.
- Cadastro e gerenciamento de partidas.
- Atualização de placares.
- Classificação dos torneios.
- Integração entre frontend e API utilizando `fetch()`.

## Estrutura do projeto

```text
ArenaSports/
├── backend/
│   ├── config/
│   ├── controllers/
│   ├── helpers/
│   └── routes/
├── database/
│   ├── arenasports.sql
│   └── migracao_local_torneio.sql
├── frontend/
│   ├── css/
│   ├── js/
│   └── index.html
├── .env.example
├── .gitignore
└── README.md
```

## Como executar

### 1. Banco de dados

- Instale o PostgreSQL.
- Crie um banco de dados chamado `arenasports`.
- Execute o script `database/arenasports.sql`.
- Se o banco já existir com o schema antigo, execute também `database/migracao_local_torneio.sql` (renomeia a coluna `local` para `local_torneio`).

### 2. Configuração

Copie o arquivo `.env.example` para `.env` e configure suas credenciais:

```env
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=arenasports
DB_USER=postgres
DB_PASSWORD=SUA_SENHA
```

### 3. Iniciar a aplicação

Na pasta principal do projeto, execute:

```bash
php -S 127.0.0.1:8000 backend/index.php
```

Esse comando inicia a API em PHP e também serve os arquivos do frontend na mesma origem.

Acesse o sistema:

- Frontend: http://127.0.0.1:8000
- API: http://127.0.0.1:8000/health

> Observação: o frontend é escrito em JavaScript e conversa com o PostgreSQL apenas por meio da API em PHP (`fetch` → rotas PHP → PDO/pgsql). O navegador não acessa o banco diretamente.

## Principais rotas da API

| Método | Rota | Função |
|---|---|---|
| GET | `/torneios` | Listar torneios |
| POST | `/torneios` | Cadastrar torneio |
| PUT | `/torneios/{id}` | Atualizar torneio |
| DELETE | `/torneios/{id}` | Excluir torneio |
| GET | `/equipes` | Listar equipes |
| POST | `/equipes` | Cadastrar equipe |
| PUT | `/equipes/{id}` | Atualizar equipe |
| DELETE | `/equipes/{id}` | Excluir equipe |
| GET | `/partidas` | Listar partidas |
| POST | `/partidas` | Cadastrar partida |
| PUT | `/partidas/{id}` | Atualizar partida |
| DELETE | `/partidas/{id}` | Excluir partida |
| PATCH | `/partidas/{id}/placar` | Atualizar placar |

O sistema também possui rotas para consultar equipes, partidas e classificação de cada torneio.

## Testes

As rotas da API podem ser testadas utilizando Thunder Client ou Postman.

## Segurança

As credenciais do banco de dados ficam no arquivo `.env`, que não deve ser enviado ao GitHub. O `.env.example` contém apenas um modelo de configuração.

## Autores

Desenvolvido por **Murilo Santos** e **Felipe Scalfi** como Projeto Integrador do curso Técnico em Desenvolvimento de Sistemas.