# Spec: [caminho/arquivo.php]

| | |
|---|---|
| **Gerado em** | YYYY-MM-DD |
| **Gerado por** | Subagente phase-2-specwriter |
| **Status** | RASCUNHO |
| **Aprovado em** | — |
| **Aprovado por** | — |
| **PHP atual** | [php_version_from] |
| **PHP-alvo** | [php_version_to] |

---

## O que esse módulo faz

<!-- Descrição em linguagem natural, sem jargão técnico. Máximo 5 linhas.
     Responda: o que esse código faz do ponto de vista do usuário/sistema? -->

---

## Contrato atual (legado)

> Descreva o que o código FAZ hoje — não o que deveria fazer.

**Inputs:**
<!-- Liste todas as entradas:
     - $_POST['campo'] → tipo detectado → usado para quê
     - $_GET['param'] → tipo detectado → usado para quê
     - $_SESSION['chave'] → lida ou escrita
     - Argumentos de função (se for função/método)
     - Variáveis globais lidas ($conn, $config, etc.) -->

**Outputs:**
<!-- Liste todos os outputs:
     - echo / print → o que é impresso e em qual condição
     - return → tipo e valor
     - header() → qual redirect ou content-type
     - exit / die → em qual condição -->

**Side effects:**
<!-- Tudo que o módulo faz além de retornar um valor:
     - Escrita no banco (INSERT, UPDATE, DELETE) → qual tabela, qual condição
     - Leitura do banco → qual query, qual tabela
     - $_SESSION escritas → qual chave, qual valor
     - $_COOKIE escritas
     - Escrita em arquivo
     - Envio de e-mail
     - Chamada a API externa -->

**Dependências:**
<!-- O que esse módulo precisa que exista para funcionar:
     - Arquivo de conexão incluído
     - Funções de outros arquivos
     - Variáveis globais ($conn, $db, $config)
     - Extensões PHP requeridas implicitamente -->

---

## Contrato esperado (após migração)

> O que o código DEVE fazer após a migração. Sem superglobals diretas,
> sem side effects implícitos, com tipos explícitos.

**Inputs:**
<!-- Tipados e explícitos.
     Exemplo: array $dados ['usuario' => string, 'senha' => string]
     Sem $_POST, $_GET diretos — quem chama passa os dados sanitizados -->

**Outputs:**
<!-- Tipado e previsível.
     Exemplo: AuthResult { success: bool, userId: ?int, message: string }
     Sem echo, sem redirect — quem chama decide o que fazer com o resultado -->

**Side effects:**
<!-- Apenas os explícitos e documentados.
     Efeitos implícitos (ex: escrever na sessão dentro do módulo) devem ser
     movidos para quem chama, a não ser que haja razão explícita para manter. -->

**Dependências:**
<!-- Injetadas, não globais.
     Exemplo: PDO injetado via construtor, não $conn global -->

---

## Casos de borda

<!-- Liste apenas os casos de borda que estão EXPLÍCITOS no código legado
     (condições, validações, verificações de null/empty/false).
     Não invente — documente o que está no código.
     Formato: condição → comportamento esperado -->

- [condição] → [comportamento]
- [condição] → [comportamento]

---

## O que NÃO muda

<!-- Comportamentos preservados intencionalmente após a migração,
     mesmo que não sejam ideais. Inclua a justificativa.

     Exemplos válidos:
     - "Mensagem de erro genérica em login inválido — preservada por segurança (não distingue usuário/senha)"
     - "Hash md5 das senhas existentes — preservado para não invalidar contas ativas (migração de hash separada)"
     - "Formato de output XML — preservado pois sistema legado B consome esse endpoint" -->

- [comportamento] — [justificativa]

---

## Decisões técnicas

<!-- Escolhas de design feitas para esta migração.
     Documente o "por quê", não só o "o quê".

     Exemplos:
     - "Removemos o redirect de dentro do módulo para separar responsabilidades — quem chama redireciona"
     - "Convertemos para PDO com prepared statements — elimina SQL injection documentado na auditoria"
     - "Adicionamos readonly ao DTO de retorno — imutabilidade garante que o caller não modifica o resultado" -->

- [decisão] — [justificativa]

---

## Complexidade estimada

<!-- Avaliação do subagente para orientar o esforço de implementação -->

| Dimensão | Avaliação |
|----------|-----------|
| Linhas de código legado | N |
| Número de dependências | N |
| Casos de borda | N |
| Anti-patterns críticos | N |
| **Complexidade geral** | Baixa / Média / Alta |

---

## Aprovação

```
[ ] Revisado por: ________________
[ ] Data: ________________
[ ] Observações: ________________

Status: RASCUNHO → APROVADO
```

> Para aprovar: altere `Status: RASCUNHO` para `Status: APROVADO` no cabeçalho
> deste arquivo, preencha os campos acima e faça merge do PR.
> A Fase 3 não inicia para este módulo sem Status: APROVADO.
