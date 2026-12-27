# Timing and assertion rules

## API behavior from Source A

### Register cases

Use the Composer autoloader with PHP `^8.3` and `mbstring`.
The namespaced `bench()` helper creates a fresh `Benchmark` instance.

- Pass positional or named closures to `compare()`, or pass one array of closures keyed by integer or string.
  Use first-class callable syntax if the function accepts the supplied arguments. Otherwise wrap it in a closure.
- Each call merges by key. Reusing a key replaces the case in place. Two separate positional calls both start
  at key `0`. Use stable, distinct names to retain both cases.
- A non-closure in an array raises `ValueIsNotCallableException` and leaves prior registrations intact.
  An unsupported argument passed directly raises `TypeError`.

### Follow one run

The default is 100 measured rounds and no warmup. Explicit counts use their absolute value with a minimum of
one. Both `warmup()` and `warmup(0)` set the warmup count to one. Omit the call for zero warmup.

Pass a closure to each hook method. Registering another closure for the same hook replaces the first.

| Method         | Arguments received by the closure | When it runs                                      |
| -------------- | --------------------------------- | ------------------------------------------------- |
| `before()`     | `$key`                            | Once per case before any rounds start.            |
| `beforeEach()` | `$key, $iteration`                | Before each call. Return the input for that call. |
| `compare()`    | `$iteration, $prepared`           | Once per case per round. Only this call is timed. |
| `afterEach()`  | `$key, $iteration, $ms`           | After each successful call, including warmups.    |
| `after()`      | `$key`                            | Once per case after all rounds finish.            |

`$prepared` receives the return value of `beforeEach()` or `null` if no setup hook is set.
Every round visits each case once. The starting case rotates each round and resets at the measured phase.
Iteration numbers start at 1 and continue across phases. Only measured rounds contribute to the results.
An exception interrupts the run and propagates. Remaining hooks can be skipped. The next attempt starts over.

### Read one set of samples

The first output call measures the cases. Later calls reuse the results until a successful change to cases,
hooks or counts. Changes during a run apply to the next run. Changing `snapshots(directory: ...)` only resets
the assertion service.

| Method        | With cases                                                          | Without cases                   |
| ------------- | ------------------------------------------------------------------- | ------------------------------- |
| `toData()`    | Keyed array of read-only `ResultData` objects in registration order | `[]`                            |
| `toConsole()` | Writes a table to standard output on every call and returns `void`  | Prints an informational line    |
| `toAssert()`  | Returns chainable assertions over all cases                         | Throws `NoComparisonsException` |

Each row contains `sampleCount`, `p50->time`, `p95->time` and `max->time`. All times are in milliseconds.
The percentiles use linear interpolation at zero-based position `(n - 1) × p` in the sorted samples (type 7),
where `n` is the sample count and `p` is 0.50 or 0.95.
For 2 and 8 ms, p50 is 5 ms, p95 is 7.7 ms and max is 8 ms.
Console columns stay in registration order. The `order` row ranks raw p50 values from fastest to slowest.
Displayed times use rounded ns, µs, ms or s.

### Check a limit

- `toBeP50Time()`, `toBeP95Time()` and `toBeMaxTime()` accept inclusive `from` and `till` bounds in ms.
  By default the minimum is zero and there is no maximum. A single positional value sets the minimum.
  Each check stops at the first violating case with an `AssertionError`.
- `toBeRegressionTime(max: 10)` allows p50 up to 110% of its saved value for each case. Only this method
  uses snapshot storage. The default directory is `.benchmarks` under the working directory.
- The directory, caller file and line, and case key identify the baseline. A missing baseline stores the
  current p50 and skips comparison for that key. Later checks preserve the saved value on success and failure.
  Changing the working directory, moving the call or renaming a case can select a new baseline.

## Practical guidance derived from Source A

- Use raw data for close results. Two identical displayed medians can have different ranks. With one sample,
  all three metrics coincide. Collect more samples before drawing conclusions about the tail.
- Pair a median regression check with a p95 ceiling when slow calls matter. Confirm the baseline already
  existed before reporting a pass. Keep the workload and environment stable across runs.
- Treat a snapshot `RuntimeException` as a storage or format problem. Check directory access, hard-link
  support for new files and whether the snapshot is a regular file. Preserve damaged or legacy files for explicit
  migration. The reader expects version 1 JSON with metric `p50`, unit `ms`, method `type7` and finite,
  nonnegative numeric `time`.
