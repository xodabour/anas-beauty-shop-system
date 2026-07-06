# Homologacao Alpha - Sprint 17

Data: 2026-07-05

## Resumo geral

A homologacao alpha foi iniciada com foco em ambiente, rotas, fluxos funcionais, seguranca e consistencia dos modulos existentes.

O ambiente local desta maquina nao possui `php`, `mysql` ou `mysqld` disponiveis no PATH. Por isso, nao foi possivel subir o servidor PHP, importar o banco, executar `php -l`, acessar paginas via HTTP 200 ou executar os fluxos end-to-end no navegador.

O sistema nao deve ser considerado homologado em alpha ate que esses testes sejam executados em um ambiente com PHP e MySQL disponiveis.

## Preparacao do ambiente

- PHP: nao encontrado no PATH.
- MySQL client: nao encontrado no PATH.
- MySQL server: nao encontrado no PATH.
- `.env`: criado com os parametros atuais do projeto.
- `storage/uploads/logos`: verificado/criado.
- `storage/uploads/clientes`: verificado/criado.
- `storage/uploads/procedimentos`: verificado/criado.
- `storage/uploads/anexos`: verificado/criado.
- `database/schema.sql`: nao importado por ausencia do MySQL.
- `database/sprint16_configuracoes_avancadas.sql`: nao executado por ausencia do MySQL.

## Checklist dos modulos

- Autenticacao: validacao estatica concluida; teste real pendente por ausencia de PHP/MySQL.
- Dashboard: validacao estatica concluida; HTTP 200 e KPIs reais pendentes.
- Clientes: bugs corrigidos em reativacao e visualizacao de anexos; fluxo real pendente.
- Profissionais: validacao estatica concluida; fluxo real pendente.
- Categorias: bugs corrigidos em edicao, exclusao logica e logs; fluxo real pendente.
- Procedimentos: validacao estatica concluida; fluxo real pendente.
- Agenda: status editavel adicionado ao formulario existente; fluxo real pendente.
- Uploads: link de visualizacao de anexos corrigido; upload real pendente.
- Permissoes: validacao estatica de RBAC concluida; teste real por perfil pendente.
- Logs: lacuna de logs em categorias corrigida; verificacao real no banco pendente.
- Configuracoes avancadas: validacao estatica concluida; persistencia real pendente.

## Quantidade de testes executados

Total executado: 18 verificacoes.

- 3 verificacoes de binarios de ambiente (`php`, `mysql`, `mysqld`).
- 1 verificacao de existencia do `.env`.
- 4 verificacoes/criacoes de diretorios de upload.
- 1 criacao do diretorio `docs`.
- 1 varredura de SQL direto em `public`.
- 1 varredura de CSRF em views.
- 1 varredura de validacao CSRF em rotas publicas.
- 1 varredura de referencias antigas para `tab=feriados`.
- 5 leituras/revisoes estaticas de controladores, models e views criticas.

## Bugs encontrados

Total: 7.

1. Ambiente sem PHP no PATH, impedindo servidor local, lint e testes HTTP.
2. Ambiente sem MySQL client/server no PATH, impedindo importacao e teste de persistencia.
3. Cliente podia ser desativado, mas nao havia fluxo real para reativar pela listagem.
4. Anexos de cliente eram listados sem link para visualizacao.
5. Categorias podiam ser criadas, mas nao editadas.
6. Categorias nao tinham exclusao logica.
7. Criacao/alteracao de categorias nao registrava logs.

## Bugs corrigidos

Total: 5 corrigidos no codigo.

- Reativacao de clientes por toggle real, com log de reativacao/desativacao.
- Listagem administrativa de clientes incluindo inativos para permitir reativacao.
- Link de visualizacao de anexos de cliente.
- Edicao, ativacao/desativacao logica e logs de categorias.
- Edicao de status da agenda no formulario existente.

## Bugs pendentes

- Validacao runtime completa bloqueada pela ausencia de PHP e MySQL.
- Importacao do schema e da migracao incremental nao executada.
- HTTP 200 de todas as paginas nao verificado.
- Fluxos end-to-end por perfil nao executados.
- Performance real de consultas nao medida.

## Arquivos modificados

- `.env`
- `app/Models/CategoriaProcedimento.php`
- `app/Models/Cliente.php`
- `app/views/agenda/form.php`
- `app/views/clientes/index.php`
- `app/views/clientes/show.php`
- `app/views/procedimentos/index.php`
- `database/schema.sql`
- `database/sprint16_configuracoes_avancadas.sql`
- `docs/HOMOLOGACAO_ALPHA.md`
- `public/agenda.php`
- `public/clientes.php`
- `public/procedimentos.php`

## Riscos encontrados

- A aplicacao depende de PHP e MySQL locais, mas o ambiente atual nao fornece esses comandos.
- A migracao incremental usa `ADD COLUMN IF NOT EXISTS`; confirmar compatibilidade com a versao real do MySQL/MariaDB usada no ambiente de homologacao.
- `APP_STORAGE_URL` aponta para `/sistema-salao/storage`; confirmar configuracao do servidor para servir ou proteger arquivos conforme a politica desejada.
- Alguns textos antigos do projeto ainda apresentam problemas de codificacao visual.

## Recomendacoes

1. Instalar PHP 8.x com extensoes `pdo_mysql`, `fileinfo`, `mbstring` e `session`.
2. Instalar e iniciar MySQL ou MariaDB local.
3. Garantir que `php`, `mysql` e `mysqld` estejam no PATH.
4. Executar `database/schema.sql`.
5. Executar `database/sprint16_configuracoes_avancadas.sql`.
6. Rodar `php -l` em todos os arquivos PHP.
7. Subir o servidor com `php -S localhost:8000 -t public`.
8. Executar todos os fluxos obrigatorios com usuarios Administrador, Recepcionista e Profissional.
9. Conferir a tabela `logs` apos cada acao mutavel.

## Conclusao

Homologacao alpha nao concluida.

Foram feitas preparacoes e correcoes estaticas importantes, mas a Sprint 17 exige prova funcional em ambiente local. Como PHP e MySQL nao estao disponiveis nesta maquina, nao e tecnicamente correto declarar o sistema homologado.
