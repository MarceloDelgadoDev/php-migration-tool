<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;
use Rector\Php80\Rector\Class_\AnnotationToAttributeRector;
use Rector\Php80\Rector\FuncCall\ClassOnObjectRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;

return RectorConfig::configure()
    /*
     * source_path é injetado via argumento CLI pelo agente:
     *   vendor/bin/rector process /caminho/do/modulo --config rector/rector-php84.php
     *
     * Não defina paths aqui — o agente passa o arquivo específico por vez,
     * garantindo controle granular sobre o que é transformado.
     */

    ->withSets([
        /*
         * Transformações de compatibilidade até PHP 8.4.
         * Inclui todas as versões intermediárias: 8.0, 8.1, 8.2, 8.3, 8.4.
         * Apenas transformações seguras — sem mudanças de comportamento.
         */
        LevelSetList::UP_TO_PHP_84,

        /*
         * Melhorias de qualidade de código:
         * - Simplificação de condicionais
         * - Remoção de código redundante
         * - Otimizações de expressão
         * Todas reversíveis e sem impacto comportamental.
         */
        SetList::CODE_QUALITY,

        /*
         * Adição de tipos onde inferível com segurança:
         * - Return types
         * - Property types
         * - Parameter types
         * O Rector só adiciona tipos quando tem certeza — não adivinha.
         */
        SetList::TYPE_DECLARATION,
    ])

    ->withSkip([
        /*
         * TRANSFORMAÇÕES DESATIVADAS — tratadas manualmente pelo agente de migração
         *
         * Estas transformações alteram comportamento ou requerem decisão humana.
         * O agente as aplica manualmente, guiado pelo spec aprovado.
         */

        /*
         * Conversão de switch para match:
         * match tem semântica estrita (sem type coercion, sem fallthrough).
         * Pode alterar comportamento em switches com coerção implícita.
         * O agente avalia caso a caso conforme o spec.
         */
        ChangeSwitchToMatchRector::class,

        /*
         * Anotações para atributos PHP 8.0:
         * Requer análise do contexto — nem toda anotação tem atributo equivalente.
         * O agente faz a conversão manual onde o spec autoriza.
         */
        AnnotationToAttributeRector::class,

        /*
         * Readonly properties:
         * Impacto comportamental em código que modifica propriedades após construção.
         * O agente aplica apenas onde o spec define "imutabilidade esperada".
         */
        ReadOnlyPropertyRector::class,

        /*
         * Remoção de métodos privados sem uso aparente:
         * Pode haver chamadas dinâmicas via call_user_func ou reflection.
         * O agente verifica antes de remover.
         */
        RemoveUnusedPrivateMethodRector::class,

        /*
         * Remoção de variáveis sem uso:
         * Em código legado, variáveis "não usadas" podem ser side effects intencionais
         * (ex: $result = query() onde $result é ignorado mas a query deve executar).
         */
        RemoveUnusedVariableAssignRector::class,

        /*
         * Padrão: ignorar pasta de testes gerados pela Fase 3
         * para evitar que o Rector modifique os testes durante validação.
         */
        __DIR__ . '/../tests',
    ])

    /*
     * Paralelismo: desativado para garantir output determinístico.
     * O agente processa arquivo por arquivo para controle granular.
     */
    ->withParallel(false);
