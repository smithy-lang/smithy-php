<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Generator;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Codegen\CodegenSettings;
use Smithy\Codegen\Generator\GeneratedFile;
use Smithy\Codegen\Generator\SchemasGenerator;
use Smithy\Codegen\Generator\StructureGenerator;
use Smithy\Codegen\Generator\UnionGenerator;
use Smithy\Codegen\Model\SmithyModel;
use Smithy\Codegen\PhpSymbolProvider;
use Smithy\Core\Serde\Schema;

final class UnionGeneratorTest extends TestCase
{
    public function testGenerateReturnsBaseClassPlusOneFilePerVariant(): void
    {
        // Payload has three variants: stringValue, intValue, event -> 1 base +
        // 3 subclasses.
        $model = SmithyModel::fromFile(
            __DIR__ . '/../../fixtures/person-model.json'
        );
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = $generator->generate('smithy.example#Payload');

        $paths = array_map(static fn(GeneratedFile $f) => $f->path, $files);
        // Base class + one file per modeled variant. An `Unknown` catch-all
        // variant may also be emitted for forward-compatibility.
        $this->assertContains(
            '/tmp/out' . DIRECTORY_SEPARATOR . 'Payload.php',
            $paths
        );
        $this->assertContains(
            '/tmp/out' . DIRECTORY_SEPARATOR . 'PayloadStringValue.php',
            $paths
        );
        $this->assertContains(
            '/tmp/out' . DIRECTORY_SEPARATOR . 'PayloadIntValue.php',
            $paths
        );
        $this->assertContains(
            '/tmp/out' . DIRECTORY_SEPARATOR . 'PayloadEvent.php',
            $paths
        );
    }

    public function testBaseClassIsAbstractReadonlyImplementingUnionInterface(): void
    {
        $model = SmithyModel::fromFile(
            __DIR__ . '/../../fixtures/person-model.json'
        );
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = $generator->generate('smithy.example#Payload');
        $base = null;
        foreach ($files as $f) {
            if (str_ends_with(
                $f->path,
                DIRECTORY_SEPARATOR . 'Payload.php'
            )) {
                $base = $f;
                break;
            }
        }
        $this->assertNotNull($base);

        $this->assertStringContainsString(
            'abstract readonly class Payload implements UnionInterface',
            $base->content
        );
        $this->assertStringContainsString(
            "public const SHAPE_ID = 'smithy.example#Payload';",
            $base->content
        );
        // Contract methods are abstract on the base.
        $this->assertStringContainsString(
            'abstract public function tag(): string;',
            $base->content
        );
        $this->assertStringContainsString(
            'abstract public function value(): mixed;',
            $base->content
        );
    }

    public function testVariantSubclassExtendsBaseAndImplementsTagAndValue(): void
    {
        // The stringValue variant wraps a PHP string.
        $model = SmithyModel::fromFile(
            __DIR__ . '/../../fixtures/person-model.json'
        );
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = $generator->generate('smithy.example#Payload');
        $variant = null;
        foreach ($files as $f) {
            if (str_ends_with(
                $f->path,
                DIRECTORY_SEPARATOR . 'PayloadStringValue.php'
            )) {
                $variant = $f;
                break;
            }
        }
        $this->assertNotNull($variant);

        $this->assertStringContainsString(
            'final readonly class PayloadStringValue extends Payload',
            $variant->content
        );
        $this->assertStringContainsString(
            'public function __construct(public string $value)',
            $variant->content
        );
        $this->assertStringContainsString(
            "return 'stringValue';",
            $variant->content
        );
        $this->assertStringContainsString(
            'public function value(): string',
            $variant->content
        );
    }

    public function testGeneratedFilesUseCategorySubNamespace(): void
    {
        $model = SmithyModel::fromFile(
            __DIR__ . '/../../fixtures/person-model.json'
        );
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = $generator->generate('smithy.example#Payload');

        foreach ($files as $f) {
            $this->assertStringContainsString(
                'namespace Smithy\\Example\\Shape;',
                $f->content
            );
            $this->assertStringContainsString(
                DIRECTORY_SEPARATOR . 'Shape' . DIRECTORY_SEPARATOR,
                $f->path
            );
        }
    }

    public function testFactoryAndVariantNamesAvoidGeneratedCollisions(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Choice' => [
                    'type' => 'union',
                    'members' => [
                        'schema' => [
                            'target' => 'smithy.api#String'
                        ],
                        'unknown' => [
                            'target' => 'smithy.api#String'
                        ]
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = $generator->generate('smithy.example#Choice');
        $base = $files[0]->content;
        $paths = \array_map(
            static fn(GeneratedFile $file): string => $file->path,
            $files
        );

        $this->assertStringContainsString(
            'public static function schemaValue(string $value): self',
            $base
        );
        $this->assertStringContainsString(
            'public static function unknownValue(string $value): self',
            $base
        );
        $this->assertContains(
            '/tmp/out' . DIRECTORY_SEPARATOR . 'ChoiceSchemaValue.php',
            $paths
        );
        $this->assertContains(
            '/tmp/out' . DIRECTORY_SEPARATOR . 'ChoiceUnknownValue.php',
            $paths
        );
        $this->assertSame(\count($paths), \count(\array_unique($paths)));
    }

    public function testVariantClassNamesAvoidOtherShapeClassNames(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Choice' => [
                    'type' => 'union',
                    'members' => [
                        'kind' => ['target' => 'smithy.example#ChoiceKind'],
                        'shape' => ['target' => 'smithy.api#String'],
                        'name' => ['target' => 'smithy.api#String']
                    ]
                ],
                'smithy.example#ChoiceKind' => [
                    'type' => 'enum',
                    'members' => [
                        'A' => [
                            'target' => 'smithy.api#Unit',
                            'traits' => ['smithy.api#enumValue' => 'A']
                        ]
                    ]
                ],
                'smithy.example#ChoiceShape' => [
                    'type' => 'structure',
                    'members' => []
                ],
                'smithy.example#ChoiceName' => ['type' => 'string']
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = $generator->generate('smithy.example#Choice');
        $base = $files[0]->content;
        $paths = \array_map(
            static fn(GeneratedFile $file): string => \basename($file->path),
            $files
        );

        $this->assertSame(
            [
                'Choice.php',
                'ChoiceKindVariant.php',
                'ChoiceShapeVariant.php',
                'ChoiceName.php',
                'ChoiceUnknown.php'
            ],
            $paths
        );
        $this->assertStringContainsString(
            'public static function kind(ChoiceKind $value): self',
            $base
        );
        $this->assertStringContainsString(
            'return new ChoiceKindVariant($value);',
            $base
        );
    }

    public function testVariantClassNameRepeatsVariantWhileTaken(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Choice' => [
                    'type' => 'union',
                    'members' => [
                        'shape' => ['target' => 'smithy.api#String']
                    ]
                ],
                'smithy.example#ChoiceShape' => [
                    'type' => 'structure',
                    'members' => []
                ],
                'smithy.example#ChoiceShapeVariant' => [
                    'type' => 'structure',
                    'members' => []
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $paths = \array_map(
            static fn(GeneratedFile $file): string => \basename($file->path),
            $generator->generate('smithy.example#Choice')
        );

        $this->assertSame(
            [
                'Choice.php',
                'ChoiceShapeVariantVariant.php',
                'ChoiceUnknown.php'
            ],
            $paths
        );
    }

    public function testVariantClassNamesAvoidOtherUnionsVariantsInAnyOrder(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#AB' => [
                    'type' => 'union',
                    'members' => ['C' => ['target' => 'smithy.api#String']]
                ],
                'smithy.example#A' => [
                    'type' => 'union',
                    'members' => [
                        'BC' => ['target' => 'smithy.api#String'],
                        'BUnknown' => ['target' => 'smithy.api#String']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $expected = [
            'smithy.example#A' => [
                'A.php',
                'ABC.php',
                'ABUnknownVariant.php',
                'AUnknown.php'
            ],
            'smithy.example#AB' => ['AB.php', 'ABCVariant.php', 'ABUnknown.php']
        ];

        foreach ([
            ['smithy.example#A', 'smithy.example#AB'],
            ['smithy.example#AB', 'smithy.example#A']
        ] as $order) {
            $generator = new UnionGenerator(
                $model,
                new PhpSymbolProvider($model, $settings),
                $settings
            );
            $actual = [];
            foreach ($order as $shapeId) {
                $actual[$shapeId] = \array_map(
                    static fn(GeneratedFile $file): string => \basename($file->path),
                    $generator->generate($shapeId)
                );
            }
            \ksort($actual);

            $this->assertSame($expected, $actual);
        }
    }

    public function testUnitVariantUsesTheRuntimeClass(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Marker' => [
                    'type' => 'union',
                    'members' => [
                        'none' => ['target' => 'smithy.api#Unit'],
                        'name' => ['target' => 'smithy.api#String']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = [];
        foreach ($generator->generate('smithy.example#Marker') as $file) {
            $files[\basename($file->path)] = $file->content;
        }

        foreach (['Marker.php', 'MarkerNone.php'] as $name) {
            $this->assertStringContainsString(
                'use Smithy\\Core\\Unit;',
                $files[$name]
            );
        }
        $this->assertStringContainsString(
            'public function __construct(public Unit $value) {}',
            $files['MarkerNone.php']
        );
    }

    public function testVariantClassNamesAvoidTheUnitClassName(): void
    {
        // `Un` + `it` would name a variant class `UnIt`, the name that the
        // `Smithy\Core\Unit` import takes in the same file.
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Un' => [
                    'type' => 'union',
                    'members' => [
                        'it' => ['target' => 'smithy.api#Unit'],
                        'other' => ['target' => 'smithy.api#String']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $paths = \array_map(
            static fn(GeneratedFile $file): string => \basename($file->path),
            $generator->generate('smithy.example#Un')
        );

        $this->assertSame(
            ['Un.php', 'UnItVariant.php', 'UnOther.php', 'UnUnknown.php'],
            $paths
        );
    }

    public function testAliasesAModeledUnitVariantNextToTheUnitVariant(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Choice' => [
                    'type' => 'union',
                    'members' => [
                        'none' => ['target' => 'smithy.api#Unit'],
                        'thing' => ['target' => 'smithy.example#Unit']
                    ]
                ],
                'smithy.example#Unit' => [
                    'type' => 'structure',
                    'members' => [
                        'name' => ['target' => 'smithy.api#String']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = [];
        foreach ($generator->generate('smithy.example#Choice') as $file) {
            $files[\basename($file->path)] = $file->content;
        }
        $content = $files['Choice.php'];

        $this->assertStringContainsString('use Smithy\\Core\\Unit;', $content);
        $this->assertStringContainsString(
            'use Smithy\\Example\\Shape\\Unit as UnitShape;',
            $content
        );
        $this->assertStringContainsString(
            'public static function none(Unit $value): self',
            $content
        );
        $this->assertStringContainsString(
            'public static function thing(UnitShape $value): self',
            $content
        );
        $this->assertStringContainsString(
            "'thing' => new ChoiceThing(\$value instanceof UnitShape",
            $content
        );
    }

    public function testUnionNamedUnitAliasesTheUnitVariantClass(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Unit' => [
                    'type' => 'union',
                    'members' => [
                        'none' => ['target' => 'smithy.api#Unit'],
                        'text' => ['target' => 'smithy.api#String'],
                        'count' => ['target' => 'smithy.api#Integer']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = [];
        foreach ($generator->generate('smithy.example#Unit') as $file) {
            $files[\basename($file->path)] = $file->content;
        }

        $this->assertSame(
            ['Unit.php', 'UnitNone.php', 'UnitText.php', 'UnitCount.php',
                'UnitUnknown.php'],
            \array_keys($files)
        );
        $this->assertStringContainsString(
            'abstract readonly class Unit implements',
            $files['Unit.php']
        );
        foreach (['Unit.php', 'UnitNone.php'] as $name) {
            $this->assertStringContainsString(
                'use Smithy\\Core\\Unit as UnitShape;',
                $files[$name]
            );
            $this->assertStringNotContainsString(
                'use Smithy\\Core\\Unit;',
                $files[$name]
            );
        }
        $this->assertStringContainsString(
            'public static function none(UnitShape $value): self',
            $files['Unit.php']
        );
        $this->assertStringContainsString(
            'final readonly class UnitNone extends Unit',
            $files['UnitNone.php']
        );
        $this->assertStringContainsString(
            'public function __construct(public UnitShape $value) {}',
            $files['UnitNone.php']
        );
        $this->assertStringContainsString(
            'public function value(): UnitShape',
            $files['UnitNone.php']
        );
    }

    public function testUnitAliasAvoidsAVariantClassName(): void
    {
        // The variant of `shape` is `UnitShape`, the first alias of the
        // runtime unit class in the file of the union `Unit`.
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Unit' => [
                    'type' => 'union',
                    'members' => [
                        'none' => ['target' => 'smithy.api#Unit'],
                        'shape' => ['target' => 'smithy.api#String']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $content = $generator->generate('smithy.example#Unit')[0]->content;

        $this->assertStringContainsString(
            'use Smithy\\Core\\Unit as UnitShape2;',
            $content
        );
        $this->assertStringContainsString(
            'public static function none(UnitShape2 $value): self',
            $content
        );
        $this->assertStringContainsString(
            'return new UnitShape($value);',
            $content
        );
    }

    public function testMemberClassAvoidsTheUnknownVariantName(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Put' => [
                    'type' => 'operation',
                    'input' => ['target' => 'smithy.example#ChoiceUnknown']
                ],
                'smithy.example#ChoiceUnknown' => [
                    'type' => 'structure',
                    'members' => [
                        'name' => ['target' => 'smithy.api#String']
                    ]
                ],
                'smithy.example#Choice' => [
                    'type' => 'union',
                    'members' => [
                        'item' => ['target' => 'smithy.example#ChoiceUnknown']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $content = $generator->generate('smithy.example#Choice')[0]->content;

        $this->assertStringContainsString(
            'use Smithy\\Example\\Input\\ChoiceUnknown as ChoiceUnknownShape;',
            $content
        );
        $this->assertStringContainsString(
            'public static function item(ChoiceUnknownShape $value): self',
            $content
        );
        $this->assertStringContainsString(
            'return new ChoiceUnknown($tag, $value);',
            $content
        );
    }

    public function testRecursiveMemberKeepsTheUnionClassName(): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#Tree' => [
                    'type' => 'union',
                    'members' => [
                        'leaf' => ['target' => 'smithy.api#String'],
                        'node' => ['target' => 'smithy.example#Tree']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = [];
        foreach ($generator->generate('smithy.example#Tree') as $file) {
            $files[\basename($file->path)] = $file->content;
        }

        foreach (['Tree.php', 'TreeNode.php'] as $name) {
            $this->assertStringNotContainsString(
                'use Smithy\\Example\\Shape\\Tree',
                $files[$name]
            );
        }
        $this->assertStringContainsString(
            'public static function node(Tree $value): self',
            $files['Tree.php']
        );
        $this->assertStringContainsString(
            'public function __construct(public Tree $value) {}',
            $files['TreeNode.php']
        );
    }

    /**
     * @return array<string, array{array<string, array{target: string}>}>
     */
    public static function unitShapeUnionMembers(): array
    {
        return [
            'unit member first' => [[
                'none' => ['target' => 'smithy.api#Unit'],
                'thing' => ['target' => 'smithy.example#Unit']
            ]],
            'modeled Unit first' => [[
                'thing' => ['target' => 'smithy.example#Unit'],
                'none' => ['target' => 'smithy.api#Unit']
            ]]
        ];
    }

    /**
     * @param array<string, array{target: string}> $members
     */
    #[DataProvider('unitShapeUnionMembers')]
    public function testUnionNamedUnitShapeAliasesNoClassToItsOwnName(
        array $members
    ): void
    {
        $model = SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => [
                'smithy.example#UnitShape' => [
                    'type' => 'union',
                    'members' => $members
                ],
                'smithy.example#Unit' => [
                    'type' => 'structure',
                    'members' => [
                        'name' => ['target' => 'smithy.api#String']
                    ]
                ]
            ]
        ], JSON_THROW_ON_ERROR));
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $files = [];
        foreach ($generator->generate('smithy.example#UnitShape') as $file) {
            $files[\basename($file->path)] = $file->content;
        }
        $content = $files['UnitShape.php'];

        $this->assertStringContainsString(
            'abstract readonly class UnitShape implements',
            $content
        );
        foreach ($files as $name => $fileContent) {
            $this->assertStringNotContainsString(
                ' as UnitShape;',
                $fileContent,
                $name
            );
            $this->assertStringNotContainsString(
                ' as UnitShapeNone;',
                $fileContent,
                $name
            );
            $this->assertStringNotContainsString(
                ' as UnitShapeThing;',
                $fileContent,
                $name
            );
        }
        $this->assertMatchesRegularExpression(
            '/^use (Smithy\\\\Core|Smithy\\\\Example\\\\Shape)\\\\Unit'
            . ' as UnitShape2;$/m',
            $content
        );
        $this->assertMatchesRegularExpression(
            '/public static function (none|thing)\(UnitShape2 \$value\)/',
            $content
        );
    }

    public function testSensitiveUnionUsesRedactionTrait(): void
    {
        $model = SmithyModel::fromJson(<<<'JSON'
{
    "smithy": "2.0",
    "shapes": {
        "smithy.example#Secret": {
            "type": "string",
            "traits": {"smithy.api#sensitive": {}}
        },
        "smithy.example#JsonSerializable": {
            "type": "union",
            "members": {
                "secret": {"target": "smithy.example#Secret"},
                "visible": {"target": "smithy.api#String"}
            }
        }
    }
}
JSON);
        $settings = new CodegenSettings(
            namespace: 'Smithy\\Example',
            outputDir: '/tmp/out',
            organization: 'flat'
        );
        $generator = new UnionGenerator(
            $model,
            new PhpSymbolProvider($model, $settings),
            $settings
        );

        $content = $generator->generate(
            'smithy.example#JsonSerializable'
        )[0]->content;

        $this->assertStringContainsString(
            'use JsonSerializable as PhpJsonSerializable;',
            $content
        );
        $this->assertStringContainsString(
            'use Smithy\\Core\\Shape\\SensitiveStringableTrait;',
            $content
        );
        $this->assertStringContainsString(
            'use SensitiveStringableTrait;',
            $content
        );
        $this->assertStringContainsString(
            'PhpJsonSerializable',
            $content
        );
    }

    public function testGeneratedUnionRedactsSerialization(): void
    {
        $model = SmithyModel::fromJson(<<<'JSON'
{
    "smithy": "2.0",
    "shapes": {
        "example#SensitiveChoice": {
            "type": "union",
            "traits": {"smithy.api#sensitive": {}},
            "members": {
                "jsonSerialize": {"target": "smithy.api#String"}
            }
        },
        "example#NonSensitiveChoice": {
            "type": "union",
            "members": {
                "jsonSerialize": {"target": "smithy.api#String"}
            }
        },
        "example#MemberSensitiveChoice": {
            "type": "union",
            "members": {
                "visible": {"target": "smithy.api#String"},
                "secret": {
                    "target": "smithy.api#String",
                    "traits": {"smithy.api#sensitive": {}}
                }
            }
        }
    }
}
JSON);
        $outputDir = \sys_get_temp_dir()
            . '/smithy-sensitive-union-'
            . \bin2hex(\random_bytes(4));
        $namespace = 'Smithy\\Tests\\Generated\\SensitiveUnion'
            . \bin2hex(\random_bytes(4));
        $settings = new CodegenSettings(
            namespace: $namespace,
            outputDir: $outputDir,
            organization: 'flat'
        );
        $symbols = new PhpSymbolProvider($model, $settings);
        $schemaFile = (new SchemasGenerator(
            $model,
            $symbols,
            $settings
        ))->generate([
            'example#SensitiveChoice' => true,
            'example#NonSensitiveChoice' => true,
            'example#MemberSensitiveChoice' => true
        ]);
        $unionFiles = (new UnionGenerator(
            $model,
            $symbols,
            $settings
        ))->generate('example#SensitiveChoice');
        $nonSensitiveUnionFiles = (new UnionGenerator(
            $model,
            $symbols,
            $settings
        ))->generate('example#NonSensitiveChoice');
        $memberSensitiveUnionFiles = (new UnionGenerator(
            $model,
            $symbols,
            $settings
        ))->generate('example#MemberSensitiveChoice');
        $files = [
            $schemaFile,
            ...$unionFiles,
            ...$nonSensitiveUnionFiles,
            ...$memberSensitiveUnionFiles
        ];

        try {
            $this->assertStringContainsString(
                'public static function jsonSerializeValue(',
                $unionFiles[0]->content
            );
            $this->assertStringContainsString(
                'public static function jsonSerializeValue(',
                $nonSensitiveUnionFiles[0]->content
            );
            foreach ([
                $nonSensitiveUnionFiles,
                $memberSensitiveUnionFiles
            ] as $generatedUnionFiles) {
                $unknownFile = \end($generatedUnionFiles);
                $this->assertInstanceOf(GeneratedFile::class, $unknownFile);
                $this->assertStringNotContainsString(
                    'SensitiveStringableTrait',
                    $unknownFile->content
                );
                $this->assertStringNotContainsString(
                    'JsonSerializable',
                    $unknownFile->content
                );
            }
            foreach ($files as $file) {
                $file->writeToDisk();
            }
            require $schemaFile->path;
            foreach ([
                ...$unionFiles,
                ...$nonSensitiveUnionFiles,
                ...$memberSensitiveUnionFiles
            ] as $file) {
                require $file->path;
            }

            $class = $namespace . '\\SensitiveChoice';
            $value = $class::jsonSerializeValue('union-secret');
            $this->assertTrue(
                $value->getSchema()->hasTrait(Schema::T_SENSITIVE)
            );
            $this->assertInstanceOf(\JsonSerializable::class, $value);

            $output = \print_r($value, true)
                . $this->dumpValue($value)
                . self::stringify($value)
                . \json_encode($value, JSON_THROW_ON_ERROR)
                . \serialize($value);
            $this->assertStringContainsString('***REDACTED***', $output);
            $this->assertStringNotContainsString('union-secret', $output);

            $unknownClass = $namespace . '\\NonSensitiveChoice';
            $unknown = $unknownClass::unknown('future', 'unknown-secret');
            $this->assertFalse(
                $unknown->getSchema()->hasTrait(Schema::T_SENSITIVE)
            );
            $this->assertNotInstanceOf(\JsonSerializable::class, $unknown);

            $unknownOutput = \print_r($unknown, true)
                . $this->dumpValue($unknown)
                . \json_encode($unknown, JSON_THROW_ON_ERROR)
                . \serialize($unknown);
            $this->assertStringNotContainsString(
                '***REDACTED***',
                $unknownOutput
            );
            $this->assertStringContainsString(
                'unknown-secret',
                $unknownOutput
            );

            $memberSensitiveClass = $namespace . '\\MemberSensitiveChoice';
            $inheritedUnknown = $memberSensitiveClass::unknown(
                'future',
                'inherited-secret'
            );
            $this->assertInstanceOf(
                \JsonSerializable::class,
                $inheritedUnknown
            );

            $inheritedOutput = \print_r($inheritedUnknown, true)
                . $this->dumpValue($inheritedUnknown)
                . self::stringify($inheritedUnknown)
                . \json_encode($inheritedUnknown, JSON_THROW_ON_ERROR)
                . \serialize($inheritedUnknown);
            $this->assertStringContainsString(
                '***REDACTED***',
                $inheritedOutput
            );
            $this->assertStringNotContainsString(
                'inherited-secret',
                $inheritedOutput
            );
            $this->assertSame(
                ['tag' => 'future', 'value' => '***REDACTED***'],
                self::invoke($inheritedUnknown, '__debugInfo')
            );

            $this->assertSame(
                ['tag' => 'visible', 'value' => 'public-value'],
                $memberSensitiveClass::visible('public-value')
                    ->__debugInfo()
            );
        } finally {
            foreach ($files as $file) {
                @\unlink($file->path);
            }
            @\rmdir($outputDir);
        }
    }

    public function testSensitiveUnionReservesModeledJsonSerializableType(): void
    {
        $model = SmithyModel::fromJson(<<<'JSON'
{
    "smithy": "2.0",
    "shapes": {
        "example#Operation": {
            "type": "operation",
            "input": {"target": "example#SensitiveChoice"}
        },
        "example#SensitiveChoice": {
            "type": "union",
            "traits": {"smithy.api#sensitive": {}},
            "members": {
                "payload": {"target": "example#JsonSerializable"}
            }
        },
        "example#JsonSerializable": {
            "type": "structure",
            "members": {}
        }
    }
}
JSON);

        foreach (['flat', 'categorized'] as $organization) {
            $outputDir = \sys_get_temp_dir()
                . '/smithy-sensitive-union-import-'
                . \bin2hex(\random_bytes(4));
            $namespace = 'Smithy\\Tests\\Generated\\SensitiveUnionImport'
                . \bin2hex(\random_bytes(4));
            $settings = new CodegenSettings(
                namespace: $namespace,
                outputDir: $outputDir,
                organization: $organization
            );
            $symbols = new PhpSymbolProvider($model, $settings);
            $schemaFile = (new SchemasGenerator(
                $model,
                $symbols,
                $settings
            ))->generate([
                'example#SensitiveChoice' => true,
                'example#JsonSerializable' => true
            ]);
            $structureFile = (new StructureGenerator(
                $model,
                $symbols,
                $settings
            ))->generate('example#JsonSerializable');
            $unionFiles = (new UnionGenerator(
                $model,
                $symbols,
                $settings
            ))->generate('example#SensitiveChoice');
            $files = [$schemaFile, $structureFile, ...$unionFiles];

            try {
                foreach ($files as $file) {
                    $file->writeToDisk();
                }
                require $schemaFile->path;
                require $structureFile->path;
                foreach ($unionFiles as $file) {
                    require $file->path;
                }

                $memberClass = $symbols->toClassName(
                    'example#JsonSerializable'
                );
                $unionClass = $symbols->toClassName(
                    'example#SensitiveChoice'
                );
                $member = new $memberClass();
                $value = $unionClass::payload($member);

                $this->assertSame($member, $value->value());
                $this->assertInstanceOf(\JsonSerializable::class, $value);
            } finally {
                foreach ($files as $file) {
                    @\unlink($file->path);
                }
                $directories = \array_unique(\array_map(
                    static fn(GeneratedFile $file): string =>
                        \dirname($file->path),
                    $files
                ));
                \usort(
                    $directories,
                    static fn(string $left, string $right): int =>
                        \strlen($right) <=> \strlen($left)
                );
                foreach ($directories as $directory) {
                    @\rmdir($directory);
                }
                @\rmdir($outputDir);
            }
        }
    }

    public function testSensitiveUnionReservesVariantClassNames(): void
    {
        $model = SmithyModel::fromJson(<<<'JSON'
{
    "smithy": "2.0",
    "shapes": {
        "example#Json": {
            "type": "union",
            "traits": {"smithy.api#sensitive": {}},
            "members": {
                "serializable": {"target": "smithy.api#String"}
            }
        }
    }
}
JSON);
        $outputDir = \sys_get_temp_dir()
            . '/smithy-sensitive-union-variant-'
            . \bin2hex(\random_bytes(4));
        $namespace = 'Smithy\\Tests\\Generated\\SensitiveUnionVariant'
            . \bin2hex(\random_bytes(4));
        $settings = new CodegenSettings(
            namespace: $namespace,
            outputDir: $outputDir,
            organization: 'flat'
        );
        $symbols = new PhpSymbolProvider($model, $settings);
        $files = (new UnionGenerator(
            $model,
            $symbols,
            $settings
        ))->generate('example#Json');

        try {
            foreach ($files as $file) {
                $file->writeToDisk();
                require $file->path;
            }

            $class = $symbols->toClassName('example#Json');
            $value = $class::serializable('secret');

            $this->assertSame('secret', $value->value());
            $this->assertInstanceOf(\JsonSerializable::class, $value);
        } finally {
            foreach ($files as $file) {
                @\unlink($file->path);
            }
            @\rmdir($outputDir);
        }
    }

    /**
     * Call a method on an object whose class was generated at runtime.
     */
    private static function invoke(object $value, string $method): mixed
    {
        return $value->$method();
    }

    /**
     * Cast a runtime-generated object to string.
     */
    private static function stringify(object $value): string
    {
        self::assertInstanceOf(\Stringable::class, $value);

        return (string) $value;
    }

    private function dumpValue(mixed $value): string
    {
        \ob_start();
        \var_dump($value);

        return (string) \ob_get_clean();
    }
}
