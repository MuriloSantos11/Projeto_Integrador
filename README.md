# ArenaSports

Sistema web para criação e gerenciamento de torneios esportivos, desenvolvido como Projeto Integrador do curso Técnico em Desenvolvimento de Sistemas do SENAI-SP.

O ArenaSports permite cadastrar torneios, gerenciar equipes, organizar partidas, atualizar placares e acompanhar a classificação dos campeonatos.

## Tecnologias utilizadas

- HTML5
- CSS3
- JavaScript
- PHP
- PostgreSQL

## Funcionalidades

### Torneios
- Cadastrar torneios.
- Listar e consultar torneios.
- Atualizar informações.
- Excluir torneios.

### Equipes
- Cadastrar equipes vinculadas a torneios.
- Listar e consultar equipes.
- Atualizar informações.
- Excluir equipes.

### Partidas
- Cadastrar partidas.
- Consultar partidas.
- Atualizar informações.
- Registrar e atualizar placares.
- Excluir partidas.

### Classificação
- Consultar a classificação dos torneios com base nos resultados das partidas.

## Estrutura do projeto

```text
ArenaSports/
│
├── backend/
│   ├── config/
│   │   └── database.php
│   ├── controllers/
│   ├── helpers/
│   └── routes/
│       └── api.php
│
├── database/
│   └── arenasports.sql
│
├── frontend/
│   ├── css/
│   ├── js/
│   ├── index.html
│   └── ...
│
├── .env.example
├── .gitignore
└── README.md
```

O arquivo `.env` deve ser criado localmente e não deve ser enviado ao GitHub.

## Configuração do banco de dados

1. Instale o PostgreSQL e o pgAdmin.
2. Crie um banco de dados chamado `arenasports`.
3. Abra o Query Tool no pgAdmin.
4. Execute o script `database/arenasports.sql`.
5. Configure as credenciais de acesso no arquivo `.env`.

### Exemplo de configuração

Copie o arquivo `.env.example`, renomeie a cópia para `.env` e configure os dados do PostgreSQL:

```env
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=arenasports
DB_USER=postgres
DB_PASSWORD=SUA_SENHA
```

Substitua `SUA_SENHA` pela senha do usuário PostgreSQL do computador.

**Importante:** o arquivo `.env` contém informações privadas e não deve ser publicado no GitHub.

## Como executar o projeto

### Requisitos

