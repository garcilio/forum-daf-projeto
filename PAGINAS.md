# Páginas e links do DAF Forum

Este documento lista as páginas e os principais endpoints disponíveis no projeto. Os links usam o endereço local indicado no `README.md`: <http://localhost:8086>. Para os caminhos com `{id}`, substitui o marcador pelo identificador real da pergunta ou do utilizador.

## Páginas do site

| Página | Link | Para que serve | Acesso |
|---|---|---|---|
| Início | [http://localhost:8086/](http://localhost:8086/) | Apresenta o DAF Forum e encaminha para o registo ou início de sessão. | Público |
| Perguntas | [http://localhost:8086/threads](http://localhost:8086/threads) | Lista as perguntas publicadas, com título, excerto, autor e data. | Público |
| Ver pergunta | `http://localhost:8086/threads/{id}` | Mostra o título, conteúdo, autor e data de uma pergunta. `{id}` é o identificador da pergunta. | Público |
| Fazer uma pergunta | [http://localhost:8086/threads/new](http://localhost:8086/threads/new) | Apresenta o formulário para publicar uma pergunta com título e detalhes. | Requer sessão iniciada |
| Iniciar sessão | [http://localhost:8086/login](http://localhost:8086/login) | Permite entrar com o email e a palavra-passe de uma conta existente. | Público |
| Criar conta | [http://localhost:8086/register](http://localhost:8086/register) | Permite criar uma conta com nome, email e palavra-passe. | Público |
| A minha conta | [http://localhost:8086/account](http://localhost:8086/account) | Permite consultar e alterar o nome, o email e a palavra-passe da própria conta. | Requer sessão iniciada |
| Gestão de utilizadores | [http://localhost:8086/admin/users](http://localhost:8086/admin/users) | Lista utilizadores e permite filtrar por função/estado e pesquisar por nome ou email. | Requer perfil de administrador |
| Editar utilizador | `http://localhost:8086/admin/users/{id}/edit` | Permite a um administrador alterar os dados, a função ou o estado de um utilizador. `{id}` é o identificador do utilizador. | Requer perfil de administrador |
| Consentimento OAuth | [http://localhost:8086/authorize](http://localhost:8086/authorize) | Mostra a aplicação que pede acesso à conta e as permissões solicitadas, para aprovar ou recusar. | Requer sessão iniciada e um pedido OAuth válido; não é uma página para abrir isoladamente |

## Ações do site

Estas rotas processam formulários ou terminam a sessão; não são páginas independentes.

| Método e caminho | Para que serve | Acesso |
|---|---|---|
| `POST /account/details` | Guarda as alterações ao nome e email na conta atual. | Requer sessão iniciada |
| `POST /account/password` | Altera a palavra-passe da conta atual. | Requer sessão iniciada |
| `GET /logout` | Termina a sessão atual, se existir, e regressa ao início. | Acessível; encerra a sessão autenticada |
| `POST /admin/users/{id}/promote` | Promove o utilizador indicado a administrador. | Requer perfil de administrador |
| `POST /admin/users/{id}/demote` | Retira ao utilizador indicado a função de administrador. | Requer perfil de administrador |
| `POST /admin/users/{id}/ban` | Bane permanentemente o utilizador indicado. | Requer perfil de administrador |

## API e OAuth

Os endpoints da API devolvem dados, não páginas HTML. As rotas sob `/api` requerem um token de acesso OAuth válido; alguns recursos também exigem permissões específicas.

| Método e caminho | Para que serve / acesso adicional |
|---|---|
| `GET /api/me` | Devolve os dados da conta associada ao token. Requer a permissão `profile`; o email depende também da permissão `email`. |
| `GET /api/users` | Devolve uma lista paginada de utilizadores. Requer perfil de administrador e a permissão `profile`. |
| `GET /api/questions/{questionId}` | Devolve os dados da pergunta indicada. Substitui `{questionId}` pelo identificador da pergunta. |
| `POST /api/questions` | Cria uma pergunta através da API. |
| `POST /token` | Endpoint OAuth para obter ou renovar um token; não é uma página do site. |
| `POST /device-code` | Endpoint OAuth de protocolo; não é uma página do site. |

## Nota sobre funcionalidades

Embora a página inicial descreva o fórum como um espaço para perguntas e respostas, no código atual estão disponíveis páginas e endpoints para listar, consultar e publicar perguntas. Não foram encontradas rotas para publicar respostas, votar ou navegar por etiquetas.