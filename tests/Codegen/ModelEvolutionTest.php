<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Codegen\CodeGenerator;
use Smithy\Codegen\CodegenSettings;
use Smithy\Codegen\Model\SmithyModel;

/**
 * Generate one client for each model revision and run the same caller
 * against each revision, as an SDK upgrade does.
 */
final class ModelEvolutionTest extends TestCase
{
    public function testCallerSurvivesANewShapeNamedUnit(): void
    {
        $shapes = [
            'example#Service' => [
                'type' => 'service',
                'version' => '1',
                'operations' => [['target' => 'example#Put']],
                'traits' => ['smithy.protocols#rpcv2Cbor' => new \stdClass()]
            ],
            'example#Put' => [
                'type' => 'operation',
                'input' => ['target' => 'example#PutInput']
            ],
            'example#PutInput' => ['type' => 'structure', 'members' => []]
        ];
        $original = self::model($shapes);

        // Revision 2 adds a modeled `Unit`: an operation input and a
        // member of another operation's output.
        $shapes['example#Service']['operations'][] = [
            'target' => 'example#PutUnit'
        ];
        $shapes['example#Service']['operations'][] = [
            'target' => 'example#Read'
        ];
        $shapes['example#PutUnit'] = [
            'type' => 'operation',
            'input' => ['target' => 'example#Unit']
        ];
        $shapes['example#Read'] = [
            'type' => 'operation',
            'output' => ['target' => 'example#ReadOutput']
        ];
        $shapes['example#ReadOutput'] = [
            'type' => 'structure',
            'members' => ['value' => ['target' => 'example#Unit']]
        ];
        $shapes['example#Unit'] = [
            'type' => 'structure',
            'members' => ['name' => ['target' => 'smithy.api#String']]
        ];

        $this->assertCallerRunsAcrossRevisions(
            [
                'original' => $original,
                'adds a Unit shape' => self::model($shapes)
            ],
            <<<'PHP'
            use Example\Sdk\Input\PutInput;
            use Example\Sdk\Operation\PutOperation;
            use Example\Sdk\SdkClient;
            use Example\Sdk\SdkClientConfig;
            use Smithy\Auth\NoAuthScheme;
            use Smithy\Client\Auth\StaticAuthSchemeResolver;
            use Smithy\Client\Endpoint\StaticEndpointResolver;
            use Smithy\Core\Endpoint\Endpoint;
            use Smithy\Core\Unit;
            use Smithy\Http\Client\HttpClientTransport;
            use Smithy\Tests\Utils\Http\MockHttpClient;

            function consume(Unit $result): void {}

            $http = (new MockHttpClient())->queueResponse(
                '',
                200,
                ['smithy-protocol' => 'rpc-v2-cbor']
            );
            $client = new SdkClient(new SdkClientConfig(
                transport: new HttpClientTransport($http),
                endpointResolver: new StaticEndpointResolver(
                    new Endpoint('https://example.com')
                ),
                supportedAuthSchemes: [NoAuthScheme::instance()],
                authSchemeResolver: StaticAuthSchemeResolver::noAuth()
            ));
            $result = $client->put(new PutInput());
            if (get_class($result) !== Unit::class) {
                throw new LogicException('put() returned ' . get_class($result));
            }
            consume($result);
            consume(PutOperation::instance()->createOutput([]));
            PHP
        );
    }

    /**
     * @return array<string, array{
     *     string,
     *     array<string, array<string, mixed>>,
     *     string
     * }>
     */
    public static function unionsNextToTheUnitType(): array
    {
        $modeledUnit = [
            'example#Unit' => [
                'type' => 'structure',
                'members' => ['name' => ['target' => 'smithy.api#String']]
            ]
        ];
        $unitShapeCaller = <<<'PHP'
            use Example\Sdk\Shape\Unit;
            use Example\Sdk\Shape\UnitShape;
            use Smithy\Core\Shape\Utils\ArrayShapeSerializer;

            $unit = new Smithy\Core\Unit();
            $thing = ArrayShapeSerializer::fromArray(Unit::class, ['name' => 'a']);
            if (UnitShape::none($unit)->value() !== $unit
                || UnitShape::thing($thing)->value() !== $thing
                || !UnitShape::create('thing', ['name' => 'a'])->value() instanceof Unit
                || UnitShape::create('none', $unit)->value() !== $unit
            ) {
                throw new LogicException('wrong variant value');
            }
            PHP;

        return [
            'union named Unit with a unit member' => [
                'example#Unit',
                [
                    'none' => ['target' => 'smithy.api#Unit'],
                    'text' => ['target' => 'smithy.api#String'],
                    'count' => ['target' => 'smithy.api#Integer']
                ],
                <<<'PHP'
                use Example\Sdk\Shape\Unit;
                use Example\Sdk\Shape\UnitUnknown;

                if (!(new ReflectionClass(Unit::class))->isAbstract()) {
                    throw new LogicException('Unit is not the union');
                }
                $unit = new Smithy\Core\Unit();
                $none = Unit::none($unit);
                if ($none->value() !== $unit
                    || get_class(Unit::create('none', $unit)->value())
                        !== Smithy\Core\Unit::class
                    || Unit::text('a')->value() !== 'a'
                    || Unit::count(1)->value() !== 1
                    || !Unit::unknown('other', 1) instanceof UnitUnknown
                ) {
                    throw new LogicException('wrong variant value');
                }
                PHP
            ],
            'union named Unit with a variant named UnitShape' => [
                'example#Unit',
                [
                    'none' => ['target' => 'smithy.api#Unit'],
                    'shape' => ['target' => 'smithy.api#String']
                ],
                <<<'PHP'
                use Example\Sdk\Shape\Unit;
                use Example\Sdk\Shape\UnitShape;

                $unit = new Smithy\Core\Unit();
                if (Unit::none($unit)->value() !== $unit
                    || !Unit::shape('a') instanceof UnitShape
                    || Unit::shape('a')->value() !== 'a'
                ) {
                    throw new LogicException('wrong variant value');
                }
                PHP
            ],
            'union named UnitShape, unit member first' => [
                'example#UnitShape',
                [
                    'none' => ['target' => 'smithy.api#Unit'],
                    'thing' => ['target' => 'example#Unit']
                ] + $modeledUnit,
                $unitShapeCaller
            ],
            'union named UnitShape, modeled Unit first' => [
                'example#UnitShape',
                [
                    'thing' => ['target' => 'example#Unit'],
                    'none' => ['target' => 'smithy.api#Unit']
                ] + $modeledUnit,
                $unitShapeCaller
            ],
            'union named Unit with no unit member' => [
                'example#Unit',
                ['text' => ['target' => 'smithy.api#String']],
                <<<'PHP'
                use Example\Sdk\Shape\Unit;

                if (Unit::text('a')->value() !== 'a') {
                    throw new LogicException('wrong variant value');
                }
                PHP
            ],
            'unit member in a union of another name' => [
                'example#Choice',
                [
                    'none' => ['target' => 'smithy.api#Unit'],
                    'text' => ['target' => 'smithy.api#String']
                ],
                <<<'PHP'
                use Example\Sdk\Shape\Choice;

                $unit = new Smithy\Core\Unit();
                if (Choice::none($unit)->value() !== $unit) {
                    throw new LogicException('wrong variant value');
                }
                PHP
            ]
        ];
    }

    /**
     * Each union file loads when the union or one of its members takes the
     * short name of the runtime unit class or of its alias.
     *
     * @param array<string, array<string, mixed>> $membersAndShapes union
     *     members, then other shapes of the model by shape ID
     */
    #[DataProvider('unionsNextToTheUnitType')]
    public function testUnionFilesLoadNextToTheUnitType(
        string $unionId,
        array $membersAndShapes,
        string $caller
    ): void
    {
        $members = [];
        $shapes = [
            'example#Service' => [
                'type' => 'service',
                'version' => '1',
                'operations' => [['target' => 'example#Put']],
                'traits' => ['smithy.protocols#rpcv2Cbor' => new \stdClass()]
            ],
            'example#Put' => [
                'type' => 'operation',
                'input' => ['target' => 'example#PutInput']
            ],
            'example#PutInput' => [
                'type' => 'structure',
                'members' => ['choice' => ['target' => $unionId]]
            ]
        ];
        foreach ($membersAndShapes as $name => $definition) {
            if (\str_contains($name, '#')) {
                $shapes[$name] = $definition;
            } else {
                $members[$name] = $definition;
            }
        }
        $shapes[$unionId] = ['type' => 'union', 'members' => $members];

        $this->assertCallerRunsAcrossRevisions(
            ['generated' => self::model($shapes)],
            $caller . "\n"
            . 'Example\\Sdk\\Operation\\PutOperation::instance()'
            . "->createOutput([]);\n"
            . "class_exists(Example\\Sdk\\SdkClient::class);\n"
        );
    }

    /**
     * @param array<string, array<string, mixed>> $shapes
     */
    private static function model(array $shapes): SmithyModel
    {
        return SmithyModel::fromJson(\json_encode([
            'smithy' => '2.0',
            'shapes' => $shapes
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Generate each revision into a new folder and run the caller there in
     * a new PHP process, so classes of an earlier revision cannot satisfy
     * it.
     *
     * @param array<string, SmithyModel> $revisions models in upgrade order
     * @param string $caller PHP statements without an opening tag
     */
    private function assertCallerRunsAcrossRevisions(
        array $revisions,
        string $caller
    ): void
    {
        $dir = \sys_get_temp_dir() . '/smithy-evolution-'
            . \bin2hex(\random_bytes(8));
        \mkdir($dir, 0700);
        try {
            $callerFile = $dir . '/caller.php';
            \file_put_contents(
                $callerFile,
                "<?php\ndeclare(strict_types=1);\n" . $caller . "\n"
            );

            $revision = 0;
            foreach ($revisions as $label => $model) {
                $revisionDir = $dir . '/revision-' . ++$revision;
                $settings = new CodegenSettings(
                    'Example\\Sdk',
                    $revisionDir . '/sdk'
                );
                (new CodeGenerator($settings, $model))->generateAndWrite();
                $boot = $revisionDir . '/boot.php';
                \file_put_contents(
                    $boot,
                    self::bootstrap($settings->outputDir, $callerFile)
                );

                $process = \proc_open(
                    [PHP_BINARY, $boot],
                    [
                        0 => ['pipe', 'r'],
                        1 => ['pipe', 'w'],
                        2 => ['pipe', 'w']
                    ],
                    $pipes
                );
                $this->assertIsResource($process);
                \fclose($pipes[0]);
                $output = \stream_get_contents($pipes[1])
                    . \stream_get_contents($pipes[2]);
                \fclose($pipes[1]);
                \fclose($pipes[2]);

                $this->assertSame(
                    0,
                    \proc_close($process),
                    "Caller on revision '{$label}':\n{$output}"
                );
            }
        } finally {
            $this->removeDir($dir);
        }
    }

    /**
     * Load the Composer autoloader of this test run, then the PSR-4
     * prefixes of this repository and of the generated client, so the
     * caller runs against this tree.
     */
    private static function bootstrap(
        string $outputDir,
        string $callerFile
    ): string
    {
        $root = \dirname(__DIR__, 2);
        $composer = \json_decode(
            (string) \file_get_contents($root . '/composer.json'),
            true,
            flags: JSON_THROW_ON_ERROR
        );
        $prefixes = ['Example\\Sdk\\' => $outputDir . '/'];
        foreach (['autoload', 'autoload-dev'] as $section) {
            foreach ($composer[$section]['psr-4'] ?? [] as $prefix => $path) {
                $prefixes[$prefix] = $root . '/' . $path;
            }
        }
        $loaderFile = (string) (new \ReflectionClass(ClassLoader::class))
            ->getFileName();

        return "<?php\ndeclare(strict_types=1);\n"
            . 'require ' . \var_export(
                \dirname($loaderFile, 2) . '/autoload.php',
                true
            ) . ";\n"
            . 'spl_autoload_register(static function (string $class): void {'
            . "\n    foreach (" . \var_export($prefixes, true)
            . ' as $prefix => $base) {' . "\n"
            . '        if (str_starts_with($class, $prefix)) {' . "\n"
            . '            $file = $base . str_replace(\'\\\\\', \'/\', '
            . 'substr($class, strlen($prefix))) . \'.php\';' . "\n"
            . '            if (is_file($file)) {' . "\n"
            . '                require $file;' . "\n"
            . '                return;' . "\n"
            . '            }' . "\n"
            . '        }' . "\n"
            . '    }' . "\n"
            . '}, true, true);' . "\n"
            . 'require ' . \var_export($callerFile, true) . ";\n";
    }

    private function removeDir(string $dir): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $dir,
                \FilesystemIterator::SKIP_DOTS
            ),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            if ($file->isDir() && !$file->isLink()) {
                \rmdir($file->getPathname());
            } else {
                \unlink($file->getPathname());
            }
        }
        \rmdir($dir);
    }
}
