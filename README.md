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

- PHP 8.0 ou superior.
- Extensão PDO_PGSQL habilitada no PHP.
- PostgreSQL.
- Navegador atualizado.

### 1. Iniciar a API

Abra o terminal na pasta principal do projeto e execute:

```bash
php -S 127.0.0.1:8000 backend/routes/api.php
```

A API ficará disponível em:

`http://127.0.0.1:8000`

Para verificar se está funcionando, acesse:

`http://127.0.0.1:8000/health`

Resposta esperada:

```json
{
  "status": "ok"
}
```

### 2. Iniciar o frontend

Abra um segundo terminal e entre na pasta `frontend`:

```bash
cd frontend
```

Inicie o servidor:

```bash
php -S 127.0.0.1:5500
```

Abra o navegador e acesse:

`http://127.0.0.1:5500`

Com os dois servidores ativos e o banco configurado, o sistema poderá utilizar a API para consultar e gerenciar os dados.

## Rotas da API

A API utiliza métodos HTTP para realizar as operações de gerenciamento.

| Método | Rota | Descrição |
|---|---|---|
| GET | `/health` | Verificar funcionamento da API |
| GET | `/torneios` | Listar torneios |
| POST | `/torneios` | Cadastrar torneio |
| GET | `/torneios/{id}` | Consultar torneio |
| PUT | `/torneios/{id}` | Atualizar torneio |
| DELETE | `/torneios/{id}` | Excluir torneio |
| GET | `/torneios/{id}/equipes` | Listar equipes do torneio |
| GET | `/torneios/{id}/partidas` | Listar partidas do torneio |
| GET | `/torneios/{id}/classificacao` | Consultar classificação |
| GET | `/equipes` | Listar equipes |
| POST | `/equipes` | Cadastrar equipe |
| GET | `/equipes/{id}` | Consultar equipe |
| PUT | `/equipes/{id}` | Atualizar equipe |
| DELETE | `/equipes/{id}` | Excluir equipe |
| GET | `/partidas` | Listar partidas |
| POST | `/partidas` | Cadastrar partida |
| GET | `/partidas/{id}` | Consultar partida |
| PUT | `/partidas/{id}` | Atualizar partida |
| PATCH | `/partidas/{id}/placar` | Atualizar placar |
| DELETE | `/partidas/{id}` | Excluir partida |

## Testes da API

As rotas podem ser testadas utilizando ferramentas como:

- Thunder Client, extensão do Visual Studio Code.
- Postman.

Os testes permitem verificar as operações de cadastro, consulta, atualização e exclusão dos registros.

## Segurança

- As credenciais do banco de dados são armazenadas no arquivo `.env`.
- O arquivo `.env` está protegido pelo `.gitignore`.
- As operações no banco utilizam consultas preparadas com PDO.
- Os dados recebidos pela API passam por validações.

## Autor

Desenvolvido por **Murilo Santos da Silva**, como Projeto Integrador do curso Técnico em Desenvolvimento de Sistemas do SENAI-SP.

**Repositório:** https://github.com/MuriloSantos11/Projeto_Integrador