---
name: dragon-code-benchmark
description: >-
  Benchmark PHP closures with DragonCode\Benchmark\bench(). Use when comparing implementations,
  interpreting p50, p95 and maximum times, or adding timing budgets and regression checks to tests.
metadata:
  argument-hint: "PHP operation or alternatives, representative input, optional time budget or regression limit"
---

# Compare PHP execution times

Turn a performance question into a reproducible PHP benchmark or test. Report the workload, sample count,
timings in milliseconds and whether the requested limit held. If you did not run the code, say so.

## Workflow

1. Define one operation and a representative input. Check that the alternatives produce equivalent results
   outside the timer. The benchmark discards their return values.
2. Import `use function DragonCode\Benchmark\bench;` and register named closures with `compare()`.
   Keep setup outside the closures unless its cost is part of the question. Use `beforeEach()` for fresh input.
3. Choose warmup and measured rounds. Isolate side effects before repeating a call, including during warmup.
   Use the [PHP examples](examples/code-patterns.md) for a comparison or a test.
4. Reuse the same benchmark for `toData()`, `toConsole()` and `toAssert()`. Start a fresh one for a repeat run.
   Compare before and after under the same conditions. Report noisy or inconsistent results as inconclusive.
5. Choose p50 for typical cost, p95 for slower calls or max for the worst observed call. Check the
   [timing and assertion rules](references/behavior.md) before setting a limit or diagnosing a failure.

## Artifact ownership and configuration

Read the relevant code, tests and runtime settings. Change only requested benchmarks or tests. Leave project
configuration alone. Use snapshot assertions only for requested baseline checks and preserve existing baselines.

## Source use

- Source A · metadata revision 1 (current, no prior revision). Kind `known` — PHP library code.
  Title, locator and code revision `redacted`. Reduced public traceability: source identifiers withheld.
- Use `known` — the reference separates API behavior from interpretation. The examples are original.
- Terms `known` — MIT License. Copies or substantial portions must retain the copyright and permission notices.
  Identifying terms reference and exact notice `redacted`.
- Export restriction `known` — keep source identifiers out of handoffs. Public export remains unresolved
  with the owner because the identifying notice is withheld. Publication requires separate opt-in.
