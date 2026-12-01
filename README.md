# ArenaSports

Sistema web para criação e gerenciamento de torneios esportivos. Permite cadastrar torneios, equipes e partidas, além de acompanhar resultados e classificações.

## Tecnologias utilizadas

- HTML5
- CSS3
- JavaScript
- PHP
- PostgreSQL

## Funcionalidades

- Cadastrar, listar, consultar, atualizar e excluir torneios.
- Cadastrar e gerenciar equipes.
- Criar e gerenciar partidas.
- Atualizar placares das partidas.
- Consultar a classificação dos torneios.
- Filtrar partidas por torneio, equipe e status.

## Estrutura do projeto

- `frontend/`: arquivos da interface do sistema.
- `backend/config/`: configuração da conexão com o banco.
- `backend/controllers/`: funções responsáveis pelas operações da API.
- `backend/database/`: script SQL para criação das tabelas.
- `backend/helpers/`: funções auxiliares.
- `backend/routes/`: definição das rotas da API.

## Banco de dados

1. Crie um banco de dados chamado `arenasports` no PostgreSQL.
2. Execute o arquivo `backend/database/arenasports.sql`.
3. Configure os dados de conexão em `backend/config/database.php`.

## Como executar

1. Instale o PHP com suporte ao PostgreSQL.
2. Configure a conexão com o banco de dados.
3. Abra o terminal na pasta do projeto.
4. Inicie o servidor PHP com o comando:

```bash
php -S localhost:8000
```

5. Acesse a interface pelo navegador, conforme a localização dos arquivos do frontend.
6. A API ficará disponível em:

```text
http://localhost:8000/backend/routes/api.php
```

## API

A API utiliza os métodos HTTP:

- `GET`: consultar dados.
- `POST`: cadastrar dados.
- `PUT`: atualizar dados.
- `PATCH`: atualizar o placar.
- `DELETE`: excluir dados.

Os principais recursos são:

- `/torneios`
- `/equipes`
- `/partidas`

## Autor

Desenvolvido como projeto acadêmico do curso Técnico em Desenvolvimento de Sistemas.
