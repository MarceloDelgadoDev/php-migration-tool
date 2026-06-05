# Relatório de migração — [project.name]

**Data de entrega:** YYYY-MM-DD  
**Preparado por:** [seu nome / empresa]

---

## O que foi feito

O sistema foi atualizado para a versão mais recente do PHP,
garantindo compatibilidade, segurança e suporte de longo prazo.

| | Antes | Depois |
|---|---|---|
| **Versão do PHP** | [from] | [to] |
| **Suporte oficial** | Encerrado em [data] | Até [data] |
| **Módulos atualizados** | — | N módulos |

---

## Riscos eliminados

### Segurança
<!-- Liste os problemas de segurança corrigidos em linguagem não técnica -->

- **Vulnerabilidade de acesso ao banco de dados** — o sistema possuía [N] pontos
  onde um usuário mal-intencionado poderia manipular consultas ao banco de dados.
  Todos foram corrigidos.

- **Armazenamento de senhas inadequado** — as senhas eram armazenadas de forma
  insegura. Corrigido para o padrão atual de segurança.

- **Exposição de dados no navegador** — [N] pontos onde dados do sistema eram
  exibidos sem proteção adequada. Corrigidos.

### Compatibilidade
- Funções PHP descontinuadas removidas: N ocorrências
- Bibliotecas desatualizadas atualizadas: N

---

## O que não mudou

- O comportamento do sistema para o usuário final permanece idêntico
- Nenhuma funcionalidade foi removida
- O banco de dados não foi alterado
- Integrações com sistemas externos foram preservadas

---

## Rastreabilidade

Todo o processo de migração foi documentado e está disponível para auditoria:

- **Relatório de auditoria inicial:** identifica todos os problemas encontrados antes da migração
- **Especificações de cada módulo:** documenta o comportamento esperado, aprovado antes de qualquer alteração
- **Histórico de alterações:** cada mudança foi registrada separadamente com justificativa
- **Testes automatizados:** [N] testes foram adicionados para garantir que o comportamento se mantém correto

---

## Próximos passos recomendados

1. **Validação em ambiente de homologação** — recomendamos um período de testes
   em ambiente controlado antes de subir para produção

2. **Atualização do servidor** — confirmar que o servidor de produção suporta PHP [to]

3. **Monitoramento inicial** — monitorar os primeiros dias em produção para
   identificar qualquer comportamento inesperado

---

*Migração realizada com php-migration-tool — processo baseado em IA com revisão humana em cada etapa.*
