# PRD — php-migration-tool

**Versão:** 1.0  
**Data:** 2026-06-05  
**Status:** Draft  
**Autor:** [seu nome]

---

## Índice

1. [Visão geral](#1-visão-geral)
2. [Problema](#2-problema)
3. [Solução](#3-solução)
4. [Usuários-alvo](#4-usuários-alvo)
5. [Requisitos funcionais](#5-requisitos-funcionais)
6. [Requisitos não funcionais](#6-requisitos-não-funcionais)
7. [Arquitetura da ferramenta](#7-arquitetura-da-ferramenta)
8. [Estrutura do repositório](#8-estrutura-do-repositório)
9. [Fluxo de execução](#9-fluxo-de-execução)
10. [Fases detalhadas](#10-fases-detalhadas)
11. [Configuração por projeto](#11-configuração-por-projeto)
12. [Regras de compatibilidade PHP](#12-regras-de-compatibilidade-php)
13. [Instruções de criação dos arquivos](#13-instruções-de-criação-dos-arquivos)
14. [Casos de uso](#14-casos-de-uso)
15. [Critérios de aceite](#15-critérios-de-aceite)
16. [Fora de escopo](#16-fora-de-escopo)
17. [Roadmap](#17-roadmap)

---

## 1. Visão geral

O **php-migration-tool** é uma ferramenta CLI baseada em IA que automatiza a migração de projetos PHP legados (sem framework) para versões modernas do PHP. Ela combina **MCP (Model Context Protocol)**, **subagentes especializados** e **Spec-Driven Development (SDD)** para produzir migrações rastreáveis, auditáveis e seguras.

A ferramenta é executada via **Claude Code** e opera sobre um projeto PHP local, produzindo artefatos versionados no git em cada etapa antes de avançar.

**Regra de teste de referência deste PRD:** PHP 7.2 → PHP 8.4

---

## 2. Problema

Projetos PHP legados acumulam décadas de decisões esquecidas:

- Funções removidas em versões intermediárias (`mysql_*`, `ereg_*`, `create_function`)
- Vulnerabilidades de segurança embutidas no fluxo principal (SQL injection via `$_POST` direto)
- Dependências copiadas manualmente fora do Composer
- Zero testes — o comportamento esperado está implícito no código
- Nenhum contrato explícito entre módulos

Migrar manualmente é lento, arriscado e não documentado. Usar IA sem estrutura produz código migrado sem rastreabilidade e sem garantia de equivalência comportamental.

---

## 3. Solução

Um workflow em **5 fases sequenciais** com gates de revisão humana entre cada uma. A IA não executa tudo autonomamente — ela produz artefatos auditáveis que o responsável valida antes de avançar.

```
Fase 1: Auditoria automatizada        → audit-report.md
        ↓ [gate: definição de escopo]
Fase 2: Spec-Driven Development       → specs/[modulo].spec.md
        ↓ [gate: aprovação do spec]
Fase 3: Implementação com subagentes  → PRs por módulo
        ↓ [gate: code review]
Fase 4: Validação automatizada        → test-report.md
        ↓ [gate: aprovação de testes]
Fase 5: Entrega e documentação        → CHANGELOG + release
```

**Princípio central do SDD:** nenhum código migrado é escrito sem um spec aprovado. O spec externaliza o contrato implícito do sistema legado antes de qualquer mudança.

---

## 4. Usuários-alvo

**Primário:** Desenvolvedor PHP com experiência intermediária/sênior que usa Claude Code e precisa migrar projetos de clientes ou próprios.

**Secundário:** Equipes de desenvolvimento que precisam padronizar o processo de migração entre projetos e clientes.

**Contexto de uso:**
- Projeto legado PHP sem framework localizado em uma pasta local
- Desenvolvedor com acesso ao Claude Code
- Repositório GitHub para versionamento (opcional na Fase 1, obrigatório a partir da Fase 2)

---

## 5. Requisitos funcionais

### RF-01 — Configuração por projeto
A ferramenta deve aceitar um arquivo `migration.config.json` na raiz com: nome do projeto, caminho do código legado, versão PHP atual e versão PHP alvo. Toda lógica deve derivar desse arquivo.

### RF-02 — Detecção de versão PHP
Na Fase 1, a ferramenta deve detectar automaticamente a versão PHP mínima exigida por arquivo e comparar com a versão declarada no config.

### RF-03 — Auditoria por regras versionadas
A ferramenta deve carregar o arquivo `rules/phpXX-to-XX.md` correspondente ao par de versões do config e usar essas regras como base para a auditoria — não hardcodar versões nos prompts dos agentes.

### RF-04 — Spec por módulo
Cada módulo priorizado na Fase 1 deve gerar um arquivo `.spec.md` independente em `specs/`. O spec deve ter status explícito (`RASCUNHO` / `APROVADO`) e só avançar para a Fase 3 após aprovação.

### RF-05 — Subagentes isolados por módulo
Na Fase 3, cada módulo deve ser migrado por um subagente independente em uma branch separada, abrindo um PR ao finalizar. Subagentes não compartilham contexto entre si.

### RF-06 — Migrador lê spec, não o legado
O subagente de implementação (Fase 3) usa o `.spec.md` aprovado como fonte de verdade. Em caso de conflito entre spec e código legado, segue o spec e registra a divergência no PR.

### RF-07 — Testes gerados a partir do spec
Na Fase 4, os testes são gerados a partir do contrato documentado no spec — não a partir do código migrado. Isso garante que o teste valida o comportamento esperado, não a implementação.

### RF-08 — Relatório executivo para cliente
A Fase 5 deve gerar um `client-report.md` em linguagem não técnica, descrevendo o que foi migrado, os riscos eliminados e o estado final do projeto.

### RF-09 — Rastreabilidade total
Todos os artefatos (specs, relatórios, PRs) devem ser versionados no git. O histórico deve permitir auditar cada decisão tomada durante a migração.

### RF-10 — Confirmação antes de iniciar
O orquestrador deve exibir um resumo do config e aguardar confirmação explícita do usuário antes de iniciar qualquer fase.

---

## 6. Requisitos não funcionais

### RNF-01 — Reutilizável entre projetos
A lógica dos agentes (prompts) não deve conter informações específicas de nenhum projeto. Toda parametrização vem do `migration.config.json`.

### RNF-02 — Sem alterações no código legado
A pasta `source_path` definida no config é **read-only** durante todo o processo. Nenhum agente escreve nela.

### RNF-03 — Gates bloqueantes
Nenhuma fase inicia sem a conclusão e aprovação da fase anterior. O orquestrador verifica o status dos artefatos antes de avançar.

### RNF-04 — Idempotente por fase
Cada fase pode ser re-executada sem efeitos colaterais. Se os artefatos já existirem, o agente pergunta se deve sobrescrever.

### RNF-05 — Portabilidade
A ferramenta funciona em qualquer sistema com Claude Code instalado, PHP disponível no PATH e as dependências de análise instaladas via Composer.

---

## 7. Arquitetura da ferramenta

```
┌─────────────────────────────────────────────────────┐
│                   Claude Code (CLI)                  │
│                  lê CLAUDE.md na raiz                │
└──────────────────────┬──────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────┐
│              Orquestrador (orchestrator.md)          │
│  lê migration.config.json                           │
│  carrega rules/phpXX-to-XX.md                       │
│  gerencia gates entre fases                         │
└──┬──────────┬──────────┬──────────┬──────────┬──────┘
   │          │          │          │          │
   ▼          ▼          ▼          ▼          ▼
Phase-1    Phase-2    Phase-3    Phase-4    Phase-5
Auditor   Specwriter  Migrator  Validator  Documenter
   │          │          │          │          │
   ▼          ▼          ▼          ▼          ▼
audit-    specs/      PRs no     test-      CHANGELOG
report    *.spec.md   GitHub     report     + release
```

### MCPs utilizados

| MCP | Fases | Operações principais |
|-----|-------|----------------------|
| MCP Filesystem | 1, 2, 3, 5 | `list_directory`, `read_file`, `write_file` |
| MCP Shell | 1, 3, 4 | `php -l`, `rector`, `phpstan`, `phpunit` |
| MCP GitHub | 2, 3, 4, 5 | branches, PRs, issues, releases |

---

## 8. Estrutura do repositório

```
php-migration-tool/
│
├── README.md                          ← visão geral e quickstart
├── CLAUDE.md                          ← ponto de entrada do Claude Code
├── migration.config.example.json      ← template de config por projeto
│
├── agents/
│   ├── orchestrator.md                ← orquestrador principal
│   ├── phase-1-auditor.md             ← subagente de auditoria estática
│   ├── phase-2-specwriter.md          ← subagente de especificação (SDD)
│   ├── phase-3-migrator.md            ← subagente de implementação
│   ├── phase-4-validator.md           ← subagente de testes e validação
│   └── phase-5-documenter.md          ← subagente de documentação e entrega
│
├── specs/                             ← criado em runtime pela Fase 2
│   └── .gitkeep
│
├── reports/                           ← criado em runtime pelas Fases 1 e 4
│   └── .gitkeep
│
├── templates/
│   ├── module.spec.md                 ← template preenchido pelo specwriter
│   ├── audit-report.md                ← template do relatório de auditoria
│   └── client-report.md              ← template do relatório executivo
│
├── rules/
│   ├── php56-to-80.md
│   ├── php56-to-81.md
│   ├── php56-to-82.md
│   ├── php56-to-83.md
│   ├── php56-to-84.md
│   ├── php70-to-80.md
│   ├── php70-to-81.md
│   ├── php70-to-82.md
│   ├── php70-to-83.md
│   ├── php70-to-84.md
│   ├── php72-to-80.md                 ← regra de teste deste PRD
│   ├── php72-to-81.md
│   ├── php72-to-82.md
│   ├── php72-to-83.md
│   ├── php72-to-84.md                 ← regra de teste deste PRD (alvo)
│   ├── php74-to-80.md
│   ├── php74-to-81.md
│   ├── php74-to-82.md
│   ├── php74-to-83.md
│   └── php74-to-84.md
│
├── rector/
│   ├── rector-php80.php
│   ├── rector-php81.php
│   ├── rector-php82.php
│   ├── rector-php83.php
│   └── rector-php84.php
│
└── docs/
    ├── fase-1-auditoria.md
    ├── fase-2-spec-driven-development.md
    ├── fase-3-implementacao.md
    ├── fase-4-validacao.md
    ├── fase-5-entrega.md
    └── workflow-completo.md
```

---

## 9. Fluxo de execução

### Do ponto de vista do usuário

```bash
# 1. Clonar a ferramenta
git clone https://github.com/[usuario]/php-migration-tool
cd php-migration-tool

# 2. Configurar o projeto
cp migration.config.example.json migration.config.json
# editar: source_path, php_version_from, php_version_to, nome do projeto

# 3. Abrir no Claude Code
claude .

# 4. Iniciar (o Claude lê o CLAUDE.md automaticamente)
> "iniciar fase 1"
> "iniciar fase 2"
> "iniciar todas as fases"          # com gates entre cada uma
```

### Do ponto de vista do orquestrador

```
1. Lê migration.config.json
2. Exibe resumo: "Projeto X | PHP 7.2 → 8.4 | Fonte: /caminho"
3. Aguarda confirmação do usuário
4. Carrega rules/php72-to-84.md
5. Verifica dependências: php -v, composer, rector, phpstan, phpunit
6. Inicia a fase solicitada
7. Ao final de cada fase, exibe o artefato produzido e aguarda aprovação
8. Só avança após confirmação explícita
```

---

## 10. Fases detalhadas

### Fase 1 — Auditoria automatizada

**Objetivo:** Mapear o estado atual do projeto sem alterar nada.

**Agente:** `agents/phase-1-auditor.md`

**Inputs:**
- `migration.config.json` (source_path, versões)
- `rules/php[from]-to-[to].md` (anti-patterns a caçar)
- Código-fonte em `source_path` (read-only)

**Outputs:** `reports/audit-report.md`

**O que o agente faz:**
1. Inventário de arquivos (quantidade, estrutura, tamanho)
2. Detecção de versão mínima por arquivo via PHP_CompatInfo
3. Varredura de anti-patterns definidos no arquivo de rules
4. Mapeamento de dependências não gerenciadas pelo Composer
5. Detecção de código morto (funções/arquivos sem referências)
6. Execução de `php -l`, `rector --dry-run`, `phpstan --level=0` via MCP Shell
7. Geração do relatório usando `templates/audit-report.md`
8. Abertura de issue no GitHub com o relatório (se `github.create_issues: true`)

**Gate:** Usuário revisa o relatório, define escopo e prioridade dos módulos, e confirma antes da Fase 2.

---

### Fase 2 — Spec-Driven Development

**Objetivo:** Externalizar o contrato implícito de cada módulo antes de qualquer mudança.

**Agente:** `agents/phase-2-specwriter.md`

**Inputs:**
- `reports/audit-report.md` (módulos priorizados no gate anterior)
- Código-fonte dos módulos priorizados (read-only)
- `templates/module.spec.md`

**Outputs:** `specs/[nome-modulo].spec.md` para cada módulo (status: `RASCUNHO`)

**O que o agente faz por módulo:**
1. Lê o código-fonte do módulo
2. Documenta o contrato atual: inputs, outputs, side effects, dependências globais
3. Propõe o contrato esperado após migração
4. Lista casos de borda identificados no código
5. Documenta decisões técnicas (o que muda, o que não muda)
6. Salva o spec com `Status: RASCUNHO`
7. Abre um PR no GitHub para revisão humana

**Gate:** Usuário revisa e aprova cada spec via PR review. Muda o status para `APROVADO`. Sem spec aprovado, a Fase 3 não inicia.

---

### Fase 3 — Implementação com subagentes

**Objetivo:** Migrar cada módulo em paralelo, guiado pelo spec aprovado.

**Agente:** `agents/phase-3-migrator.md` (instanciado N vezes pelo orquestrador)

**Inputs por subagente:**
- `specs/[modulo].spec.md` com `Status: APROVADO`
- `rules/php[from]-to-[to].md`
- `rector/rector-php[to].php`

**Output por subagente:** PR com branch `migrate/[nome-modulo]`

**O que cada subagente faz:**
1. Lê o spec aprovado — **não lê o código legado diretamente**
2. Implementa o código migrado seguindo o contrato do spec
3. Aplica `rector` com a config da versão-alvo
4. Formata com `php-cs-fixer` (PSR-12)
5. Escreve testes unitários básicos com PHPUnit baseados no spec
6. Abre PR com descrição estruturada: o que mudou, por que, divergências encontradas

**Regra crítica:** Em caso de conflito entre spec e código legado, o subagente segue o spec e registra a divergência em um comentário no PR para revisão humana.

**Gate:** Code review humano em cada PR antes do merge.

---

### Fase 4 — Validação automatizada

**Objetivo:** Verificar equivalência comportamental após migração.

**Agente:** `agents/phase-4-validator.md`

**Inputs:**
- `specs/[modulo].spec.md` (fonte dos testes — não o código migrado)
- PRs aprovados e mergeados da Fase 3
- `rules/php[from]-to-[to].md`

**Outputs:** `reports/test-report.md`

**O que o agente faz:**
1. Executa `phpstan analyse --level=5` no código migrado
2. Roda a suite de testes gerada na Fase 3 com PHPUnit
3. Executa testes de regressão comportamental (compara outputs com inputs de produção anonimizados)
4. Em caso de falha: abre issue no GitHub com diagnóstico e sugestão de fix
5. Tenta corrigir erros simples autonomamente e re-executa os testes
6. Escala para revisão humana após 3 tentativas sem sucesso

**Gate:** Usuário aprova o relatório de testes. Issues de severidade Alta bloqueiam o avanço.

---

### Fase 5 — Entrega e documentação

**Objetivo:** Empacotar a entrega com documentação para o cliente e para o portfólio.

**Agente:** `agents/phase-5-documenter.md`

**Inputs:**
- Todos os PRs mergeados
- `reports/audit-report.md`
- `reports/test-report.md`
- `specs/*.spec.md`
- `templates/client-report.md`

**Outputs:**
- `CHANGELOG.md` gerado a partir dos PRs (conventional commits)
- `docs/migration-decisions.md` com decisões técnicas consolidadas
- `docs/client-report.md` em linguagem executiva
- GitHub Release com tag semântica

---

## 11. Configuração por projeto

### `migration.config.json`

```json
{
  "project": {
    "name": "Sistema de Vendas — Cliente X",
    "source_path": "/home/usuario/projetos/cliente-x/legacy",
    "php_version_from": "7.2",
    "php_version_to": "8.4"
  },
  "audit": {
    "ignore_paths": ["vendor/", "node_modules/", "backup/", "tests/"],
    "report_output": "./reports/audit-report.md",
    "max_file_lines_threshold": 500
  },
  "spec": {
    "output_dir": "./specs/",
    "template": "./templates/module.spec.md"
  },
  "github": {
    "repo": "minha-org/cliente-x-migration",
    "create_issues": true,
    "base_branch": "main"
  },
  "tools": {
    "rector": true,
    "phpstan": true,
    "php_cs_fixer": true,
    "phpunit": true,
    "php_compatinfo": false
  }
}
```

### Campos obrigatórios

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `project.name` | string | Nome do projeto, usado nos relatórios |
| `project.source_path` | string | Caminho absoluto do código legado (read-only) |
| `project.php_version_from` | string | Versão PHP atual (`"5.6"`, `"7.0"`, `"7.2"`, `"7.4"`) |
| `project.php_version_to` | string | Versão PHP alvo (`"8.0"` a `"8.4"`) |

### Pares de versão suportados

| De \ Para | 8.0 | 8.1 | 8.2 | 8.3 | 8.4 |
|-----------|-----|-----|-----|-----|-----|
| 5.6       | ✅  | ✅  | ✅  | ✅  | ✅  |
| 7.0       | ✅  | ✅  | ✅  | ✅  | ✅  |
| 7.2       | ✅  | ✅  | ✅  | ✅  | ✅  |
| 7.4       | ✅  | ✅  | ✅  | ✅  | ✅  |

---

## 12. Regras de compatibilidade PHP

Os arquivos em `rules/` definem o que cada agente deve procurar e como agir. Não são executados — são lidos pelo agente como contexto.

### Estrutura de um arquivo de rules

```markdown
# Regras: PHP [from] → PHP [to]

## Funções removidas — quebra imediata
Lista de funções que não existem mais na versão-alvo.
Para cada função: alternativa recomendada.

## Funções depreciadas — warnings
Lista de funções que ainda funcionam mas geram E_DEPRECATED.

## Mudanças de comportamento silenciosas
Casos onde o código executa mas produz resultado diferente.
Estes são os mais perigosos — não geram erro, só bug.

## Mudanças de tipagem e strict mode
Impacto de declare(strict_types=1) e union types.

## Novidades disponíveis na versão-alvo
Recursos modernos que o migrador pode (e deve) usar.

## Recomendações de segurança
Padrões de segurança que devem ser aplicados durante a migração.
```

### Regra de teste: `rules/php72-to-84.md` (resumo)

**Funções removidas entre 7.2 e 8.4:**
- `create_function()` → closures anônimas (removido 8.0)
- `each()` → `foreach` (removido 8.0)
- `__autoload()` → `spl_autoload_register()` (removido 8.0)
- `get_magic_quotes_gpc()` / `get_magic_quotes_runtime()` (removido 8.0)
- `hebrevc()`, `hebrev()`, `money_format()`, `ezmlm_hash()` (removido 8.0)
- `mb_convert_encoding()` com charset aliases antigos (removido 8.2)

**Mudanças de comportamento críticas:**
- `0 == "foo"` era `true` no PHP 7 → `false` no PHP 8.0
- Operador ternário encadeado `$a ? $b : $c ? $d : $e` → erro no PHP 8.0
- `@` não suprime mais `E_ERROR` e `TypeError` no PHP 8.0
- Strings numéricas não-inteiras em contexto de array → `TypeError` no PHP 8.0
- `match` é palavra reservada no PHP 8.0 — variáveis com esse nome quebram

**Novidades a usar na versão-alvo (8.4):**
- Named arguments, match expression, nullsafe operator `?->` (8.0)
- Enums, readonly properties, fibers, `never` return type (8.1)
- Readonly classes, DNF types, `true`/`false`/`null` como tipos (8.2)
- Typed class constants, `#[\Override]` attribute (8.3)
- Property hooks, asymmetric visibility, `array_*` novas funções (8.4)

---

## 13. Instruções de criação dos arquivos

Esta seção descreve, arquivo por arquivo, o que cada um deve conter e como criá-lo. Seguir essa ordem garante que o repositório seja funcional desde o primeiro commit.

---

### 13.1 `CLAUDE.md`

**O que é:** O arquivo lido automaticamente pelo Claude Code ao abrir o projeto. É o "manual de operação" da ferramenta para o Claude.

**Como criar:** Criar na raiz do repositório com o seguinte conteúdo obrigatório:

```markdown
# php-migration-tool

Você é o orquestrador de migração PHP desta ferramenta.

## Inicialização obrigatória
1. Leia `migration.config.json` na raiz
2. Exiba: "Projeto: [name] | PHP [from] → [to] | Fonte: [source_path]"
3. Aguarde confirmação antes de iniciar qualquer fase
4. Carregue `rules/php[from]-to-[to].md` como contexto ativo

## Comandos disponíveis
- "fase 1" ou "auditar"     → executa agents/phase-1-auditor.md
- "fase 2" ou "especificar" → executa agents/phase-2-specwriter.md
- "fase 3" ou "migrar"      → executa agents/phase-3-migrator.md
- "fase 4" ou "validar"     → executa agents/phase-4-validator.md
- "fase 5" ou "entregar"    → executa agents/phase-5-documenter.md
- "todas"                   → executa todas as fases com gates

## Regras absolutas
- NUNCA altere arquivos em source_path
- NUNCA inicie uma fase sem gate aprovado da fase anterior
- NUNCA migre um módulo sem spec com Status: APROVADO
- Se migration.config.json não existir, instrua o usuário a criá-lo
  a partir de migration.config.example.json

## Verificação de dependências (antes da Fase 1)
Execute e registre: `php -v`, `composer -V`, `vendor/bin/rector --version`,
`vendor/bin/phpstan --version`, `vendor/bin/phpunit --version`
Se alguma estiver ausente, informe o usuário antes de continuar.
```

---

### 13.2 `migration.config.example.json`

**O que é:** Template que o usuário copia e preenche para cada projeto cliente. Deve ter comentários inline explicando cada campo.

**Como criar:** Criar na raiz com todos os campos documentados via campo `_comment` adjacente (JSON não suporta comentários nativos):

```json
{
  "_instructions": "Copie este arquivo para migration.config.json e preencha os campos",
  "project": {
    "name": "Nome do Projeto do Cliente",
    "source_path": "/caminho/absoluto/para/o/projeto/legado",
    "php_version_from": "7.2",
    "_php_version_from_options": ["5.6", "7.0", "7.2", "7.4"],
    "php_version_to": "8.4",
    "_php_version_to_options": ["8.0", "8.1", "8.2", "8.3", "8.4"]
  },
  "audit": {
    "ignore_paths": ["vendor/", "node_modules/", "backup/"],
    "report_output": "./reports/audit-report.md",
    "max_file_lines_threshold": 500
  },
  "spec": {
    "output_dir": "./specs/",
    "template": "./templates/module.spec.md"
  },
  "github": {
    "repo": "organizacao/nome-do-repositorio",
    "create_issues": true,
    "base_branch": "main"
  },
  "tools": {
    "rector": true,
    "phpstan": true,
    "php_cs_fixer": true,
    "phpunit": true,
    "php_compatinfo": false
  }
}
```

**Regra:** O arquivo `migration.config.json` (preenchido) deve estar no `.gitignore` da ferramenta para não vazar dados de clientes. O `.example.json` é o único que vai para o repositório público.

---

### 13.3 `agents/phase-1-auditor.md`

**O que é:** O prompt completo do subagente de auditoria. Lido pelo orquestrador e passado como instrução para o subagente.

**Como criar:** Estruturar em seções: Contexto, Ferramentas disponíveis, Tarefa passo a passo, Template de output, Restrições.

**Conteúdo obrigatório:**
- Instrução para ler `migration.config.json` antes de qualquer ação
- Instrução para carregar o arquivo de rules correspondente
- Lista numerada dos 7 passos de execução (inventário → anti-patterns → dependências → código morto → ferramentas estáticas → relatório → issue)
- Referência ao `templates/audit-report.md` como formato de output
- Restrição explícita: "não altere nenhum arquivo em source_path"
- Instrução de fallback: se uma ferramenta não estiver instalada, registrar ausência e continuar

---

### 13.4 `agents/phase-2-specwriter.md`

**O que é:** O prompt do subagente de especificação (SDD).

**Como criar:** Deve incluir:
- Instrução para processar módulos na ordem de prioridade definida no `audit-report.md`
- Instrução para ler o código-fonte do módulo **antes** de escrever qualquer spec
- Referência ao `templates/module.spec.md` como formato obrigatório
- Instrução para salvar com `Status: RASCUNHO` e aguardar aprovação humana
- Instrução para abrir PR no GitHub após cada spec gerado
- Restrição: não iniciar o próximo módulo até o PR do anterior ser revisado (a menos que o usuário autorize em lote)

---

### 13.5 `agents/phase-3-migrator.md`

**O que é:** O prompt do subagente de implementação. Este prompt é instanciado pelo orquestrador uma vez por módulo.

**Como criar:** Deve incluir:
- Instrução explícita: "Sua fonte de verdade é o spec. Não leia o código legado diretamente."
- Instrução para verificar `Status: APROVADO` no spec antes de começar
- Sequência: ler spec → implementar → rodar rector → rodar php-cs-fixer → escrever testes → abrir PR
- Template de descrição do PR (o que mudou, decisões tomadas, divergências encontradas)
- Instrução de divergência: "Se o comportamento observado no legado divergir do spec, siga o spec e registre a divergência como comentário no PR"

---

### 13.6 `agents/phase-4-validator.md`

**O que é:** O prompt do subagente de validação.

**Como criar:** Deve incluir:
- Instrução para gerar testes a partir do spec, não do código migrado
- Sequência: phpstan → phpunit → testes de regressão → relatório
- Loop de correção autônomo com limite de 3 tentativas
- Critério de escalonamento: "após 3 tentativas, abra issue e aguarde revisão humana"
- Referência ao `templates/audit-report.md` para formato do test-report (adaptar seções)

---

### 13.7 `agents/phase-5-documenter.md`

**O que é:** O prompt do subagente de documentação e entrega.

**Como criar:** Deve incluir:
- Instrução para gerar CHANGELOG a partir dos títulos e descrições dos PRs mergeados
- Instrução para gerar `docs/client-report.md` usando `templates/client-report.md`
- Instrução para criar GitHub Release com tag semântica `v[to]-migration`
- Regra de linguagem para o client-report: "sem jargão técnico, foque em riscos eliminados e benefícios de negócio"

---

### 13.8 `templates/module.spec.md`

**O que é:** Template que o specwriter preenche para cada módulo.

**Seções obrigatórias:**

```markdown
# Spec: [caminho/arquivo.php]
Gerado em: [data] | Status: RASCUNHO | Aprovado em: —

## Versões
- PHP atual: [from]
- PHP-alvo: [to]

## O que esse módulo faz
[descrição em linguagem natural — 2 a 5 linhas]

## Contrato atual (legado)
**Input:** [parâmetros: $_POST, $_GET, argumentos de função, globals]
**Output:** [retorno, echo, redirect, side effects]
**Side effects:** [sessão, cookies, arquivos, banco]
**Dependências:** [globals, funções externas, conexões]

## Contrato esperado (após migração)
**Input:** [tipado, sem superglobals diretas]
**Output:** [tipado, sem side effects implícitos]
**Side effects:** [explícitos e documentados]
**Dependências:** [injetadas, não globais]

## Casos de borda
- [caso] → [comportamento esperado]

## O que NÃO muda
[comportamentos preservados intencionalmente, mesmo que não ideais]

## Decisões técnicas
[escolhas feitas e por que]

## Aprovação
- [ ] Revisado por: [nome]
- [ ] Data de aprovação:
- [ ] Status: RASCUNHO → APROVADO
```

---

### 13.9 `rules/php72-to-84.md`

**O que é:** Arquivo de regras para o par de versões de teste deste PRD (7.2 → 8.4). É o arquivo de regras mais abrangente do conjunto atual, pois cobre 3 major versions.

**Como criar:** Seguir a estrutura definida na seção 12, com foco especial nas mudanças de comportamento silenciosas — elas são as mais perigosas porque não geram erro e só manifestam como bug em produção.

**Seções obrigatórias:**
1. Funções removidas entre 7.2 e 8.0
2. Funções removidas entre 8.0 e 8.4
3. Funções depreciadas (geram warnings)
4. Mudanças de comportamento silenciosas (crítico)
5. Mudanças de tipagem e strict mode
6. Mudanças no sistema de errors (E_NOTICE → TypeError)
7. Novidades disponíveis em 8.0, 8.1, 8.2, 8.3, 8.4
8. Recomendações de segurança aplicáveis durante a migração

---

### 13.10 `rector/rector-php84.php`

**O que é:** Config do Rector para a versão-alvo 8.4. Define quais transformações automáticas aplicar.

**Como criar:**

```php
<?php

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;

return RectorConfig::configure()
    ->withPaths([
        // source_path será injetado pelo agente via --paths CLI arg
    ])
    ->withSets([
        LevelSetList::UP_TO_PHP_84,
        SetList::CODE_QUALITY,
        SetList::DEAD_CODE,
        SetList::TYPE_DECLARATION,
    ])
    ->withSkip([
        // padrões que o agente não deve alterar automaticamente
        // (serão tratados manualmente pelos subagentes)
    ]);
```

**Regra:** O Rector só deve rodar transformações seguras e reversíveis. Transformações que alteram comportamento (ex: remover `@` de supressão de erros) devem estar no `withSkip` e ser tratadas manualmente pelo subagente de implementação.

---

## 14. Casos de uso

### UC-01 — Migração completa de projeto de cliente

**Ator:** Desenvolvedor  
**Pré-condição:** Projeto PHP 7.2 em pasta local, repositório GitHub criado  
**Fluxo:**
1. Clona `php-migration-tool`, configura `migration.config.json`
2. Abre no Claude Code, executa "fase 1"
3. Revisa `audit-report.md`, define escopo de 4 módulos
4. Executa "fase 2", revisa e aprova specs via PR
5. Executa "fase 3", revisa e aprova PRs de implementação
6. Executa "fase 4", valida test-report
7. Executa "fase 5", entrega release e client-report ao cliente

**Pós-condição:** Projeto migrado para PHP 8.4, com rastreabilidade completa e documentação para o cliente.

---

### UC-02 — Reuso em novo projeto

**Ator:** Desenvolvedor  
**Pré-condição:** `php-migration-tool` já clonado de projetos anteriores  
**Fluxo:**
1. Cria novo `migration.config.json` para o novo projeto
2. Executa normalmente a partir da Fase 1

**Nenhum arquivo da ferramenta é modificado entre projetos.** Toda parametrização está no config.

---

### UC-03 — Auditoria sem migração

**Ator:** Desenvolvedor avaliando o escopo antes de fechar proposta com cliente  
**Fluxo:**
1. Configura `migration.config.json` com `source_path` do projeto
2. Executa apenas "fase 1"
3. Usa o `audit-report.md` como base para proposta comercial

---

## 15. Critérios de aceite

| ID | Critério | Como verificar |
|----|----------|----------------|
| CA-01 | Ferramenta inicia e lê config corretamente | Abrir no Claude Code e digitar "iniciar" |
| CA-02 | Fase 1 detecta `mysql_*` e funções removidas | Testar com projeto contendo `mysql_connect()` |
| CA-03 | Fase 1 carrega regras do arquivo correto | Verificar que o agente menciona `rules/php72-to-84.md` |
| CA-04 | Fase 2 não avança sem spec aprovado | Tentar iniciar Fase 3 com spec em RASCUNHO |
| CA-05 | Fase 3 não lê o código legado diretamente | Revisar o PR — ele deve citar o spec, não o arquivo original |
| CA-06 | source_path permanece inalterado | Diff do diretório antes e depois da execução completa |
| CA-07 | Dois projetos diferentes produzem relatórios independentes | Executar com dois configs diferentes |
| CA-08 | Fase 4 gera testes a partir do spec | Verificar que os testes cobrem os casos de borda do spec |

---

## 16. Fora de escopo

- Migração de projetos com framework (Laravel, Symfony, CodeIgniter) — cada framework tem suas próprias ferramentas de atualização
- Migração de banco de dados (schema, stored procedures)
- Migração de JavaScript/frontend
- Suporte a PHP abaixo de 5.6
- Execução em ambiente Windows (suporte apenas Linux/macOS)
- Interface gráfica (web ou desktop) — a ferramenta é CLI only

---

## 17. Roadmap

### v1.0 — MVP (este PRD)
- Suporte a projetos locais via caminho absoluto
- Pares de versão: 5.6, 7.0, 7.2, 7.4 → 8.0 a 8.4
- Execução via Claude Code
- 5 fases com gates humanos
- Regra de teste: PHP 7.2 → 8.4

### v1.1
- `rector/` com configs refinadas por par de versão
- Suporte a `php_compatinfo` no pipeline de auditoria
- Detecção automática da versão PHP atual (sem precisar declarar no config)

### v2.0
- GitHub Action para rodar a ferramenta em CI/CD
- Suporte a projetos com Composer (além de legacy puro)
- Dashboard de progresso da migração em Markdown

---

*PRD gerado para o projeto php-migration-tool — workflow de migração PHP com IA usando MCP, subagentes e Spec-Driven Development.*
