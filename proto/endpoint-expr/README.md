# Endpoint Expr prototype benchmark

Prototype only. Compares the bytecode VM, lowered closures
(`src/Client/Endpoint/Expr/ExprLowering.php`) and emitted PHP source
(`SourceEmitter.php`) on the S3 and STS `endpoint-bdd-1.json` models.

```
php proto/endpoint-expr/generate.php <dir>          # writes generated classes
php proto/endpoint-expr/run.php <dir> 15 5 100000   # cold runs, warm runs, calls
```

Models come from a checkout of aws/aws-models (`AWS_MODELS_DIR`). Each
measurement runs in a fresh `php -n` process. `bench.php` documents the modes.
The scripts are not part of phpstan's configured paths.
