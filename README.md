# ArenaSports

Sistema web para a criação e gerenciamento de torneios esportivos, equipes e partidas.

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
- Integração entre frontend e API usando `fetch()`.

## Estrutura do projeto

```text
ArenaSports/
├── backend/
│   ├── config/
│   ├── controllers/
│   ├── helpers/
│   └── routes/
├── database/
│   └── arenasports.sql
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
- Crie um banco chamado `arenasports`.
- Execute o arquivo `database/arenasports.sql`.

### 2. Configuração

Copie `.env.example` para `.env` e configure os dados de acesso ao PostgreSQL:

```env
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=arenasports
DB_USER=postgres
DB_PASSWORD=SUA_SENHA
```

### 3. Iniciar a API

Na pasta principal do projeto, execute:

```bash
php -S 127.0.0.1:8000 backend/routes/api.php
```

### 4. Iniciar o frontend

Em outro terminal, execute:

```bash
cd frontend
php -S 127.0.0.1:5500
```

Acesse:

- Frontend: http://127.0.0.1:5500
- API: http://127.0.0.1:8000/health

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

Também existem rotas para consultar equipes, partidas e classificação de um torneio.

## Testes

As rotas da API podem ser testadas utilizando Thunder Client ou Postman.

## Segurança

As credenciais do banco ficam no arquivo `.env`, que não deve ser enviado ao GitHub. O arquivo `.env.example` contém apenas um modelo de configuração.

## Autores

Desenvolvido por **Murilo Santos** e **Felipe Scalfi** como Projeto Integrador do curso Técnico em Desenvolvimento de Sistemas.