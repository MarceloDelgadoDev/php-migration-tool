# Workflow de Migração PHP Legacy com IA

> Abordagem avançada usando MCP, Subagentes e Spec-Driven Development para migrar projetos PHP legados (sem framework) para versões modernas do PHP.

---

## Visão geral

O workflow é dividido em **5 fases sequenciais**, cada uma produzindo artefatos auditáveis (markdowns, PRs, relatórios) que você valida antes de avançar. Entre cada fase existe um **gate de revisão humana** — a IA não executa tudo de forma autônoma, ela produz evidências para decisão.

```
Fase 1: Auditoria automatizada
        ↓  [revisão humana]
Fase 2: Spec-Driven Development
        ↓  [aprovação do spec]
Fase 3: Implementação com subagentes
        ↓  [code review via PR]
Fase 4: Validação automatizada
        ↓  [aprovação do relatório de testes]
Fase 5: Entrega e portfólio
```

---

## Fase 1 — Auditoria automatizada

**Objetivo:** Mapear o estado atual do projeto antes de qualquer mudança.

**Agente:** Subagente de análise estática

**MCPs utilizados:**
- `MCP Filesystem` — leitura recursiva do código-fonte
- `MCP GitHub` — criação de issue com o relatório de auditoria

**O que o subagente faz:**
1. Percorre todos os arquivos PHP e mapeia versão mínima exigida por arquivo
2. Identifica funções/extensões depreciadas ou removidas na versão-alvo
3. Lista dependências externas (libs copiadas, includes manuais)
4. Detecta anti-patterns críticos: `mysql_*`, `register_globals`, `magic_quotes`, `short_open_tag`, etc.
5. Gera inventário de arquivos por tipo (controllers, views, helpers, config)
6. Identifica código morto (funções não referenciadas)

**Ferramentas de apoio:**
- [PHP_CompatInfo](https://github.com/llaville/php-compat-info) — análise de compatibilidade por versão
- [PHPStan](https://phpstan.org/) nível 0 — erros básicos
- [Rector](https://getrector.com/) em modo `--dry-run` — prévia das mudanças automáticas

**Artefato produzido:** `reports/audit-report.md`

```markdown
## Sumário da auditoria
- Versão PHP atual detectada: 5.6
- Versão-alvo: 8.3
- Total de arquivos: 247
- Arquivos críticos: 18
- Funções depreciadas encontradas: 43 ocorrências
- Dependências não gerenciadas: 7 libs

## Arquivos críticos
| Arquivo | Problema | Severidade |
|---------|----------|------------|
| auth/login.php | mysql_connect() | Alta |
| ... | ... | ... |
```

**Gate:** Você revisa o relatório, prioriza módulos e decide o escopo da migração.

---

## Fase 2 — Spec-Driven Development

**Objetivo:** Externalizar o contrato implícito do sistema legado antes de qualquer mudança.

**Por que isso é fundamental:** PHP legacy sem testes não tem contrato explícito — o comportamento esperado está implícito no código e nos bugs conhecidos. O SDD força a criação desse contrato antes da implementação.

**Agente:** Subagente de especificação

**MCPs utilizados:**
- `MCP Filesystem` — leitura dos módulos priorizados na Fase 1
- `MCP GitHub` — abertura de PR com o spec para revisão humana

**O que o subagente faz por módulo:**
1. Analisa entradas e saídas de cada função/endpoint
2. Mapeia dependências globais (`$_SESSION`, `$_POST`, variáveis globais)
3. Descreve comportamentos críticos em linguagem natural
4. Lista casos de borda identificados no código
5. Documenta integrações externas (banco, e-mail, APIs)
6. Propõe estrutura modernizada equivalente

**Artefato produzido:** `specs/migration-spec.md`

```markdown
## Módulo: Autenticação

### Comportamento atual
- Recebe `$_POST['usuario']` e `$_POST['senha']`
- Consulta via `mysql_query()` com concatenação direta (SQL injection presente)
- Armazena `$_SESSION['user_id']` em caso de sucesso
- Redireciona para `index.php` ou retorna mensagem de erro via `echo`

### Contrato esperado após migração
- Input: array validado com `usuario` (string) e `senha` (string)
- Consulta via PDO com prepared statements
- Retorna objeto `AuthResult` com `success`, `userId`, `message`
- Sem side effects diretos (sem echo, sem redirect)

### Casos de borda
- Usuário inexistente → retorna AuthResult(success=false)
- Senha incorreta → mesmo comportamento (sem distinção por segurança)
- Banco indisponível → lança exceção `DatabaseException`
```

**Gate:** Você revisa e aprova o spec via PR review no GitHub. O spec é a "constituição" da migração — mudanças futuras partem dele.

---

## Fase 3 — Implementação com subagentes

**Objetivo:** Migrar o código em paralelo por módulo, respeitando o spec aprovado.

**Arquitetura de agentes:**

```
Orquestrador
├── Subagente A: módulo autenticação
├── Subagente B: módulo produtos
├── Subagente C: módulo pedidos
└── Subagente N: módulo ...
```

Cada subagente é independente, trabalha em uma branch separada e abre um PR ao finalizar.

**MCPs utilizados:**
- `MCP GitHub` — criação de branches, commits e abertura de PRs
- `MCP Filesystem` — leitura do código legado e escrita do código migrado
- `MCP Shell` — execução de Rector e PHP-CS-Fixer após migração

**Prompt do orquestrador (estrutura):**

```
Você é o orquestrador de migração PHP.
Leia o arquivo specs/migration-spec.md.
Para cada módulo listado, crie uma tarefa com:
  - Branch: migrate/<nome-do-modulo>
  - Contexto: [código legado do módulo]
  - Spec: [seção correspondente do migration-spec.md]
  - Restrições: PHP 8.3, PSR-12, sem framework, PDO obrigatório
  - Artefato esperado: PR com código migrado + testes unitários básicos
Delegue cada tarefa a um subagente independente.
```

**O que cada subagente faz:**
1. Lê o código legado do módulo
2. Lê a seção correspondente do `migration-spec.md`
3. Aplica Rector automaticamente (mudanças seguras)
4. Reescreve manualmente o que o Rector não cobre
5. Formata com PHP-CS-Fixer (PSR-12)
6. Escreve testes unitários básicos (PHPUnit)
7. Abre PR com descrição estruturada

**Artefato produzido:** Um PR por módulo com diff completo

**Gate:** Code review humano em cada PR antes do merge.

---

## Fase 4 — Validação automatizada

**Objetivo:** Garantir que o comportamento após migração é equivalente ao original.

**Agente:** Subagente de testes

**MCPs utilizados:**
- `MCP GitHub` — leitura dos PRs aprovados, comentários em caso de falha
- `MCP Shell` — execução de PHPStan, PHPUnit e testes de regressão

**O que o subagente faz:**
1. Executa PHPStan no código migrado (nível configurável, sugerido: 5)
2. Roda a suite de testes gerada na Fase 3
3. Executa testes de regressão comportamental (comparando outputs)
4. Em caso de falha: abre issue no GitHub com diagnóstico e sugestão de fix
5. Loop de correção autônomo: tenta corrigir erros simples (tipos, nullables), re-executa os testes
6. Escala para revisão humana se não conseguir corrigir em N tentativas

**Estratégia de teste de regressão:**

```php
// Para cada endpoint/função crítica:
// 1. Executa a versão legada com input de produção (anonimizado)
// 2. Executa a versão migrada com o mesmo input
// 3. Compara outputs (JSON diff)
// Divergências = regressão a investigar
```

**Artefato produzido:** `reports/test-report.md`

```markdown
## Resultado da validação
- PHPStan nível 5: 0 erros
- Testes unitários: 94/97 passando (3 pendentes de ajuste)
- Testes de regressão: 12/12 equivalentes
- Issues abertas: 2 (baixa severidade)
```

**Gate:** Você aprova o relatório de testes. Issues críticas bloqueiam o avanço.

---

## Fase 5 — Entrega e portfólio

**Objetivo:** Empacotar a entrega com documentação clara para o cliente e para o portfólio.

**Agente:** Subagente de documentação

**MCPs utilizados:**
- `MCP GitHub` — criação de release, tag e atualização do README
- `MCP Filesystem` — geração de CHANGELOG e documentação técnica

**O que o subagente faz:**
1. Gera `CHANGELOG.md` a partir dos PRs merged (conventional commits)
2. Atualiza o `README.md` com: versão PHP antes/depois, módulos migrados, instruções de setup
3. Cria `docs/migration-decisions.md` com as decisões técnicas tomadas
4. Abre release no GitHub com tag semântica
5. Gera `docs/client-report.md` — relatório executivo para o cliente (sem jargão técnico)

**Artefatos produzidos:**
- `CHANGELOG.md`
- `docs/migration-decisions.md`
- `docs/client-report.md`
- GitHub Release com tag

---

## Componentes transversais

### MCP stack recomendada

| MCP | Propósito |
|-----|-----------|
| `MCP Filesystem` | Leitura e escrita de arquivos locais |
| `MCP GitHub` | Branches, PRs, issues, releases |
| `MCP Shell` | Execução de Rector, PHPStan, PHP-CS-Fixer, PHPUnit |
| `MCP DB Inspector` | Introspecção do schema legado (MySQL/PostgreSQL) |

### Padrão de subagentes

- **1 tarefa atômica por subagente** — nunca delegar "migre o sistema inteiro"
- **Contexto mínimo** — cada subagente recebe apenas o que precisa (código do módulo + seção do spec)
- **Artefato explícito** — o prompt define exatamente o que deve ser produzido
- **Branch isolada** — cada subagente trabalha em sua própria branch, sem conflitos

### Human-in-the-loop (gates obrigatórios)

| Após fase | O que revisar | Bloqueante? |
|-----------|---------------|-------------|
| Fase 1 | Escopo da migração, prioridade de módulos | Sim |
| Fase 2 | Spec de cada módulo (PR review) | Sim |
| Fase 3 | Code review de cada PR migrado | Sim |
| Fase 4 | Relatório de testes, issues abertas | Sim se crítico |
| Fase 5 | Changelog, release notes | Recomendado |

---

## Estrutura do repositório

```
legacy-php-migrator/
├── .github/
│   └── workflows/
│       ├── lint.yml          # PHP-CS-Fixer + PHPStan no PR
│       └── test.yml          # PHPUnit no merge
├── agents/
│   ├── orchestrator.md       # Prompt do orquestrador
│   ├── auditor.md            # Prompt do subagente de auditoria
│   ├── specwriter.md         # Prompt do subagente de spec
│   ├── migrator.md           # Prompt do subagente de implementação
│   └── validator.md          # Prompt do subagente de validação
├── specs/
│   └── migration-spec.md     # Spec aprovado (gerado na Fase 2)
├── reports/
│   ├── audit-report.md       # Gerado na Fase 1
│   └── test-report.md        # Gerado na Fase 4
├── docs/
│   ├── migration-decisions.md
│   └── client-report.md
├── src/                      # Código migrado
├── legacy/                   # Código original (read-only, referência)
├── tests/                    # Testes gerados na Fase 3
├── CHANGELOG.md
└── README.md
```

---

## Tech stack

| Ferramenta | Papel |
|------------|-------|
| [Claude Code](https://claude.ai/code) | Orquestração dos agentes via CLI |
| [Rector](https://getrector.com/) | Refatoração automática e segura |
| [PHPStan](https://phpstan.org/) | Análise estática tipada |
| [PHP-CS-Fixer](https://cs.symfony.com/) | Formatação PSR-12 |
| [PHPUnit](https://phpunit.de/) | Testes unitários |
| [MCP GitHub](https://github.com/modelcontextprotocol/servers) | Versionamento via agentes |
| GitHub Actions | CI/CD automatizado |

---

## Por que esse workflow é um portfólio forte

O repositório não contém apenas o código migrado — ele expõe o **processo completo**:

- Os prompts dos agentes são reutilizáveis em outros projetos
- Os specs documentam decisões técnicas que normalmente se perdem
- Os relatórios de auditoria e teste são evidências para o cliente
- A estrutura de branches/PRs mostra rastreabilidade total

Qualquer cliente pode auditar cada decisão tomada durante a migração. Isso é mais valioso do que entregar só o código final.

---

## Próximos passos sugeridos

- [ ] Template completo de `migration-spec.md`
- [ ] Prompt do orquestrador (pronto para uso no Claude Code)
- [ ] Prompt de cada subagente
- [ ] `audit-report.md` de exemplo
- [ ] Workflow do GitHub Actions para CI da migração
- [ ] Checklist detalhado da Fase 1

---

*Gerado com Claude — workflow desenvolvido para uso próprio e clientes com projetos PHP legados.*
