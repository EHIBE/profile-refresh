<?php

declare(strict_types=1);

namespace App\Shared\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Variable>
 */
final class SnakeCaseVariableRule implements Rule
{
    private const array IGNORED = [
        'this',
        'GLOBALS',
        '_SERVER',
        '_GET',
        '_POST',
        '_FILES',
        '_COOKIE',
        '_SESSION',
        '_REQUEST',
        '_ENV',
        'http_response_header',
        'argc',
        'argv',
    ];

    private const string PATTERN = '/^(_|_?[a-z][a-z0-9]*(_[a-z0-9]+)*)$/';

    public function getNodeType(): string
    {
        return Variable::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! is_string($node->name)) {
            return [];
        }

        if (in_array($node->name, self::IGNORED, true) || preg_match(self::PATTERN, $node->name) === 1) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Variable $%s must be snake_case (e.g. $%s).',
                $node->name,
                $this->suggest($node->name),
            ))
                ->identifier('variable.snakeCase')
                ->build(),
        ];
    }

    private function suggest(string $name): string
    {
        $snake = preg_replace('/(?<=[a-z0-9])([A-Z])|(?<=[A-Z])([A-Z])(?=[a-z])/', '_$1$2', $name) ?? $name;

        return strtolower($snake);
    }
}
