# Fase 1 — Auditoria Automatizada

> Parte do workflow [legacy-php-migration](./legacy-php-migration-workflow.md).
> Antes de mexer em uma linha de código, você precisa saber exatamente o que tem.

---

## Objetivo

Produzir um mapa completo e auditável do estado atual do projeto legado: versões incompatíveis, anti-patterns de segurança, dependências ocultas e código morto. Nenhuma alteração é feita nessa fase — só leitura e análise.

---

## Agente

**Subagente de auditoria estática**

Roda de forma autônoma com acesso ao filesystem e shell. Ao final, abre uma issue no GitHub com o relatório completo para gate de revisão humana.

---

## MCPs utilizados

### MCP Filesystem
O MCP mais crítico da fase. Permite ao subagente percorrer toda a árvore de arquivos sem que você precise copiar nada manualmente no contexto.

Operações usadas:
- `list_directory` recursivo — inventário completo da estrutura
- `read_file` — leitura de cada `.php` para análise
- `write_file` — geração do `audit-report.md` ao final

### MCP Shell
Executa as ferramentas de análise estática durante a auditoria. Os outputs entram no relatório como evidências concretas, não apenas observações do agente.

Comandos executados:
```bash
# Syntax check em todos os arquivos
find . -name "*.php" -exec php -l {} \;

# Rector em modo preview (sem alterar nada)
vendor/bin/rector process --dry-run

# PHPStan nível 0 (erros que quebram em runtime)
vendor/bin/phpstan analyse src/ --level=0

# PHP_CompatInfo (versão mínima por arquivo)
phpcompatinfo analyser:run --source src/
```

### MCP GitHub *(opcional, recomendado)*
Cria a issue com o relatório de auditoria diretamente no repositório. Torna o artefato rastreável — você consegue linkar a issue nas decisões das fases seguintes e clientes podem acompanhar.

Se o projeto ainda não tem repositório remoto, pule esse MCP e trabalhe só com Filesystem.

---

## O que o subagente faz, passo a passo

### 1. Inventário inicial

Percorre toda a árvore e produz um mapa: quantidade de arquivos `.php`, estrutura de diretórios, presença ou ausência de `composer.json` (já é informação relevante), e tamanho aproximado do projeto.

### 2. Detecção de versão mínima por arquivo

Analisa cada arquivo e infere qual versão mínima do PHP ele exige. Combinado com o output do PHP_CompatInfo, o resultado é uma tabela por arquivo. Você pode descobrir que 80% do código roda em PHP 7.4, mas um único arquivo usa uma função removida no 8.0 e bloqueia a atualização inteira.

### 3. Caça de anti-patterns críticos

Varre o código procurando padrões que precisam de reescrita manual — não são só depreciações, são problemas que o Rector não resolve sozinho:

**Segurança:**
- `$_GET` / `$_POST` usados diretamente em queries SQL (injeção)
- `extract($_POST)` e `extract($_GET)` (injeção de variáveis no escopo)
- `eval()` com conteúdo dinâmico
- `call_user_func` com strings não validadas
- Supressão de erros com `@` em fluxos críticos

**Compatibilidade PHP 8.x:**
- `mysql_*` — removido no PHP 7
- `ereg_*` — removido no PHP 7
- `magic_quotes_gpc` tratado como ativo
- `register_globals` implícito no código
- `short_open_tag` (`<?` sem `php`)
- Passagem de parâmetros por referência em funções built-in

**Code quality:**
- Funções com mais de 200 linhas (candidatas a quebra)
- Arquivos com mais de 500 linhas (sem separação de responsabilidades)
- `global $var` em funções (acoplamento oculto)
- Conexões de banco espalhadas fora de um ponto central

### 4. Mapa de dependências

Identifica tudo que o projeto puxa de fora:

- Libs copiadas manualmente (aquele `phpmailer` de 2012 na pasta `includes/`)
- Arquivos incluídos com caminhos relativos frágeis (`include '../../../config.php'`)
- Integrações com APIs externas feitas via `curl` sem abstração
- Conexões de banco em múltiplos arquivos em vez de centralizadas
- Dependências de extensões PHP que podem não estar disponíveis no ambiente-alvo

### 5. Detecção de código morto

Cruza definições de funções com chamadas encontradas no código. Funções definidas mas nunca chamadas, arquivos incluídos mas sem referências, variáveis globais declaradas mas não usadas. Isso reduz o escopo da migração — você não migra o que não está em uso.

### 6. Execução das ferramentas estáticas

Via MCP Shell, roda as ferramentas e captura os outputs:

- `php -l` em todos os arquivos → syntax errors imediatos
- `rector process --dry-run` → quantas mudanças automáticas são possíveis
- `phpstan analyse --level=0` → erros que quebrariam em runtime
- `phpcompatinfo` → versão mínima por arquivo

Os outputs são resumidos no relatório, não colados brutos.

### 7. Geração do relatório

Consolida tudo em `reports/audit-report.md` com sumário executivo, tabelas de problemas por severidade e seções por módulo. Em seguida, abre uma issue no GitHub (via MCP GitHub) para o gate de revisão humana.

---

## Prompt do subagente

```
Você é um subagente de auditoria de código PHP legado.

## Contexto
Projeto PHP legado sem framework.
Versão PHP atual: [detectar automaticamente via php -v ou composer.json]
Versão-alvo da migração: PHP 8.3

## Ferramentas disponíveis
- MCP Filesystem: leitura recursiva do projeto em [CAMINHO_DO_PROJETO]
- MCP Shell: execução de php -l, rector, phpstan, phpcompatinfo
- MCP GitHub: criação de issue no repositório [REPO]

## Tarefa
Execute as seguintes etapas em ordem:

1. Liste todos os arquivos .php do projeto com list_directory recursivo
2. Execute php -l em cada arquivo e registre erros de sintaxe
3. Execute rector process --dry-run e capture o sumário
4. Execute phpstan analyse --level=0 e capture os erros
5. Leia os 20 arquivos com mais linhas e identifique anti-patterns manualmente
6. Para cada arquivo crítico encontrado, registre: caminho, linha, problema, severidade
7. Identifique libs copiadas manualmente (pastas sem composer.json próprio)
8. Identifique funções/arquivos sem referências no codebase (código morto)
9. Gere o arquivo reports/audit-report.md seguindo o template abaixo
10. Abra uma issue no GitHub com o título "Auditoria Fase 1 — [data]" e o conteúdo do relatório

## Template do relatório
[ver seção "Artefato produzido" abaixo]

## Restrições
- Não altere nenhum arquivo do projeto durante a auditoria
- Em caso de erro ao ler um arquivo, registre o erro e continue
- Se uma ferramenta não estiver instalada, registre a ausência e pule a etapa
- Ao final, liste o que foi executado e o que foi pulado
```

---

## Artefato produzido: `reports/audit-report.md`

```markdown
# Relatório de auditoria — [nome do projeto]

**Data:** YYYY-MM-DD
**Versão PHP detectada:** X.X
**Versão-alvo:** 8.3
**Executado por:** Subagente de auditoria (Claude)

---

## Sumário executivo

| Métrica | Valor |
|---------|-------|
| Total de arquivos PHP | 247 |
| Arquivos com problemas críticos (Alta) | 18 |
| Arquivos com problemas médios | 41 |
| Arquivos seguros para Rector (auto-apply) | 163 |
| Ocorrências de funções removidas/depreciadas | 43 |
| Dependências não gerenciadas pelo Composer | 7 |
| Código morto estimado | ~15% dos arquivos |

---

## Escala de severidade

| Severidade | Critério |
|------------|----------|
| Alta | Quebra em PHP 8.x ou falha de segurança ativa |
| Média | Depreciado, funciona mas gera warnings |
| Baixa | Code smell, sem impacto funcional imediato |

---

## Problemas críticos — Alta severidade

| Arquivo | Linha | Problema | Impacto |
|---------|-------|----------|---------|
| auth/login.php | 34 | `mysql_connect()` removido no PHP 7 | Quebra imediata |
| produtos/busca.php | 89 | `$_GET` direto em query SQL | SQL Injection |
| pedidos/salvar.php | 12 | `extract($_POST)` sem sanitização | Injeção de escopo |
| ... | ... | ... | ... |

---

## Problemas médios — depreciações

| Arquivo | Ocorrências | Tipo |
|---------|-------------|------|
| utils/string.php | 8 | `ereg_*` (removido PHP 7) |
| relatorios/pdf.php | 3 | `split()` (removido PHP 7) |
| ... | ... | ... |

---

## Dependências não gerenciadas

| Lib | Localização | Versão detectada | Equivalente moderno |
|-----|-------------|------------------|---------------------|
| PHPMailer | includes/mailer/ | ~5.2 (2014) | `phpmailer/phpmailer ^6` |
| FPDF | includes/fpdf/ | 1.8 | `setasign/fpdf` via Composer |
| ... | ... | ... | ... |

---

## Código morto identificado

- `includes/relatorio_old.php` — sem referências no codebase
- `funcoes_backup.php` — 12 funções definidas, 0 chamadas encontradas
- `admin/import_v1.php` — último `include` encontrado em arquivo deletado
- ...

---

## Output — Rector dry-run

```
163 files would be changed
Top transformations:
  - TypedPropertyRector (89 files)
  - ArrowFunctionRector (54 files)
  - StrContainsRector (41 files)
  - NullCoalescingOperatorRector (38 files)
  - ReadOnlyPropertyRector (12 files)
```

---

## Output — PHPStan nível 0

```
 ------ -------------------------------------------------------
  Line   auth/login.php
 ------ -------------------------------------------------------
  34     Call to undefined function mysql_connect()
  67     Variable $user might not be defined
 ------ -------------------------------------------------------
 [ERROR] Found 31 errors in 7 files
```

---

## Recomendação de escopo para Fase 2

### Migrar primeiro — alto impacto, alto risco
1. `auth/` — autenticação comprometida, SQL injection presente
2. `db/` — conexões legadas, ponto central de risco

### Migrar em seguida — alto uso, médio risco
3. `produtos/`
4. `pedidos/`

### Migrar por último ou avaliar descarte
5. `relatorios/` — possível código morto, avaliar uso real
6. `includes/legacy/` — verificar se ainda é referenciado

### Candidatos para Rector auto-apply (antes da Fase 2)
163 arquivos sem problemas críticos podem receber Rector com `--auto-apply`
antes da especificação, reduzindo o trabalho manual nas fases seguintes.
```

---

## Gate de revisão humana

Com o relatório em mãos, o gate não é "aprovado/rejeitado" — é uma decisão de escopo. Você define:

**O que decidir antes de avançar para a Fase 2:**

- Quais módulos entram na migração e quais são descartados (código morto)
- Ordem de prioridade para os subagentes da Fase 3
- Dependências que precisam de decisão antes do spec (ex: "vamos substituir o PHPMailer copiado ou manter?")
- Se o Rector pode rodar com `--auto-apply` nos arquivos seguros antes da Fase 2, reduzindo o trabalho manual
- Se existem problemas de segurança (SQL injection, `extract($_POST)`) que precisam de hotfix imediato, antes mesmo da migração de versão

**Essas decisões alimentam diretamente o `migration-spec.md` da Fase 2** — o subagente de spec não começa do zero, ele começa com o mapa de riscos já traçado.

---

## Ferramentas necessárias

```bash
# Instalar ferramentas de análise (se ainda não estiverem no projeto)
composer require --dev rector/rector
composer require --dev phpstan/phpstan
composer require --dev friendsofphp/php-cs-fixer

# PHP_CompatInfo (global)
composer global require bartlett/php-compat-info
```

---

## Próxima fase

→ [Fase 2 — Spec-Driven Development](./fase-2-spec-driven-development.md)
