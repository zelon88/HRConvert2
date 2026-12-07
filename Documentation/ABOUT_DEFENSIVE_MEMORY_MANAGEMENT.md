# 🧠 About Defensive Memory Management: The Character-Buffer Shredding Paradigm

This document serves to provide information, context, engineering intent, & justification for the unusually thorough form of manual memory management that is required for code contained within the HRConvert2 codebase.

---

## 🛠️ Core Infrastructure Specifications

### Legal & Distribution
* **Intellectual Property:** The HRProprietary Engine is Copyright © 2026 by Justin Grimes ([GitHub](https://www.github.com/zelon88)).
* **Licensing Model:** Protected under the strict terms of the **GNU GPLv3 Open-Source License**. Refer to the [Official License Portal](https://www.gnu.org/licenses/gpl-3.0.html) for distribution requirements.

### System Intent
The HRProprietary Engine provides a coherent application environment. It is bundled with an application rather than installed beside one.

| Metric | Minimum Operational Requirements |
| :--- | :--- |
| **Hardware** | Raspberry Pi Model B+ (or any standard x86 / x64 architecture computing platform) |
| **Environment** | Debian Linux + Apache Web Server v2.4 + PHP v8.0 or greater |

> ⚙️ **Core Dependencies:** What the Engine itself needs is `Resources/Engine/depends.php`, and `--setup` installs it with the application's own half. Run `php <entry point> -v` to see what an installation has.

---

## Core Concept
In public-facing, security-focused open-source applications (such as [HRConvert2](https://github.com/zelon88/HRConvert2)), code is frequently executed on untrusted, compromised, or adversarial infrastructure. To mitigate the risk of variable snooping, memory scraping, and unauthorized data retention, this application implements a strict **User-Land Memory Sanitization Paradigm**:

1. **Micro-Scoped Variables:** All short-lived variables utilize `camelCase` naming conventions to explicitly signal restricted lexical scope.
2. **Raw Character Overwriting:** Prior to destroying a variable, string character buffers are physically overwritten with null bytes (`\0`) to wipe the real memory bits from the system heap pool.
3. **Recursive Structure Unpacking:** Arrays and objects are traversed iteratively or via reference unpacking to expose and flatten every leaf node for memory destruction.
4. **Explicit Nullification:** Variables are explicitly mutated to `null` through the reference the function was handed, so a later read of the caller's variable finds nothing.

```php
// Example of the Character-Buffer Shredding Paradigm
$decryptedPayload = decryptData($userInput);
processSecureTask($decryptedPayload);

// Wipe data blocks out of the system heap by reference.
// The first argument decides whether a failure halts. Every target is its own argument.
purgeSensitiveMemory($EnableMemoryProtection, $decryptedPayload);
```

---

## Technical Mechanism
Within the standard Zend Virtual Machine, variables are stored as internal C structures called `zvals` pointing to specific data layouts like `zend_string`. Under ordinary programming paradigms, when a function terminates, its variables naturally fall out of scope and are flagged for recycling by PHP's reference-counting garbage collector.

However, natural garbage collection leaves a critical vulnerability: **the underlying data physically persists in system RAM until that specific heap space (`efree()`) is overwritten by a future memory allocation.**

By passing elements into `purgeSensitiveMemory()`, the engine forces active mutation layers:
* **Byte Flattening Loop:** Modifying elements sequentially by string offset array notation (`$variable[$i] = "\0"`) overwrites the live characters inside the active `zend_string` structure before any cleanup happens.
* **Overwriting pointers:** Setting the mutated variable to `null` forces the underlying `zval` type to `IS_NULL`, safely severing pointers to the scrubbed data buffer.
* **Reference Release:** Calling `unset()` on the loop reference releases the function's own handle. The caller's variable name remains & holds `null`, because a function cannot remove a symbol from its caller's scope.

A condensed copy of the kernel's function follows. `Resources/Kernel/kernel.php` holds the real one, with its logging and recursion bookkeeping.

```php
function purgeSensitiveMemory($FailureIsFatal, &...$variables) {
  $MemoryIsPurged = TRUE;
  foreach ($variables as &$variable) {
    $variableIsDestroyed = FALSE;
    if (is_null($variable)) $variableIsDestroyed = TRUE;
    if (is_array($variable) && !empty($variable)) {
      foreach ($variable as $key => &$subValue) { if (!purgeSensitiveMemory($FailureIsFatal, $subValue)) $MemoryIsPurged = FALSE; }
      unset($subValue);
      $variable = NULL;
      $variableIsDestroyed = TRUE; }
    if (is_array($variable) && empty($variable)) { $variable = NULL; $variableIsDestroyed = TRUE; }
    if (is_bool($variable)) { $variable = NULL; $variableIsDestroyed = TRUE; }
    if (is_numeric($variable)) $variable = (string)$variable;
    if (is_string($variable)) {
      $length = strlen($variable);
      for ($i = 0; $i < $length; $i++) $variable[$i] = "\0";
      $variable = NULL;
      $variableIsDestroyed = TRUE; }
    // An object or a resource has buffers this function cannot write into, so it is dropped.
    if (!$variableIsDestroyed) { $variable = NULL; $variableIsDestroyed = is_null($variable); }
    if (!$variableIsDestroyed) {
      $MemoryIsPurged = FALSE;
      if ($FailureIsFatal) errorEntry('Cannot purge sensitive memory! Execution cannot continue!', 40000, TRUE);
      else warningEntry('Cannot purge sensitive memory! Continuing...'); } }
  unset($variable, $subValue, $key, $i, $length);
  return $MemoryIsPurged; }
```

### Statics

A `static` is a local that keeps its value from one call to the next, for the life of the process. A web request, a command, a worker & an Environment Manager pass are each one process, so whatever a static keeps is gone when that process ends.

A static is never handed to `purgeSensitiveMemory()`. Purging it empties it, so the next call finds nothing kept & does the work again. Until v4.2.4 `verifySystemdRun()` purged the three statics holding its probe, so a probe its comments said ran once per request ran before every conversion. Linter check twenty five reports a function that purges a static it keeps.

So a static holds only what is worth keeping & is not secret, such as a status word, a path, a program's name or an answer about the host. A secret, a key or anything a user supplied is never kept in one, because nothing ever shreds it. Each static says beside it what it keeps & for how long.

The answers of the policy checks are kept in one place, the Engine's `policyAnswerMemory()`, which also decides when a kept answer is used. An application's own policy check keeps no static of its own.

### Shredding A Chunk

From v5.1.0 the Encryption Core shreds each 64 KiB chunk it is done with through `shredEncryptionBytes()`, which hands the buffer to sodium's `sodium_memzero()` before `purgeSensitiveMemory()` sees it. The byte by byte loop above takes about half a millisecond for 64 KiB, which is twelve times what sealing the chunk takes, & a file passes several chunk buffers for every 64 KiB it holds.

`sodium_memzero()` overwrites the buffer in place in one call where nothing else holds it, & leaves the variable `NULL`, so the purge each function ends with still runs & finds nothing to do. A buffer another variable shares is not overwritten, because that variable still needs it, & is shredded where its last holder lets it go. The loop above copies a shared buffer before it overwrites the copy, so it shreds nothing the other variable holds either. The Encryption Core runs only where sodium is loaded, so it never needs the loop for a chunk.

---

## Threat Model & Risk Analysis

The efficacy of this defensive paradigm depends entirely on the sophistication of the attacker and the integrity of the underlying PHP interpreter runtime.

### 🛡️ What it Protects Against: The Infected Server
* **Threat Profile:** A standard, legitimate PHP environment that has been sophomorically compromised via a typical web shell, localized rootkit, or shared hosting state leakage.
* **Attacker Tactics:** Interrogating `/proc/$PID/mem`, dumping core files during unhandled application exceptions, or scraping unallocated heap space.
* **Paradigm Success:** **Highly Effective.** By explicitly overwriting the underlying character buffers before dropping pointers, the temporal window of raw exposure is compressed down to milliseconds. An attacker dumping memory right after the function exits will find only empty null bytes inside the recycling pools.

### 🛑 What it Cannot Protect Against: The Custom Honeypot & Copy-on-Write Ghosting
* **Threat Profile:** A professionally crafted, adversarial environment running a custom-compiled, maliciously modified PHP binary, or scripts using extensive string aggregation techniques.
* **Attacker Tactics:** Hooking directly into the Zend Engine source code (e.g., `ZEND_ASSIGN` opcodes or `zval` memory allocation routines inside `zend_execute.c`), or scraping standard intermediate string fragments abandoned during multi-variable loop transformations.
* **Paradigm Failure:** **Inapplicable.** Because the adversary controls the C-level source code of the execution engine itself, they sit beneath the software logic layer. The exact millisecond your PHP code assigns a sensitive value, the modified binary mirrors it to an external endpoint before the next block can execute.

---

## 🌍 Real World Application

The threat model above is abstract by necessity. This section records cases where a real,
published vulnerability let us measure what this paradigm actually bought us. Each one is
written up after the fact, with the parts it did not help stated as plainly as the parts it did.

### php2shell — CVE-2026-109618 & CVE-2026-109619

**What it was.** In October 2026 PHP shipped emergency patches for a set of flaws collectively
called php2shell. An attacker sends a crafted `multipart/form-data` upload sized to exceed
`memory_limit` while PHP is parsing it. The resulting out-of-memory fatal aborts the request
before worker cleanup runs, leaving engine-global pointers stale. The worker is reused for the
next request, the attacker's data reclaims the freed allocation, and follow-up requests turn
that into memory disclosure and then code execution. No authentication is required and no
application flaw is involved. Every PHP back to 5.4 was affected, with `mod_php` carrying the
greatest risk. Fixed in 8.5.12, 8.4.27, 8.3.36 and 8.2.35.

**Why it is a fair test of this paradigm.** One of the four underlying bugs is a *process
memory disclosure*: a freed allocation is read back as live data and returned to the attacker
in a response cookie. That is precisely the exposure this entire paradigm exists to reduce.
The question is not theoretical for an application whose workers hold other people's uploaded
file contents, filenames and paths.

**What the shredding paradigm does for us here.**
* It reduces the **yield** of the disclosure. A value that was overwritten byte by byte and
  released at the end of the function that used it is less likely to still be readable in a
  freed chunk when an attacker reclaims one.
* It shortens the **window**. Convention five requires a lower case variable to be destroyed
  immediately after the code that needed it, rather than at the end of the request. The
  smaller that window, the smaller the chance an interesting value is resident when a leak
  fires.
* It limits the **surface**. Convention four keeps user data in narrow scope, so there is less
  of it alive at any moment than in an application that keeps request state in globals.

**What it does not do, and this is the important half.**
* It does **nothing** against the execution half. The use after free and the type confusion
  corrupt the engine's own allocator and structures. No amount of userland discipline prevents
  an engine level use after free, and once code execution is achieved the shredding is moot
  because the attacker is running code of their own.
* The benefit is **probabilistic, not a guarantee**. This is the Copy-on-Write Ghosting
  limitation named in the threat model above, met in the wild. PHP copies and interns strings,
  so one logical value may exist in several places & `purgeSensitiveMemory()` clears only the
  reference it was handed.
* It does not reduce exposure of anything held for the life of a request. `$SecretKey` is the
  one documented exception to the paradigm. It is purged where it is generated, but it is a
  global & is read throughout a request for the startup key HMACs. Under a memory disclosure
  bug it is the single most valuable thing in worker memory. An operator who believes an
  instance was reachable before patching should rotate the install secret first.

**The verdict for this case.** The paradigm is a layer that narrows what an attacker gets out
of a leak. It is not a mitigation for the vulnerability & it is no substitute for patching
the interpreter. Both statements are true at once, and writing down only the flattering one
would make this document useless the next time somebody asks.

**What HRConvert2 did about it.** Nothing in the application, because there was nothing in the
application to fix. The official image tracks a floating `php:8.5-apache-bookworm` tag, so a
rebuild collects the patched interpreter. The third related flaw, CVE-2026-115560, requires an
application to switch `session.serialize_handler` back to `php` with `ini_set()` before
`session_start()`. This application starts no PHP session anywhere & never changes that
handler, so it does not meet the preconditions.

---

## Cost-Benefit Engineering Summary

### Benefits
* **Defense-in-Depth:** Assumes the hosting environment is fundamentally leaky or flawed.
* **Hardened Ephemeral States:** Dramatically shrinks the time window during which cryptographic keys, decrypted payloads, or private data sit exposed in the system heap.
* **Isolated Memory Footprints:** Synergizes perfectly with ephemeral CLI micro-services (like `scanCore.php`) where hard OS-level process isolation destroys all residual heap space instantly upon execution termination.

### Costs
* **Performance Overhead:** Continuous manual manipulation of character sequences, array expansions, and structural inspections increases execution footprints.
* **Code Verbosity:** Drastically inflates file line counts and challenges standard readability paradigms, requiring outside open-source contributors to strictly match the paradigm.

---

## Architectural Verdict
Explicitly shredding character buffers before unsetting variable structures provides a valid, battle-tested baseline defense layer against basic local memory dumps on typical Linux servers. However, it respects the fundamental laws of computing security architecture: **if the adversary controls the runtime binary, the defense layers collapse.** No user-land language syntax can out-maneuver a compromised engine.

***
*Document generated for architectural reference in open-source development.*
