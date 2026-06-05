# Regras de compatibilidade: PHP 7.2 → PHP 8.4

Este arquivo é lido pelos agentes de auditoria (Fase 1) e implementação (Fase 3).
Cobre todas as quebras, depreciações e novidades entre PHP 7.2 e PHP 8.4.

> **Regra de teste do PRD php-migration-tool v1.0**

---

## 1. Funções e recursos removidos (quebra imediata)

Qualquer ocorrência = **Alta severidade**. O código não executa na versão-alvo.

### Removidos no PHP 8.0

| Função / Recurso | Substituto recomendado |
|------------------|------------------------|
| `create_function(string, string)` | Closure anônima `function() {}` ou arrow function `fn()` |
| `each(array)` | `foreach` com `key => value` |
| `__autoload(string)` | `spl_autoload_register(callable)` |
| `get_magic_quotes_gpc()` | Remover — sempre retornava `false` desde PHP 5.4 |
| `get_magic_quotes_runtime()` | Remover — sempre retornava `false` |
| `hebrevc(string)` | Implementação manual ou remoção |
| `hebrev(string)` | Implementação manual ou remoção |
| `money_format(string, float)` | `NumberFormatter` (extensão `intl`) |
| `ezmlm_hash(string)` | Remoção — função de nicho sem substituto direto |
| `restore_include_path()` | `ini_restore('include_path')` |
| `image2wbmp()` | `imagewbmp()` |
| `png2wbmp()` | `imagewbmp()` + `imagecreatefrompng()` |
| `jpeg2wbmp()` | `imagewbmp()` + `imagecreatefromjpeg()` |
| Extensão `imap` (bundled) | Instalar via PECL separadamente |
| `SplFileInfo::getPath()` — comportamento | Verificar retorno — mudou para path real |

### Removidos no PHP 8.1

| Função / Recurso | Substituto recomendado |
|------------------|------------------------|
| Passar `null` para parâmetros não-nullable de funções internas | Passar o tipo correto ou usar `??` para fornecer default |
| `mhash()` e constantes `MHASH_*` | `hash()` com algoritmo equivalente |
| Filtro `FILTER_SANITIZE_STRING` | `htmlspecialchars()` ou sanitização manual |
| Filtro `FILTER_SANITIZE_STRIPPED` | `htmlspecialchars()` |
| `mysqli::init()` estático | `new mysqli()` diretamente |
| `mysqli_driver::$driver_version` | Sem substituto — remover |
| `mysqli_driver::$client_info` | `mysqli_get_client_info()` |
| Acesso a variáveis `$GLOBALS` por referência | Restruturar código para evitar |
| Funções de string retornando `false` em falha | Tratar exceções — agora lançam `ValueError` |

### Removidos no PHP 8.2

| Função / Recurso | Substituto recomendado |
|------------------|------------------------|
| `utf8_encode()` | `mb_convert_encoding($str, 'UTF-8', 'ISO-8859-1')` |
| `utf8_decode()` | `mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8')` |
| `odbc_result_all()` | Iteração manual com `odbc_fetch_array()` |
| Propriedades dinâmicas em classes não marcadas | Adicionar `#[\AllowDynamicProperties]` ou declarar explicitamente |

### Removidos no PHP 8.3 e 8.4

| Função / Recurso | Substituto recomendado |
|------------------|------------------------|
| `ReflectionProperty::setValue()` sem objeto em propriedades não-estáticas | Passar instância do objeto |
| `mt_rand()` sem seed | Continua funcionando, mas `random_int()` é preferível |
| Passagem implícita de `null` em novos parâmetros obrigatórios | Tornar explícito |

---

## 2. Funções depreciadas (geram E_DEPRECATED — funcionam, mas devem ser corrigidas)

**Média severidade** — não quebram imediatamente, mas quebrarão em versões futuras.

### Depreciadas no PHP 8.0

| Função / Padrão | Substituto |
|-----------------|------------|
| `strpos()`, `stripos()`, `strrpos()` com needle não-string | Converter needle para string explicitamente |
| Passar parâmetros opcionais antes de obrigatórios | Reordenar a chamada |
| Conversion warnings em contexto impróprio | Usar cast explícito `(int)`, `(float)` |

### Depreciadas no PHP 8.1

| Função / Padrão | Substituto |
|-----------------|------------|
| Passar `true` para `$num_prefix` em `array_flip()` | Sem uso prático — remover |
| Funções de `mbstring` com encoding `null` implícito | Passar encoding explicitamente |
| Interfaces `Serializable` sem `__serialize`/`__unserialize` | Implementar os novos métodos |
| `ini_set('serialize_precision', ...)` | Usar `precision` |
| `$_SERVER['REQUEST_TIME_FLOAT']` como int | Tratar como float |
| Funções de data sem timezone explícito | Definir `date_default_timezone_set()` no bootstrap |

### Depreciadas no PHP 8.2

| Função / Padrão | Substituto |
|-----------------|------------|
| Criação de propriedades dinâmicas (sem declaração) | Declarar na classe ou usar `#[\AllowDynamicProperties]` |
| Chamar métodos estáticos em instâncias | Usar `ClassName::method()` |
| Constantes em interfaces usadas como constantes de classe | Declarar na classe que implementa |
| `${var}` syntax para interpolação de strings | Usar `{$var}` |
| `"${expr}"` syntax | Usar `"{$expr}"` |

### Depreciadas no PHP 8.3

| Função / Padrão | Substituto |
|-----------------|------------|
| Acesso a arrays negativos via string offset | Usar `substr()` |
| `ReflectionClass::getStaticProperties()` incluindo propriedades readonly | Filtrar manualmente |

---

## 3. Mudanças de comportamento silenciosas ⚠️

**As mais perigosas** — o código executa sem erro mas produz resultado diferente.
Alta severidade quando afeta fluxo de negócio; Média nos demais casos.

### PHP 8.0 — Comparações não-estritas (CRÍTICO)

O sistema de comparação foi completamente revisado no PHP 8.0.

| Expressão | PHP 7.x | PHP 8.0 |
|-----------|---------|---------|
| `0 == "foo"` | `true` | `false` |
| `0 == ""` | `true` | `false` |
| `0 == "0"` | `true` | `true` *(sem mudança)* |
| `0 == null` | `true` | `true` *(sem mudança)* |
| `"1" == "01"` | `true` | `true` *(sem mudança)* |
| `"10" == "1e1"` | `true` | `true` *(sem mudança)* |
| `100 == "1e2"` | `true` | `true` *(sem mudança)* |
| `"foo" == true` | `true` | `true` *(sem mudança)* |
| `"foo" == false` | `false` | `false` *(sem mudança)* |

**Impacto real:** autenticação com `if ($senha == $hash)` onde `$senha` é `0` ou string vazia pode ter comportamento alterado. **Auditar todo código de autenticação.**

### PHP 8.0 — Operador ternário encadeado (CRÍTICO)

```php
// PHP 7: válido (mas ambíguo)
$a = true ? 'a' : false ? 'b' : 'c';  // resulta em 'a'

// PHP 8.0: erro fatal
// Deprecated: Unparenthesized `a ? b : c ? d : e` is deprecated
```

Qualquer ternário encadeado sem parênteses → **Alta severidade**.

### PHP 8.0 — Supressão de erros com @

```php
// PHP 7: @ suprime E_WARNING, E_NOTICE, E_ERROR
@include 'arquivo.php';  // silencioso mesmo se falhar

// PHP 8.0: @ não suprime mais TypeError, ValueError, ArithmeticError
// Exceções não capturadas ainda propagam mesmo com @
```

### PHP 8.0 — Strings numéricas

```php
// PHP 7: string com espaços é "numeric string"
$a = " 1";
$b = "1 ";
var_dump($a == 1);  // true em PHP 7
var_dump($b == 1);  // false em PHP 8 (trailing space)
```

### PHP 8.0 — `match` é palavra reservada

```php
// Quebra imediata se existir:
$match = 'valor';           // variável chamada match
function match() {}         // função chamada match
class Match {}              // classe chamada match (case-insensitive)
```

Buscar por `$match`, `function match`, `class match` (case-insensitive) → **Alta severidade**.

### PHP 8.0 — Ordem de propriedades em `array_map` com múltiplos arrays

O comportamento de `array_map(null, $a, $b)` não mudou, mas a ordem de outros casos internos foi ajustada. Auditar usos complexos de `array_map`.

### PHP 8.1 — Tipos de retorno implícitos em funções internas

```php
// PHP 7: funções retornavam false em falha silenciosamente
$result = str_replace([], [], []);  // false em PHP 7
// PHP 8.1: pode lançar TypeError

// Padrão crítico — buscar:
if (str_replace(...) === false) { ... }
if (strpos(...) === false) { ... }  // este continua igual, mas verificar contexto
```

### PHP 8.1 — Enums: `enum` é palavra reservada

```php
// Quebra se existir:
class Enum {}          // Alta severidade
$enum = 'valor';       // variável — sem problema
define('ENUM', 1);     // constante — sem problema
```

### PHP 8.2 — `null` e `false` como tipos standalone

```php
// PHP 8.1: null e false apenas em union types
function foo(): int|null {}   // válido em 8.1
function bar(): null {}        // inválido em 8.1, válido em 8.2

// Impacto: sem quebra, mas oportunidade de tipar melhor
```

### PHP 8.2 — Propriedades dinâmicas deprecated (quebra no 9.0)

```php
class Produto {
    // Sem declaração de $nome
}
$p = new Produto();
$p->nome = 'Teste';  // Deprecated no 8.2, Fatal no 9.0
```

Buscar atribuições de propriedades que não estão declaradas na classe → **Alta severidade** (preparação para PHP 9).

---

## 4. Mudanças no sistema de erros e exceções

### PHP 8.0 — Erros fatais viram exceções

| Antes (PHP 7) | Depois (PHP 8.0) |
|---------------|-----------------|
| `E_ERROR` em muitos casos | `TypeError`, `ValueError`, `ArithmeticError` |
| Erro fatal sem captura possível | Capturável com `try/catch` |

```php
// PHP 7: fatal error (não capturável)
intdiv(1, 0);

// PHP 8.0: DivisionByZeroError (capturável)
try {
    intdiv(1, 0);
} catch (\DivisionByZeroError $e) {
    // tratável
}
```

**Ação:** Adicionar `try/catch` em operações críticas. Código que dependia de fatal errors para parar execução precisa ser revisado.

### PHP 8.0 — `TypeError` em parâmetros de funções internas

```php
// PHP 7: aviso e coerção silenciosa
strlen(null);   // retornava 0 com E_WARNING
array_chunk([], -1);  // aviso

// PHP 8.0: TypeError lançado
strlen(null);   // TypeError
```

---

## 5. Mudanças de tipagem e strict mode

### Tipagem estrita recomendada

Ao migrar, adicionar no topo de cada arquivo:
```php
<?php
declare(strict_types=1);
```

Com strict_types, chamadas de função com tipos errados lançam `TypeError` imediatamente — melhor do que coerção silenciosa.

### Union types (PHP 8.0)

```php
// Antes: sem como tipar múltiplos tipos
function processar($valor) { ... }

// Depois: explícito e seguro
function processar(int|string $valor): int|null { ... }
```

### Tipos de interseção (PHP 8.1)

```php
function processar(Iterator&Countable $colecao): void { ... }
```

### Propriedades readonly (PHP 8.1)

```php
class Usuario {
    public function __construct(
        public readonly int $id,
        public readonly string $nome,
    ) {}
}
```

### Enum (PHP 8.1)

```php
// Substitui padrões de constantes de classe
enum Status: string {
    case Ativo = 'ativo';
    case Inativo = 'inativo';
}
```

### Readonly classes (PHP 8.2)

```php
readonly class PontoGeografico {
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {}
}
```

### Property hooks (PHP 8.4)

```php
class Temperatura {
    public float $celsius {
        get => $this->celsius;
        set(float $value) {
            if ($value < -273.15) throw new \ValueError('Abaixo do zero absoluto');
            $this->celsius = $value;
        }
    }
}
```

---

## 6. Novidades disponíveis na versão-alvo para usar durante a migração

O subagente de implementação **deve** usar estes recursos onde aplicável.

### PHP 8.0
- **Named arguments:** `array_slice(array: $arr, offset: 0, length: 3)`
- **Match expression:** substituto tipado e sem fallthrough do `switch`
- **Nullsafe operator:** `$user?->getAddress()?->getCity()`
- **Constructor property promotion:** `public function __construct(public string $nome) {}`
- **`str_contains()`, `str_starts_with()`, `str_ends_with()`:** substituir `strpos() !== false`
- **`fdiv()`:** divisão que retorna `INF`/`NAN` em vez de erro

### PHP 8.1
- **Enums:** substituir constantes de classe e "magic strings"
- **Readonly properties:** garantir imutabilidade em Value Objects
- **Fibers:** para código assíncrono (uso avançado)
- **`array_is_list()`:** verificar se array é lista sequencial
- **`never` return type:** para funções que sempre lançam exceção ou fazem `exit`
- **Intersection types**

### PHP 8.2
- **Readonly classes**
- **`true`, `false`, `null` como tipos standalone**
- **DNF types:** `(A&B)|null`
- **`mysqli_execute_query()`:** prepared statement em uma linha

### PHP 8.3
- **Typed class constants:** `const string VERSAO = '1.0';`
- **`json_validate()`:** validar JSON sem decodificar
- **`#[\Override]` attribute:** documentar que método sobrescreve pai
- **`mb_str_split()`** melhorado

### PHP 8.4
- **Property hooks** (ver seção 5)
- **Asymmetric visibility:** `public private(set) string $nome`
- **`array_find()`, `array_find_key()`, `array_any()`, `array_all()`**
- **`new` sem parênteses:** `new Produto()->nome`
- **`#[\Deprecated]` attribute:** marcar código próprio como depreciado

---

## 7. Segurança — aplicar durante a migração

Independente de qual fase, o subagente de implementação deve aplicar estas correções sempre que encontrar os padrões:

### SQL Injection (CRÍTICO)

```php
// ❌ Padrão legado — injeção garantida
$sql = "SELECT * FROM usuarios WHERE id = " . $_GET['id'];
$result = mysql_query($sql);

// ✅ Correto — PDO com prepared statements
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute([':id' => (int) $_GET['id']]);
$result = $stmt->fetchAll();
```

### Hash de senhas (CRÍTICO)

```php
// ❌ md5 e sha1 são inseguros para senhas
$hash = md5($senha);
$hash = sha1($senha);

// ✅ password_hash com PASSWORD_BCRYPT ou PASSWORD_ARGON2ID
$hash = password_hash($senha, PASSWORD_ARGON2ID);
if (password_verify($senha, $hash)) { ... }
```

### XSS — Output sem escape

```php
// ❌ Echo direto de dados do usuário
echo $_GET['nome'];
echo '<div>' . $descricao . '</div>';

// ✅ htmlspecialchars obrigatório em output HTML
echo htmlspecialchars($_GET['nome'], ENT_QUOTES, 'UTF-8');
```

### extract() com superglobals

```php
// ❌ Injeta todas as variáveis do POST no escopo atual
extract($_POST);

// ✅ Acessar explicitamente
$nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
```

---

## 8. Checklist de auditoria para o agente (Fase 1)

Use esta lista para garantir cobertura completa na varredura:

- [ ] `mysql_*` → PDO (Alta)
- [ ] `ereg*`, `split()` → `preg_*` (Alta)
- [ ] `create_function` → closure (Alta)
- [ ] `each()` → `foreach` (Alta)
- [ ] `__autoload` → `spl_autoload_register` (Alta)
- [ ] `$_POST`/`$_GET` direto em SQL → prepared statements (Alta)
- [ ] `extract($_POST)` ou `extract($_GET)` (Alta)
- [ ] `eval()` com conteúdo dinâmico (Alta)
- [ ] `md5`/`sha1` para hash de senhas (Alta)
- [ ] `0 == "string"` em comparações (Alta)
- [ ] Operador ternário encadeado sem parênteses (Alta)
- [ ] Variáveis ou classes chamadas `match` ou `enum` (Alta)
- [ ] Propriedades dinâmicas não declaradas (Alta)
- [ ] `utf8_encode`/`utf8_decode` (Média — removido 8.2)
- [ ] `get_magic_quotes_*` (Média)
- [ ] `money_format` (Média)
- [ ] `@` suprimindo erros em conexões/queries (Média)
- [ ] `global $var` em funções (Baixa)
- [ ] `echo` direto de `$_GET`/`$_POST` sem escape (Alta — XSS)
- [ ] Arquivos acima de `max_file_lines_threshold` linhas (Baixa)
- [ ] Conexões de banco fora de arquivo central (Baixa)
