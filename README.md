# Sistema interno Ana's Beauty Shop

Projeto em PHP puro, PDO e Tailwind CSS para um sistema interno mobile-first do salão Ana's Beauty Shop.

## Estrutura atual

- public/: rotas simples para login, dashboard e logout
- app/config/: configuração geral do app e conexão com o banco
- app/helpers/: helpers para autenticação, flash messages e renderização de views
- app/views/: layouts, partials e páginas separadas por módulo
- assets/: estilos e scripts base
- database/schema.sql: modelagem inicial do banco de dados

## Requisitos

- PHP com extensão PDO para MySQL
- MySQL rodando localmente

## Configuração

1. Crie o banco MySQL com os dados:
   - banco: anas_sistema
   - usuário: root
   - senha: vazia
   - host: localhost

2. Execute o script SQL em database/schema.sql.

3. Acesse a pasta public do projeto pelo servidor local, por exemplo:
   - http://localhost/sistema-salao/public/

4. Faça login com:
   - e-mail: ana@beautyshop.com
   - senha: 123456

## Modelagem do banco

O schema atual inclui a estrutura inicial para:

- usuários
- profissionais
- clientes
- categorias de procedimentos
- procedimentos
- status de agendamento
- agendamentos
- configurações

A modelagem usa InnoDB, utf8mb4, chaves estrangeiras, índices relevantes e campos de auditoria com TIMESTAMP.

## Sprint 4 — CRUD de clientes

Nesta sprint foram adicionadas as páginas de clientes com:

- listagem de clientes ativos
- busca por nome ou telefone
- cadastro
- edição
- visualização de detalhes
- desativação em vez de exclusão

As páginas de clientes ficam protegidas por sessão e seguem o layout mobile-first do sistema.

## Sprint 5 — CRUD de profissionais

Nesta sprint foram adicionadas as páginas de profissionais com:

- listagem de profissionais ativos
- busca por nome, telefone ou e-mail
- cadastro
- edição
- visualização de detalhes
- desativação em vez de exclusão
- seletor visual para a cor da agenda

As páginas de profissionais também ficam protegidas por sessão e continuam seguindo o padrão mobile-first do sistema.

## Sprint 6 — Camada de acesso ao banco (Models)

A arquitetura foi reorganizada para centralizar as consultas SQL em classes model:

- BaseModel: conexão PDO e métodos auxiliares
- Cliente: operações para clientes
- Profissional: operações para profissionais
- Usuario: operações para login

As páginas públicas passaram a receber dados, chamar os models e renderizar as views, sem depender diretamente de SQL.

## Sprint 7 — CRUD de procedimentos

Nesta sprint foram adicionadas as páginas de procedimentos com:

- listagem de procedimentos ativos
- busca por nome, descrição ou categoria
- cadastro e edição
- visualização de detalhes
- desativação sem exclusão
- gerenciamento simples de categorias
- seletor visual para a cor da agenda

As páginas de procedimentos continuam protegidas por sessão e seguem o padrão mobile-first do sistema.

## Sprint 9 — Agenda visual diária

Nesta sprint foi adicionada a tela de agenda diária com:

- visualização da agenda do dia
- troca de data
- listagem de agendamentos por horário
- criação, edição e cancelamento de agendamentos
- uso da camada AgendaService para regras de negócio
- formulário com clientes, profissionais e procedimentos ativos
- preenchimento automático de duração e valor a partir do procedimento
- mensagens de erro vindas das exceptions do serviço
- navegação inferior com acesso à agenda
- card de agenda no dashboard

As páginas de agenda continuam protegidas por sessão e não usam SQL direto nas páginas públicas.

## Sprint 10 — UX da Agenda Mobile

Nesta sprint a interface da agenda diária foi aprimorada para celular com:

- timeline visual por horário com estados livres e ocupados
- destaque visual por cor do procedimento
- badges coloridos para os status de agendamento
- botão flutuante para criar novo atendimento
- cards mais completos com horário, cliente, procedimento, profissional, duração, valor e status
- ações rápidas para editar, concluir e cancelar
- navegação rápida entre ontem, hoje e amanhã
- resumo do dia com atendimentos, horários livres, faturamento previsto e faturamento concluído
- melhorias de usabilidade para toque, espaçamento e legibilidade

As regras de negócio continuam preservadas, sem alteração no AgendaService, nos Models ou no banco.

## Sprint 11 — Histórico de atendimentos por cliente

Nesta sprint a ficha do cliente passou a exibir:

- resumo com total de atendimentos, total gasto, último atendimento e próximo agendamento
- histórico completo de atendimentos com data, horário, procedimento, profissional, status, valor e observações
- atalho na agenda para abrir a ficha do cliente ao tocar no nome

A implementação segue a arquitetura com Models e mantém as páginas públicas sem SQL direto.

## Sprint 12 — Dashboard Inteligente

Nesta sprint o dashboard foi transformado em um painel executivo com indicadores reais do salão, incluindo:

- KPIs do dia: atendimentos agendados, concluídos, cancelados, faturamento previsto e realizado, horários livres e taxa de ocupação
- KPIs da semana: total de atendimentos, faturamento, novos clientes, procedimento mais realizado e profissional com mais atendimentos
- KPIs do mês: clientes atendidos, faturamento total, ticket médio, taxa de cancelamento e taxa de ausência
- próximos atendimentos do dia
- alertas para aniversariantes, clientes sem retorno há mais de 90 dias e itens inativos

A consulta foi centralizada no novo model de dashboard, sem SQL direto nas páginas públicas.

## Sprint 13 — Sistema de Permissões (RBAC)

Nesta sprint foi incorporado um sistema de permissões baseado em papéis, preparando o sistema para múltiplos usuários com acesso controlado.

### Novidades

- Nova tabela roles e relacionamento com usuarios
- Papéis padrão: Administrador, Recepcionista e Profissional
- Novo service AuthService com métodos para consultar o usuário logado, verificar papéis e permissões e impor acessos
- Novo middleware RoleMiddleware para centralizar a checagem de autorização
- Nova página Meu Perfil para visualizar informações pessoais, cargo, permissões e alterar senha
- O dashboard agora exibe nome, cargo e permissões do usuário logado
- As páginas principais passam a validar permissões sem SQL direto nas páginas públicas

### Permissões iniciais

- Administrador: acesso completo
- Recepcionista: dashboard, agenda, clientes, procedimentos, profissionais e configurações em leitura
- Profissional: dashboard, minha agenda e meus clientes

## Sprint 14 — Sistema de Uploads

Nesta sprint foi criada uma infraestrutura segura e reutilizável para upload de arquivos, com integração inicial para logotipo do salão e anexos de clientes.

### Estrutura de uploads

- storage/uploads/logos
- storage/uploads/clientes
- storage/uploads/procedimentos
- storage/uploads/anexos

### Regras de segurança

- Aceita apenas imagens JPG, JPEG, PNG, WEBP e PDF
- Limite de 5MB por arquivo
- Nome único gerado automaticamente para evitar sobrescrita
- Validação de MIME type antes do salvamento
- Metadados salvos na tabela arquivos
- Remoção segura do arquivo físico e do registro no banco

### Permissões de arquivos

- Administrador: pode enviar e remover arquivos
- Recepcionista: pode enviar arquivos de clientes
- Profissional: pode visualizar anexos dos clientes relacionados

## Sprint 15 - Sistema de Logs e Auditoria

Nesta sprint foi adicionada uma camada centralizada de auditoria para registrar acoes relevantes dos usuarios sem colocar SQL nas paginas publicas.

### Arquitetura da auditoria

- `database/schema.sql`: cria a tabela `logs`, com usuario, modulo, acao, entidade, descricao, IP, User-Agent e data de criacao.
- `app/Models/Log.php`: concentra as consultas e gravacoes da tabela `logs`.
- `app/Services/LogService.php`: expoe `registrar()` e captura automaticamente usuario logado, IP, User-Agent e data via banco.
- `public/logs.php`: rota protegida por role Administrador para listagem, filtros e detalhe.
- `app/views/logs/index.php` e `app/views/logs/show.php`: interface mobile-first para consulta de auditoria.

### Eventos registrados

- Autenticacao: login, logout e troca de senha.
- Clientes: cadastro, edicao, desativacao, upload e remocao de arquivos.
- Profissionais: cadastro, edicao e desativacao.
- Procedimentos: cadastro, edicao e desativacao.
- Agenda: agendamento criado, editado, cancelado e status alterado.
- Uploads: arquivo enviado e arquivo removido.
- Configuracoes: alteracao de logotipo.

### Como adicionar novos logs

1. Injete ou instancie `LogService` no fluxo que executa a acao.
2. Apos a operacao principal ser concluida com sucesso, chame:

```php
$logService->registrar(
    $_SESSION['user_data'] ?? null,
    'Modulo',
    'Acao executada',
    'entidade',
    $entidadeId,
    'Descricao objetiva do evento'
);
```

3. Mantenha consultas de auditoria dentro de `Log.php` e regras/capturas dentro de `LogService.php`.
4. Nao registre dados sensiveis, como senhas, tokens ou conteudo integral de arquivos.

## Sprint 16 - Configuracoes Avancadas do Salao

Nesta sprint o modulo de configuracoes foi transformado em um centro administrativo para controlar dados gerais, identidade visual, horarios, feriados e notificacoes sem alterar codigo.

### Novas tabelas

- `configuracoes_horarios`: expediente por dia da semana, abertura/fechamento, almoco, intervalo de agendamento e tempo de limpeza.
- `feriados`: datas bloqueadas para agendamento, com opcao recorrente anual.
- `notificacoes_config`: preferencias de lembrete para cliente/profissional e canais ativos.

### Fluxo das configuracoes

- `public/configuracoes.php` controla as abas `geral`, `horarios`, `feriados` e `notificacoes`.
- `ConfiguracaoService` centraliza carregamento, atualizacao, validacao de expediente, feriados e calculo de horarios disponiveis.
- Models dedicados concentram as consultas: `HorarioConfiguracao`, `Feriado` e `NotificacaoConfiguracao`.
- Alteracoes feitas por Administrador registram auditoria via `LogService`.

### Integracao com AgendaService

- A agenda passa a consultar `ConfiguracaoService` para validar expediente.
- Agendamentos sao bloqueados em feriados, dias fechados, fora do horario do dia e durante almoco.
- Intervalo entre horarios e tempo de limpeza sao aplicados conforme `configuracoes_horarios`.
- As configuracoes antigas de expediente na tabela `configuracoes` ficam preservadas por compatibilidade, mas a regra de agenda usa a nova camada.

### Permissoes

- Administrador: edita configuracoes gerais, logo, horarios, feriados e notificacoes.
- Recepcionista: visualiza configuracoes em modo leitura.
- Profissional: nao acessa configuracoes.

### Criterios de aceite

- Sem SQL direto nas paginas publicas.
- Regras de agenda centralizadas em services.
- Alteracoes auditadas em logs.
- Interface responsiva com abas e cards.
- Login, RBAC, uploads, logs, agenda e dashboard preservados.

## Sprint 15.5 - QA e Estabilizacao

Rodada de revisao apos RBAC, uploads e logs, focada em corrigir problemas reais sem criar modulos novos.

### Problemas encontrados

- Acoes de escrita e exclusao eram disparadas por GET em clientes, profissionais, procedimentos, agenda e remocao de arquivos.
- Formularios sensiveis nao tinham protecao CSRF.
- Recepcionista conseguia alterar configuracoes e dados em telas que deveriam ficar em leitura nesta etapa.
- Profissional com permissao de `minha_agenda` e `meus_clientes` visualizava dados gerais, sem escopo.
- Criacao de categoria em procedimentos passava pelo fluxo de salvar procedimento antes do tratamento correto.
- Remocao fisica de upload confiava diretamente no caminho salvo no banco.
- Cores vindas de formulario podiam ser persistidas sem validacao de formato.
- Diretorios sensiveis (`app`, `database` e anexos privados em `storage/uploads`) podiam ficar expostos em servidores Apache mal configurados.

### Correcoes feitas

- Adicionada protecao CSRF em login, logout, perfil, CRUDs, agenda, uploads e configuracoes.
- Acoes mutaveis passaram para POST com token; handlers GET antigos de agenda foram neutralizados.
- Escrita em clientes, profissionais, procedimentos, agenda e configuracoes foi restringida a Administrador.
- Recepcionista permanece com acesso de leitura nas telas permitidas.
- Profissional passa a ver agenda e clientes escopados pelo profissional com mesmo e-mail do usuario; sem vinculo, a lista fica vazia.
- Fluxo de criacao de categoria foi separado por `acao=categoria` e `formnovalidate`.
- Remocao de upload valida se o caminho real esta dentro de `storage/uploads` antes de apagar arquivo fisico.
- Inputs de cor de agenda aceitam apenas hexadecimal `#RRGGBB`.
- Adicionados `.htaccess` defensivos para bloquear acesso direto a `app`, `database` e anexos privados.
- Bottom-nav passou a exibir apenas rotas permitidas ao usuario logado.

### Arquivos alterados

- `app/helpers/auth.php`
- `app/Models/Cliente.php`
- `app/Models/Profissional.php`
- `app/Services/UploadService.php`
- `public/clientes.php`
- `public/profissionais.php`
- `public/procedimentos.php`
- `public/agenda.php`
- `public/configuracoes.php`
- `public/perfil.php`
- `public/login.php`
- `public/logout.php`
- `app/views/auth/login.php`
- `app/views/dashboard/index.php`
- `app/views/clientes/index.php`
- `app/views/clientes/show.php`
- `app/views/clientes/form.php`
- `app/views/profissionais/index.php`
- `app/views/profissionais/show.php`
- `app/views/profissionais/form.php`
- `app/views/procedimentos/index.php`
- `app/views/procedimentos/show.php`
- `app/views/procedimentos/form.php`
- `app/views/agenda/index.php`
- `app/views/agenda/show.php`
- `app/views/agenda/form.php`
- `app/views/configuracoes/index.php`
- `app/views/perfil/index.php`
- `app/views/partials/header.php`
- `app/views/partials/bottom-nav.php`
- `app/.htaccess`
- `database/.htaccess`
- `storage/uploads/clientes/.htaccess`
- `storage/uploads/procedimentos/.htaccess`
- `storage/uploads/anexos/.htaccess`
- `README.md`

### Pontos de atencao

- A associacao do usuario Profissional com o profissional do cadastro depende do mesmo e-mail nos dois registros.
- Os bloqueios `.htaccess` protegem Apache; em Nginx/IIS e preciso regra equivalente no servidor.
- Nao foi possivel executar `php -l` nesta maquina porque o comando `php` nao esta disponivel no PATH.
- Verificacoes estaticas confirmaram ausencia de SQL direto em `public` e ausencia de links GET para acoes mutaveis antigas.

## Sprint 16 - Configuracoes Avancadas da Plataforma

Nesta sprint o modulo de configuracoes foi ampliado para um painel administrativo completo, mantendo a arquitetura existente com Models, Services e Views.

### Arquivos criados

- `app/Models/AgendaBloqueio.php`: model para cadastro, listagem e busca de conflitos de bloqueios da agenda.
- `app/views/configuracoes/bloqueios.php`: tela de gerenciamento de feriados, ferias, treinamentos, manutencoes e bloqueios personalizados.
- `app/views/configuracoes/regras.php`: tela de regras operacionais da agenda.
- `database/sprint16_configuracoes_avancadas.sql`: migracao incremental para bancos existentes.

### Arquivos alterados

- `database/schema.sql`: adiciona campos de configuracao geral, identidade visual, regras da agenda, notificacoes e a tabela `agenda_bloqueios`.
- `app/Models/Configuracao.php`: persiste dados gerais, identidade visual e regras da agenda.
- `app/Models/NotificacaoConfiguracao.php`: persiste canais, automacoes e mensagem personalizada.
- `app/Services/ConfiguracaoService.php`: centraliza carregamento, sanitizacao, validacao de cores, regras, bloqueios e resumo do sistema.
- `app/Services/AgendaService.php`: valida antecedencia minima/maxima, expediente, bloqueios, encaixes, sobreposicoes e intervalos.
- `public/configuracoes.php`: coordena as novas abas e acoes via POST, CSRF, RBAC e logs.
- `public/agenda.php`: envia informacoes de bloqueio para o resumo da agenda.
- `public/dashboard.php`: carrega o resumo de configuracao do sistema.
- `app/views/configuracoes/index.php`: amplia dados gerais, contatos, endereco, CNPJ, cores e arquivos visuais.
- `app/views/configuracoes/horarios.php`: atualiza navegacao das abas.
- `app/views/configuracoes/feriados.php`: mantem a view legada apontando para a nova aba de bloqueios.
- `app/views/configuracoes/notificacoes.php`: adiciona lembrete automatico, confirmacao automatica e mensagem personalizada.
- `app/views/agenda/index.php`: exibe aviso de bloqueio ativo no dia.
- `app/views/dashboard/index.php`: adiciona o card "Configuracao do sistema".

### Alteracoes no banco

- `configuracoes`: novos campos `site`, `cnpj`, `favicon`, `logo_horizontal`, `logo_quadrada`, `cor_destaque`, `duracao_padrao`, `tempo_minimo_atendimentos`, `tempo_limpeza`, `antecedencia_minima_horas`, `antecedencia_maxima_dias`, `permitir_encaixe` e `permitir_sobrepostos`.
- `agenda_bloqueios`: nova tabela com tipo, descricao, data, hora inicial, hora final, profissional opcional e status ativo.
- `notificacoes_config`: novos campos `lembrete_automatico`, `confirmacao_automatica` e `mensagem_personalizada`.

### Fluxo das configuracoes

- A rota `public/configuracoes.php` aceita apenas POST para alteracoes.
- Todos os formularios usam `csrfField()` e validacao por `verifyCsrfToken()`.
- Administrador pode alterar configuracoes; Recepcionista acessa em leitura conforme RBAC existente.
- Cada alteracao bem-sucedida registra auditoria por `LogService`.
- Dados e regras sao tratados em `ConfiguracaoService`; as Views apenas exibem formularios e valores.

### Integracao com AgendaService

- O expediente por dia continua vindo de `configuracoes_horarios`.
- Bloqueios ativos em `agenda_bloqueios` bloqueiam horarios automaticamente, com escopo global ou por profissional.
- Feriados legados continuam respeitados para compatibilidade.
- Regras globais controlam antecedencia minima/maxima, intervalo padrao, duracao padrao, tempo de limpeza, tempo minimo entre atendimentos, encaixe e sobreposicao.
- `permitir_encaixe` libera horarios fora do intervalo padrao.
- `permitir_sobrepostos` libera conflito com agendamentos existentes.

### Permissoes e logs

- Administrador: altera geral, identidade visual, expediente, bloqueios, regras e notificacoes.
- Recepcionista: visualiza configuracoes em modo leitura.
- Profissional: sem acesso ao modulo de configuracoes.
- Logs registrados em modulo `Configuracoes` e, para uploads visuais, tambem em `Uploads`.

## Observações

- O projeto segue uma estrutura simples, sem framework.
- A autenticação continua usando sessão, password_hash e password_verify.
- O comportamento das telas e do fluxo de login permanece preservado.
- A arquitetura atual foi mantida, com regras de negócio em services/models e views isoladas.
