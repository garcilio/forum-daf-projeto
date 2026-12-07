# Páginas e ficheiros do DAF Forum

Este guia fica dentro do projeto e os links para ficheiros são relativos à raiz, para os abrires no IDE. O site local usa `http://localhost:8086` (ver [README.md](README.md)); `{id}` e `{questionId}` devem ser substituídos por identificadores reais. As rotas `/api` são endpoints de dados, não páginas HTML.

## Páginas do site

| Página | Endereço local | Ficheiros para abrir no IDE | Acesso |
|---|---|---|---|
| Início | [http://localhost:8086/](http://localhost:8086/) | [HomeController](src/Infrastructure/Http/HomeController.php) · [template](templates/home/index.html.twig) | Público |
| Perguntas | [http://localhost:8086/threads](http://localhost:8086/threads) | [ThreadController](src/Infrastructure/Http/ThreadController.php) · [template da lista](templates/forum/index.html.twig) | Público |
| Ver pergunta | `http://localhost:8086/threads/{id}` | [ThreadController](src/Infrastructure/Http/ThreadController.php) · [template da pergunta](templates/forum/show.html.twig) | Público |
| Fazer uma pergunta | [http://localhost:8086/threads/new](http://localhost:8086/threads/new) | [ThreadController](src/Infrastructure/Http/ThreadController.php) · [formulário](templates/forum/new.html.twig) | Requer sessão iniciada |
| Iniciar sessão | [http://localhost:8086/login](http://localhost:8086/login) | [LoginController](src/Infrastructure/Http/LoginController.php) · [template](templates/security/login.html.twig) | Público |
| Criar conta | [http://localhost:8086/register](http://localhost:8086/register) | [RegisterController](src/Infrastructure/Http/RegisterController.php) · [template](templates/registration/register.html.twig) | Público |
| A minha conta | [http://localhost:8086/account](http://localhost:8086/account) | [AccountController](src/Infrastructure/Http/Account/AccountController.php) · [template](templates/account/index.html.twig) | Requer sessão iniciada |
| Gestão de utilizadores | [http://localhost:8086/admin/users](http://localhost:8086/admin/users) | [UserListController](src/Infrastructure/Http/Admin/UserListController.php) · [template](templates/admin/users/index.html.twig) | Requer perfil de administrador |
| Editar utilizador | `http://localhost:8086/admin/users/{id}/edit` | [UserEditController](src/Infrastructure/Http/Admin/UserEditController.php) · [template](templates/admin/users/edit.html.twig) | Requer perfil de administrador |
| Consentimento OAuth | [http://localhost:8086/authorize](http://localhost:8086/authorize) | [template](templates/oauth/authorize.html.twig) · [configuração OAuth](config/packages/league_oauth2_server.yaml) · [descrições dos scopes](src/Infrastructure/Http/OAuth/ScopeDescriptions.php) | Requer sessão iniciada e um pedido OAuth válido; não abrir isoladamente |

## Ações do site

Estas rotas processam formulários ou terminam a sessão; não são páginas independentes.

| Método e caminho | Para que serve | Ficheiro no IDE |
|---|---|---|
| `POST /account/details` | Guarda as alterações ao nome e email na conta atual. | [UpdateDetailsController](src/Infrastructure/Http/Account/UpdateDetailsController.php) |
| `POST /account/password` | Altera a palavra-passe da conta atual. | [ChangePasswordController](src/Infrastructure/Http/Account/ChangePasswordController.php) |
| `GET /logout` | Termina a sessão atual e regressa ao início. | [LogoutController](src/Infrastructure/Http/LogoutController.php) |
| `POST /admin/users/{id}/promote` | Promove o utilizador indicado a administrador. | [PromoteUserController](src/Infrastructure/Http/Admin/PromoteUserController.php) |
| `POST /admin/users/{id}/demote` | Retira ao utilizador indicado a função de administrador. | [DemoteUserController](src/Infrastructure/Http/Admin/DemoteUserController.php) |
| `POST /admin/users/{id}/ban` | Bane o utilizador indicado. | [BanUserController](src/Infrastructure/Http/Admin/BanUserController.php) |

## API de perguntas e OAuth

As rotas da API requerem um token OAuth válido. As operações de escrita abaixo requerem também o scope `forum:write`.

| Método e caminho | Para que serve | Controller no IDE |
|---|---|---|
| `GET /api/questions/{questionId}` | Consulta uma pergunta. | [ReadQuestionController](src/Infrastructure/Http/Api/Forum/Question/ReadQuestionController.php) |
| `POST /api/questions` | Publica uma pergunta pela API. | [PostQuestionController](src/Infrastructure/Http/Api/Forum/Question/PostQuestionController.php) |
| `PATCH /api/questions/{questionId}` | Edita o título e o corpo da pergunta; só o proprietário pode editar. | [ChangeQuestionController](src/Infrastructure/Http/Api/Forum/Question/ChangeQuestionController.php) |
| `DELETE /api/questions/{questionId}` | Remove a pergunta; permitido ao proprietário ou a um administrador autorizado. | [RemoveQuestionController](src/Infrastructure/Http/Api/Forum/Question/RemoveQuestionController.php) |
| `POST /api/questions/{questionId}/reports` | Denuncia uma pergunta com um motivo; o autor não pode denunciar a própria pergunta. | [ReportQuestionController](src/Infrastructure/Http/Api/Forum/Question/ReportQuestionController.php) |
| `POST /api/questions/{questionId}/votes` | Regista voto `up` ou `down`; não permite votar na própria pergunta nem votar repetidamente. | [VoteQuestionController](src/Infrastructure/Http/Api/Forum/Question/VoteQuestionController.php) |
| `GET /api/me` | Devolve dados da conta associada ao token. | [MeController](src/Infrastructure/Http/Api/MeController.php) |
| `GET /api/users` | Devolve utilizadores; requer perfil de administrador e scope `profile`. | [UsersController](src/Infrastructure/Http/Api/Users/UsersController.php) |
| `POST /token` | Obtém ou renova um token OAuth. | [Configuração OAuth](config/packages/league_oauth2_server.yaml) |
| `POST /device-code` | Endpoint do protocolo OAuth; não é uma página do site. | [Configuração OAuth](config/packages/league_oauth2_server.yaml) |

## Ficheiros das operações de perguntas implementadas

### Remover pergunta

- Aplicação: [comando](src/Application/Forum/RemoveQuestion/RemoveQuestionCommand.php), [handler e regras](src/Application/Forum/RemoveQuestion/RemoveQuestionHandler.php), [erro de autorização](src/Application/Forum/RemoveQuestion/QuestionRemovalDenied.php).
- Persistência: [contrato do repositório](src/Domain/Forum/QuestionRepository.php) e [implementação Doctrine](src/Infrastructure/Persistence/Doctrine/DoctrineQuestionRepository.php).
- HTTP e teste: [controller](src/Infrastructure/Http/Api/Forum/Question/RemoveQuestionController.php), [teste funcional](tests/Functional/Infrastructure/Http/Api/RemoveQuestionControllerTest.php), [teste unitário](tests/Unit/Application/Forum/RemoveQuestion/RemoveQuestionHandlerTest.php).

### Denunciar pergunta

- Aplicação: [comando](src/Application/Forum/ReportQuestion/ReportQuestionCommand.php), [handler e regras](src/Application/Forum/ReportQuestion/ReportQuestionHandler.php), [erro de autorização](src/Application/Forum/ReportQuestion/QuestionReportDenied.php).
- Domínio e persistência: [entidade](src/Domain/Forum/QuestionReport.php), [contrato do repositório](src/Domain/Forum/QuestionReportRepository.php), [implementação Doctrine](src/Infrastructure/Persistence/Doctrine/DoctrineQuestionReportRepository.php), [migração](migrations/Version20261202141918.php).
- HTTP e testes: [controller](src/Infrastructure/Http/Api/Forum/Question/ReportQuestionController.php), [payload](src/Infrastructure/Http/Api/Forum/Question/ReportQuestionPayload.php), [teste funcional](tests/Functional/Infrastructure/Http/Api/ReportQuestionControllerTest.php), [teste unitário](tests/Unit/Application/Forum/ReportQuestion/ReportQuestionHandlerTest.php).

### Votar numa pergunta

- Aplicação: [comando](src/Application/Forum/VoteQuestion/VoteQuestionCommand.php), [handler e regras](src/Application/Forum/VoteQuestion/VoteQuestionHandler.php), [erros de voto](src/Application/Forum/VoteQuestion/QuestionVoteDenied.php) e [voto repetido](src/Application/Forum/VoteQuestion/QuestionAlreadyVoted.php).
- Domínio e persistência: [entidade QuestionVote](src/Domain/Forum/QuestionVote.php), [contrato do repositório](src/Domain/Forum/QuestionVoteRepository.php), [implementação Doctrine](src/Infrastructure/Persistence/Doctrine/DoctrineQuestionVoteRepository.php), [pergunta e contagem](src/Domain/Forum/Question.php), [representação da pergunta](src/Application/Forum/QuestionView.php), [migração](migrations/Version20261207121033.php).
- HTTP e testes: [controller](src/Infrastructure/Http/Api/Forum/Question/VoteQuestionController.php), [payload](src/Infrastructure/Http/Api/Forum/Question/VoteQuestionPayload.php), [teste funcional](tests/Functional/Infrastructure/Http/Api/VoteQuestionControllerTest.php), [teste unitário do handler](tests/Unit/Application/Forum/VoteQuestion/VoteQuestionHandlerTest.php), [teste do domínio](tests/Unit/Domain/Forum/QuestionTest.php), [teste da representação](tests/Unit/Application/Forum/QuestionViewTest.php).

### Editar pergunta

- Aplicação: [comando](src/Application/Forum/ChangeQuestion/ChangeQuestionCommand.php), [handler e regras](src/Application/Forum/ChangeQuestion/ChangeQuestionHandler.php), [erro de autorização](src/Application/Forum/ChangeQuestion/QuestionChangeDenied.php).
- HTTP e teste: [controller](src/Infrastructure/Http/Api/Forum/Question/ChangeQuestionController.php), [payload](src/Infrastructure/Http/Api/Forum/Question/ChangeQuestionPayload.php), [teste funcional](tests/Functional/Infrastructure/Http/Api/ChangeQuestionControllerTest.php).

## Contexto e limites

- A publicação e consulta também têm páginas web: [lista de perguntas](templates/forum/index.html.twig), [página de pergunta](templates/forum/show.html.twig) e [formulário de publicação](templates/forum/new.html.twig), servidos por [ThreadController](src/Infrastructure/Http/ThreadController.php). A publicação pela API usa [PostQuestionController](src/Infrastructure/Http/Api/Forum/Question/PostQuestionController.php).
- Remover, denunciar, votar e editar foram implementados como operações da API; ainda não foram adicionados botões ou formulários para essas ações nas páginas web.
- As tags ficaram fora destas alterações. A migração [Version20261207121924](migrations/Version20261207121924.php) já existe no projeto, mas não representa uma funcionalidade de tags implementada por este trabalho.
- As migrações para denúncias e votos foram criadas, mas não aplicadas à base de dados local.