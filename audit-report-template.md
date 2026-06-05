# Relatório de auditoria — [project.name]

| | |
|---|---|
| **Data** | YYYY-MM-DD |
| **Versão PHP atual** | [php_version_from] |
| **Versão-alvo** | [php_version_to] |
| **Caminho auditado** | [source_path] |
| **Ferramenta** | php-migration-tool v1.0 |
| **Regras aplicadas** | rules/php[from]-to-[to].md |
| **Distância de versão** | [N major versions] — Risco: [Alto / Médio / Baixo] |

> **Risco Alto** = 2+ major versions de distância ou funções de segurança críticas afetadas  
> **Risco Médio** = 1 major version, sem problemas de segurança críticos  
> **Risco Baixo** = minor versions apenas

---

## Sumário executivo

| Métrica | Valor |
|---------|-------|
| Total de arquivos PHP | N |
| Arquivos com problemas críticos (Alta) | N |
| Arquivos com problemas médios (Média) | N |
| Arquivos sem problemas detectados | N |
| Arquivos candidatos a Rector (auto-apply seguro) | N |
| Ocorrências de funções removidas/depreciadas | N |
| Dependências não gerenciadas pelo Composer | N |
| Arquivos candidatos a código morto | N |
| Funções candidatas a código morto | N |

---

## Escala de severidade

| Severidade | Critério |
|------------|----------|
| **Alta** | Quebra imediata na versão-alvo ou falha de segurança ativa |
| **Média** | Depreciado — funciona mas gera E_DEPRECATED |
| **Baixa** | Code smell — sem impacto funcional imediato |

---

## Problemas críticos — Alta severidade

> Estes itens devem ser resolvidos antes de subir para produção com PHP [to].

| Arquivo | Linha | Problema | Categoria | Ação necessária |
|---------|-------|----------|-----------|-----------------|
| [arquivo] | [linha] | [descrição] | [Segurança / Compatibilidade] | [ação] |

---

## Problemas médios — depreciações

| Arquivo | Ocorrências | Tipo | Substituto |
|---------|-------------|------|-----------|
| [arquivo] | N | [função depreciada] | [substituto] |

---

## Problemas baixos — code smells

| Arquivo | Problema | Observação |
|---------|----------|------------|
| [arquivo] | [problema] | [observação] |

---

## Dependências não gerenciadas pelo Composer

| Nome detectado | Localização | Versão detectada | Equivalente via Composer |
|----------------|-------------|------------------|--------------------------|
| [nome] | [pasta] | [versão] | [pacote/versao] |

---

## Código morto candidato

### Arquivos sem referências

| Arquivo | Motivo | Recomendação |
|---------|--------|-------------|
| [arquivo] | Sem include/require encontrado | Avaliar exclusão ou preservar como backup |

### Funções sem chamadas

| Função | Arquivo | Motivo | Recomendação |
|--------|---------|--------|-------------|
| [função] | [arquivo] | 0 chamadas encontradas | Avaliar exclusão |

> Código morto é uma estimativa. Pode haver chamadas dinâmicas não detectadas.
> Confirme com o cliente antes de descartar.

---

## Output — php -l (syntax check)

```
[output do comando ou "Nenhum erro de sintaxe encontrado em N arquivos"]
```

---

## Output — Rector dry-run

```
[N] files would be changed

Top transformações identificadas:
1. [TransformationName] — N arquivos
2. [TransformationName] — N arquivos
3. [TransformationName] — N arquivos
```

*Rector pode ser aplicado com segurança nos [N] arquivos acima antes da Fase 2.*

---

## Output — PHPStan nível 0

```
[N] errors

[primeiros 10 erros listados]
```

---

## Recomendação de escopo para a Fase 2

### Migrar primeiro — alto impacto, alto risco

Módulos com problemas de segurança críticos ou funções removidas na versão-alvo.

1. `[modulo/arquivo.php]` — [motivo]
2. `[modulo/arquivo.php]` — [motivo]

### Migrar em seguida — alto uso, risco moderado

3. `[modulo/arquivo.php]` — [motivo]
4. `[modulo/arquivo.php]` — [motivo]

### Migrar por último ou avaliar descarte

5. `[modulo/arquivo.php]` — [motivo: baixo uso / código morto candidato]

### Candidatos para Rector auto-apply (antes da Fase 2)

[N] arquivos sem problemas críticos podem receber `rector --auto-apply` com segurança,
reduzindo o trabalho manual das fases seguintes.

---

## Decisões necessárias antes da Fase 2

> Responda estas perguntas no gate de aprovação desta fase.

1. **Escopo:** Os módulos listados acima refletem o escopo correto da migração?
   Há módulos a excluir ou adicionar?

2. **Dependências:** As libs copiadas manualmente serão substituídas por pacotes Composer
   ou mantidas? (impacta os specs da Fase 2)

3. **Rector auto-apply:** Autoriza executar Rector nos [N] arquivos seguros
   antes de iniciar a Fase 2? Isso reduz trabalho manual mas deve ser feito em branch separada.

4. **Segurança imediata:** Os problemas de segurança (SQL injection, hash de senha)
   serão tratados nesta migração de versão ou em uma sprint separada?

5. **Código morto:** Os [N] arquivos candidatos a código morto devem ser confirmados
   com o cliente antes de serem descartados do escopo?
