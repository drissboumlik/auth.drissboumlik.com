<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\Use_\SeparateMultiUseImportsRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\ClassConst\RemoveUnusedPrivateClassConstantRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedConstructorParamRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodParameterRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPromotedPropertyRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodParameterRector;
use Rector\DeadCode\Rector\Closure\RemoveUnusedClosureVariableUseRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\Php53\Rector\Ternary\TernaryToElvisRector;
use Rector\Php70\Rector\FuncCall\MultiDirnameRector;
use Rector\Php70\Rector\FuncCall\RandomFunctionRector;
use Rector\Php70\Rector\If_\IfToSpaceshipRector;
use Rector\Php70\Rector\MethodCall\ThisCallOnStaticMethodToStaticCallRector;
use Rector\Php70\Rector\StmtsAwareInterface\IfIssetToCoalescingRector;
use Rector\Php70\Rector\Ternary\TernaryToNullCoalescingRector;
use Rector\Php70\Rector\Ternary\TernaryToSpaceshipRector;
use Rector\Php71\Rector\BooleanOr\IsIterableRector;
use Rector\Php73\Rector\FuncCall\RegexDashEscapeRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Encapsed\VariableInStringInterpolationFixerRector;
use Rector\Php83\Rector\Class_\ReadOnlyAnonymousClassRector;
use Rector\Php83\Rector\ClassConst\AddTypeToConstRector;
use Rector\Php84\Rector\Param\ExplicitNullableParamTypeRector;
use Rector\Php85\Rector\ArrayDimFetch\ArrayFirstLastRector;
use Rector\Php85\Rector\Switch_\ColonAfterSwitchCaseRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddMethodCallBasedStrictParamTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamTypeDeclarationRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanStrictReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnUnionTypeRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/app',
        __DIR__ . '/bootstrap',
        __DIR__ . '/database',
        __DIR__ . '/routes',
        __DIR__ . '/tests',
        __DIR__ . '/config',
    ])
    ->withPreparedSets(
        codeQuality: true,
        codingStyle: true,
        privatization: true,
    )
    ->withPhpVersion(PhpVersion::PHP_83)
    ->withTypeCoverageLevel(10)
    ->withDeadCodeLevel(10)
    ->withImportNames()
    ->withRules([
        AddParamTypeDeclarationRector::class,
        VariableInStringInterpolationFixerRector::class,
        AddMethodCallBasedStrictParamTypeRector::class,
        BoolReturnTypeFromBooleanStrictReturnsRector::class,
        ReturnUnionTypeRector::class,
        RemoveUnusedVariableAssignRector::class,

        RemoveUnusedPrivatePropertyRector::class,
        RemoveUnusedPrivateClassConstantRector::class,
        //        RemoveUnusedNonEmptyArrayBeforeForeachRector::class,
        //        RemoveUnusedForeachKeyRector::class,
        RemoveUnusedPromotedPropertyRector::class,
        RemoveUnusedConstructorParamRector::class,
        RemoveUnusedPrivateMethodRector::class,
        RemoveUnusedPrivateMethodParameterRector::class,
        RemoveUnusedPublicMethodParameterRector::class,
        RemoveUnusedClosureVariableUseRector::class,

        ExplicitNullableParamTypeRector::class,
        AddTypeToConstRector::class,
        RegexDashEscapeRector::class,
        ReadOnlyPropertyRector::class,
        ReadOnlyAnonymousClassRector::class,
        ColonAfterSwitchCaseRector::class,
        ArrayFirstLastRector::class,
        IsIterableRector::class,
        TernaryToElvisRector::class,
        ThisCallOnStaticMethodToStaticCallRector::class,
        MultiDirnameRector::class,
        RandomFunctionRector::class,
        IfIssetToCoalescingRector::class,
        TernaryToSpaceshipRector::class,
        TernaryToNullCoalescingRector::class,
        IfToSpaceshipRector::class,
    ])
    ->withSkip([
        // rule skips
        CatchExceptionNameMatchingTypeRector::class,
        SeparateMultiUseImportsRector::class,

        // path skips
        __DIR__ . '/storage',
        __DIR__ . '/public',
        __DIR__ . '/resources',
    ]);
