# Codegen output

This directory contains the inputs and utilities used to generate the
committed PHP snapshots under `codegen-output`.

Regenerate all committed PHP output from the repository root:

```console
composer codegen-output
```

Check that the output is current without modifying it:

```console
composer codegen-output:check
```

## AWS error factory

`AwsErrorFactoryIntegration.php` gives each AWS protocol test service
exception a `fromAwsError()` factory through the `serviceExceptionMembers()`
codegen hook, so unmodeled errors keep the service type.

## Trimmed client

The committed model at `models/trimmed-client.json` contains three operations.
The output selects only `GetPet` to demonstrate that code generation retains
its reachable shapes, errors, and waiter while omitting artifacts used only by
`ListPets` and `DeletePet`.

## RPC v2 CBOR

The committed model at `models/rpcv2-cbor.json` is a projection of:

- Smithy CLI version `1.73.0`
- Maven artifact
  `software.amazon.smithy:smithy-protocol-tests:1.73.0`
- Service `smithy.protocoltests.rpcv2Cbor#RpcV2Protocol`

To update the committed model, run the projection:

```shell
smithy build \
    --config tools/codegen-output/smithy-build.json \
    --projection rpcv2-cbor \
    --output build/codegen-output/smithy
```

The projected JSON AST is written to:

```text
build/codegen-output/smithy/rpcv2-cbor/model/model.json
```

Review the model diff, then replace `models/rpcv2-cbor.json` and regenerate
the PHP output. The `build` directory contains transient files and is
excluded from Git.

## RPC v2 JSON

The committed model at `models/rpcv2-json.json` uses the same Smithy CLI and
Maven artifact versions as the RPC v2 CBOR model. It projects service
`smithy.protocoltests.rpcv2Json#RpcV2JsonProtocol`.

To update the committed model, run:

```shell
smithy build \
    --config tools/codegen-output/smithy-build.json \
    --projection rpcv2-json \
    --output build/codegen-output/smithy
```

The projected JSON AST is written to:

```text
build/codegen-output/smithy/rpcv2-json/model/model.json
```

## Query-compatible services

The committed models `models/aws-json-1-0-query-compatible.json` and
`models/rpcv2-cbor-query-compatible.json` hold the services marked with
`aws.protocols#awsQueryCompatible`, plus the RPC v2 CBOR service without it.
They come from Maven artifact
`software.amazon.smithy:smithy-aws-protocol-tests:1.73.0` and the Smithy CLI.
No PHP is generated from them. The protocol tests load them through the
dynamic client.

To update a model, run the projection:

```shell
smithy build \
    --config tools/codegen-output/smithy-build.json \
    --projection aws-json-1-0-query-compatible \
    --output build/codegen-output/smithy
```

Use `--projection rpcv2-cbor-query-compatible` for the CBOR model. The projected
JSON AST is written to `build/codegen-output/smithy/<projection>/model/model.json`.
