<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\PHPStan;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NullType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * PHPStan only knows $GLOBALS as array<mixed>, so every TCA and TYPO3_CONF_VARS access fails on
 * level max. Both are nested configuration of unbounded depth: every read below them is typed as
 * array down to DEPTH levels, independent of what the file assigned before. Coalesce is resolved
 * here as well because PHPStan's isset narrowing bypasses this extension.
 */
final class GlobalConfigurationTypeExtension implements ExpressionTypeResolverExtension
{
    private const int DEPTH = 8;

    private const array GLOBAL_KEYS = ['TCA', 'TYPO3_CONF_VARS'];

    #[\Override]
    public function getType(Expr $expr, Scope $scope): ?Type
    {
        $level = $this->getConfigurationLevel($expr);
        if (null !== $level) {
            return $this->createConfigurationType(self::DEPTH - $level);
        }

        if ($expr instanceof Coalesce && null !== $this->getConfigurationLevel($expr->left)) {
            return TypeCombinator::union(
                TypeCombinator::removeNull($scope->getType($expr->left)),
                $scope->getType($expr->right),
            );
        }

        return null;
    }

    /**
     * Number of offsets below the global configuration array, or null if the expression does not read from one.
     */
    private function getConfigurationLevel(Expr $expr): ?int
    {
        $level = 0;
        while ($expr instanceof ArrayDimFetch && $expr->var instanceof ArrayDimFetch) {
            $expr = $expr->var;
            ++$level;
        }

        $isConfiguration = $expr instanceof ArrayDimFetch
            && $expr->var instanceof Variable
            && 'GLOBALS' === $expr->var->name
            && $expr->dim instanceof String_
            && \in_array($expr->dim->value, self::GLOBAL_KEYS, true);

        return $isConfiguration ? $level : null;
    }

    private function createConfigurationType(int $depth): Type
    {
        $keyType = new BenevolentUnionType([new IntegerType(), new StringType()]);
        $scalarTypes = [new StringType(), new IntegerType(), new FloatType(), new BooleanType(), new NullType()];
        $type = new MixedType();
        for ($level = 0; $level < $depth; ++$level) {
            $type = new BenevolentUnionType([new ArrayType($keyType, $type), ...$scalarTypes]);
        }

        return $type;
    }
}
