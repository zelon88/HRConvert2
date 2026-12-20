The HRProprietary Engine's own tests, the library they share & the two runners that contain them, from v4.3.1.

None of this is part of an installation's work. Nothing here is loaded by the Engine or by an application, & the code
checkers do not lint it, because a harness is not application code. Documentation/ABOUT_QUALITY_CONTROL.txt says why,
& --About The Engine's Tests-- there says how a suite is kept from ever touching a machine that matters.


HOW TO RUN THEM.

As root, from the root of the application under test, inside bubblewrap, which is one of the Engine's own dependencies.

  cd /path/to/the/application
  sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_events-cli.php

Every suite is run the same way. Each tests the tree it is run from, & stops before it runs anything where that tree, or
anything else this machine has, could be written. A suite handed the path of a tree tests that tree instead, & it must be
the root it is run from, because a suite finds its library by the folder it is run in.

The kit is not an application, so assemble the Example first, from the root of the kit, & run the suites from there.

  bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder

test_starter-cli.php is the Engine's acceptance test, from v4.3.2. It installs the Starter, so it is run from the Starter's
assembly, & inside contained-install.sh rather than contained.sh.

  bash Documentation/Build/Tests/assemble-example.sh /path/to/another/new/folder Starter
  cd /path/to/another/new/folder
  sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_starter-cli.php

An application built on the Engine carries this folder with the rest of Documentation, so its developer runs these rather
than writing their own.


WHAT IS HERE.

  testlib-cli.php                    The library every suite loads first. It refuses to run anywhere but inside contained.sh,
                                     or contained-install.sh for a suite that installs, hands a suite every path it writes, &
                                     lifts real functions out of the tree under test.
  contained.sh                       Runs a command in bubblewrap, with everything this machine has mounted bound read only,
                                     two scratch filesystems in memory & no network. Root inside, because what is tested is root's.
                                     From v5.0.1 its /tmp is open to every account, as a real one is, so ScanCore's own test,
                                     which scans as nobody, runs inside it too.
  contained-install.sh               contained.sh with an installation's folders in memory as well, /DATA & /var/www/html, for
                                     a test that installs & runs a whole application. Both folders must exist on this machine,
                                     & an empty one is enough. Nothing is ever written to either.
  assemble-example.sh                Assembles one of the kit's examples, the Example or the Starter, into an application. It
                                     copies & removes nothing.
  test_events-cli.php                The Event Core, held to every rule it has. It loads the tree's own core.
  test_events_load-cli.php           What engine.php does where the Event Core is not ready, with the kernel's loader a stand-in.
  test_events_engine-cli.php         The kernel loads the real Event Core by the path engine.php names, & events are kept & read back.
  test_kernel-cli.php                An application's argument, sanitizePath(), printableText(), a worker of the application's own
                                     & a file the kernel opens. Handed an earlier Engine's tree as well, it holds sanitize(),
                                     sanitizeString() & the Workflow Core's printableWorkflowText() to that Engine's.
  test_kernel_without_engine-cli.php What the kernel says where the Engine cannot run, & where an installation is beside it.
  test_install-cli.php               -fp installing a release into Application, with a rename, a removal or a mode failing where a
                                     check needs one to. Nothing is removed from Application before the new one is in place.
  test_schedule-cli.php              A command an application puts on a schedule: what a timer may be named, the record it is
                                     held to, the two units written for it, how they are installed, & what systemd is asked.
  test_quarantine-cli.php            The Quarantine pipeline & the kernel's enterFolderWithoutFollowing(), with a race or a fault
                                     made to happen where a check needs one.
  test_starter-cli.php               The Engine's acceptance test. It installs the Starter, the smallest application the Engine
                                     runs, & runs --config --repair, -v, -h, -fp & its command, its Environment Core gone as well.
                                     From v4.3.4 it runs the Starter in strict contract mode, & with two values left out.
  test_identity-cli.php              How the kernel names the account running it, & what decides about root by that: the tree
                                     check, root's home, the folders root holds, the sweep, the Dependency Core's scratch folder &
                                     the loader -fp writes. A second PHP runs without posix & without /proc, & the tree's entry
                                     point is run as root that way. No whoami, id or getent may run.
  test_depends-cli.php               The dependency manifest, read by the Dependency Core's own functions, & every program
                                     the Engine runs by name, which its half must declare. Every program a pipeline runs,
                                     itself, through a shared module, an Engine function or ScanCore, which it must declare.
                                     Type system & Programs, through the Dependency Core's own functions, with a stand-in
                                     saying what is installed. Nothing is installed or removed & no package manager runs.
                                     From v5.1.0, what an install of a subsystem covers from another.
  test_approvals-cli.php             The dependency approval records, from v5.1.0, as the Dependency Core reads &
                                     judges each, held to the approvals tool's --states on records written to be hard to read
                                     & on every record in the tree, & to its labels, its dates & Python's whitespace. What a
                                     record lets the Pipeline Core offer & run, with --Require Current Dependency Approvals--
                                     TRUE & FALSE, the warnings, --setup --check-depends' table & -v's section.
  test_gate-cli.php                  The Gate Core, from v5.1.0: each block alone, at the edge of each rule & past
                                     the budget, what a gate program declares, the allowlist, loading, refusing & what -v reports,
                                     & gateUpload() with each verdict, over programs it writes. The Pipeline Core's
                                     readPipelineGates(), judgeInputAtGate() with & without a Gate Core, & runConversion() handing
                                     a candidate the copy a program rewrote, refusing, trying the next & raising 34011.
  test_contract-cli.php              Strict contract mode: the six values, what sets one in a contract's text, & an Engine that
                                     does not start without one. Each code checker's check named strict, run as a program from
                                     folders the suite writes, must name exactly what the Engine names.
  test_pages-cli.php                 The Page Core, from v5.0.0, against interfaces it writes: names, the contract's pages &
                                     assets, the interface, language & color ladders, inheritance from the base, exact versions,
                                     building a page, the interfaces a page offers, the provenance log, component markers & what
                                     -v reports.
  test_storage-cli.php               The Storage Core, from v5.0.0, against libraries it makes:
                                     names, folders, ranges, the libraries an administrator lists & every one refused, spaces &
                                     who may write them, links that lead out of a space, nothing replaced, copies, the quota &
                                     the reserve, the trash & a tampered record, who added what to a shared library & who
                                     may delete it forever, sweeps, removals, a request's fields & -v. From v5.1.0,
                                     libraries at the install level: the record of the keys each needs, an upload encrypted,
                                     a file read & copied in & out, & --storage --encrypt, with a page changing, taking,
                                     swapping or deleting a file at the moment it is encrypted, a run killed or stopped at
                                     each moment that matters, & what it left put back by the next run & by a sweep.
                                     Personal libraries at the user level: the record of each space's keys,
                                     a file written, read, listed & copied in & out with a user's keys, locked &
                                     sign-in-again, each space's own lock held against a page & a sweep, & what a space held
                                     sealed with its user's key a little at a time, in folders & in the trash, by a walk in
                                     the order of the bytes of its names that stops when its time runs out & goes on after a
                                     name that is gone, begun again by a write at another level, & --storage --encrypt keeping
                                     what a user's key sealed. A level each user chooses: EncryptionUpTo
                                     read & refused, each space's Level held between its library's Encryption & its
                                     EncryptionUpTo, a record that cannot be read or is a link read as the highest, every record
                                     written whole, the level action & the levels a library offers, writes held where a recovery
                                     key is required, a space converted at the level its user chose, & --storage --encrypt by
                                     space. A listing that finds a plain file in a space recorded as
                                     converted: the record let go & warned of once, & the space converted again, the folder
                                     listed the only one looked in, & nothing let go for a file with a second name, a damaged
                                     file, a folder on another disk, writes held, a record of keys that cannot be read, a space
                                     at none or a shared library, or where the record cannot be let go, which is warned of.
                                     Sealed names: each sealed under its folder's IV, which no listing shows, a
                                     name of more than 127 bytes refused, a copy, a rename, a move, the trash & a restore each
                                     sealing anew, a search that finds a name as its user sees it, an IV that is damaged or was
                                     never whole made anew & a whole one never replaced, a name a locked key sealed listed as it
                                     is on the disk & neither moved, copied nor put back until the key is unlocked, the walk
                                     & --storage --encrypt sealing what was plain, in the trash & its records too, a listing
                                     that finds a plain name, a space lowered to none, & a space unavailable while the data key
                                     its names need is missing. The rules for organizing files: each kept as its folder's names
                                     on the disk, the first that matches deciding, a file moved or copied & trashed, a rule whose
                                     folder is gone, rules that are not whole, & each new field read whole or not at all.
  test_encryption-cli.php            The Encryption Core, from v5.1.0: the format, read back by an opener of the
                                     suite's own, files of every length that matters, ranges, a file damaged, cut, spliced or
                                     swapped, what a stored file is taken for, short reads, shredding, & the data key made,
                                     kept, repaired & refused in a Secrets the suite makes, with another command taking the
                                     name, or a group or a mode not given, at the moment that matters. A user's key
                                     wrapped under a password & refused under any other, a cost below the floor
                                     refused, recovery keys written & read back typed every way a user might, sealed boxes, a
                                     sign in's ring of keys, & a file encrypted again from one key to another. A ring
                                     holding a key whose identifier is only digits. Sealed names, each opened with sodium
                                     alone & a base32 reader of the suite's own: RFC 4648's own
                                     examples, every spelling that is not the core's refused, a name key's halves, a name sealed
                                     the same way each time under one IV & another way under another, its length, the longest,
                                     what is never taken for a sealed name, & a folder's IV.
  test_userkeys-cli.php              Each user's own key, from v5.1.0, through the Authentication Core's own functions
                                     against accounts it makes: a key given as a user signs in, & only where a library is at
                                     the user level, kept by the sign in & by each exchange of its key, wrapped again by a new
                                     password & by a change cut short, locked by a reset & by --account --password, a recovery
                                     key made, refused & used, & a record of keys that cannot be read, never written over.
                                     Every key it is handed is opened again with sodium alone.
                                     --Recovery Keys-- read, required & forbidden, what a sign in lets go & when it mails its
                                     user, & a key whose identifier is only digits kept by a sign in & an exchange. The terms
                                     of service & the privacy policy: each document read, refused or offered,
                                     the hash a user agrees to, an account made & signed in only once it agrees, agreeing again
                                     once a document changes or once only, a document that cannot be read, what root's -v judges
                                     the web server account may read, & what a wrong password learns, which is nothing new.
                                     From v5.1.1ur, the limit on attempts, what an attempt that did not fail takes back, & an
                                     attempt whose record cannot be opened, which is refused. From v5.1.1ur, a trade asked again
                                     with its number, & a pass for an upload, each request's $_FILES & start made up, & a pass
                                     given before its account is disabled or takes a new password, which signs nothing in.
  test_limits-cli.php                The limits a command runs under, from v5.0.0: a command a user scope holds, run for real
                                     through a stand-in systemd-run, & the time limit, whether sandboxCommand() built a
                                     sandbox & what sandboxWasBuilt() keeps, the LibreOffice module's command with & without
                                     one, the OCR page split refused, Identify's watchdog leaving nothing running, & the three
                                     sweeps --File Deletion Age Threshold-- decides, which sweep nothing at 0.

The library, both runners, test_events-cli.php & test_kernel-cli.php were HRProtect's, from its v0.0.7. test_events_load-cli.php
is HRProtect's suite of that name for the Engine's copy of its functions. The rest are the Engine's own, from v4.3.1.
test_install-cli.php is from v4.3.2. So are test_schedule-cli.php, the Engine's half of HRProtect's suite of that name, &
test_quarantine-cli.php, HRProtect's suite of that name with a section of the Engine's own. test_starter-cli.php is the
Engine's own, from v4.3.2. test_identity-cli.php is the Engine's own, from v4.3.3. test_depends-cli.php &
test_contract-cli.php are the Engine's own, from v4.3.4. test_pages-cli.php & test_storage-cli.php are the Engine's own, from
v5.0.0, HRCloud3's suites for the Page & Storage Cores, & no example of the kit carries either core yet. test_limits-cli.php is
the Engine's own, from v5.0.0. test_approvals-cli.php is the Engine's own, from v5.1.0. So is test_gate-cli.php, written for
the Gate Core from the parts of HRConvert2's own gate suite that need none of its gate programs. test_encryption-cli.php &
test_userkeys-cli.php are the Engine's own, from v5.1.0, HRCloud3's suites for the Encryption Core & for each user's own key.


WHAT HAS BEEN RUN.

Each has been run from the root of the Example, assembled from the v5.1.3 kit, inside contained.sh, with PHP 8.3.6.

  test_events-cli.php                440 checks, every one passed.
  test_events_load-cli.php           27 checks, every one passed. Four planted faults in engine.php, each failed it.
  test_events_engine-cli.php         17 checks, every one passed.
  test_kernel-cli.php                170 checks, every one passed. 172 with the v4.3.0 kit named as the earlier Engine.
  test_kernel_without_engine-cli.php 11 checks, every one passed. Two planted faults in the kernel, each failed it.
  test_install-cli.php               69 checks, every one passed. Five planted faults in the Setup Core, each failed it. From
                                     v5.1.0 two more, a retired path looked for, & a name that only begins like one left out,
                                     each failed it. From v5.1.2, 72, & two planted faults in Part 17, edge fetching master &
                                     a tag that lost its v, each failed it.
  test_schedule-cli.php              201 checks, every one passed. Four planted faults in the timer functions, each failed it.
                                     From v5.1.0 four more, a last run of n/a kept, a result longer than systemd writes kept, a
                                     status of four digits kept, & the service asked under the timer's name, each failed it.
  test_quarantine-cli.php            176 checks, every one passed. Four planted faults in the pipeline, each failed it. Three
                                     survived HRProtect's checks, & its section 21 holds what kills each.
  test_starter-cli.php               36 checks, every one passed, from the Starter's assembly inside contained-install.sh.
                                     Three planted faults, two in the Engine & one in the Starter, each failed it. Five more
                                     in strict contract mode, from v4.3.4, each failed it. Its first run at v5.0.1 found
                                     ScanCore v2.0.0's files writable by root's group, as GitHub's tarball of the tag holds
                                     them, & root refused the copy with 28008 until each was given the mode the rest have.
                                     From v5.1.0 three more, a bootstrap script that is not shipped refused, or counted as a
                                     pin that failed, & --check-depends said to be --pipeline's, each failed it. From v5.1.2
                                     two more, an Engine pin & an application pin each left behind, each failed it.
  test_identity-cli.php              50 checks, every one passed, from the Example's assembly & from the Starter's. Twenty
                                     planted faults in the kernel, engine.php & the Setup, Dependency & Environment Cores, each
                                     failed it. Its Part 9, repeated by hand on v4.3.2, found root without posix running a tree
                                     another account could change.
  test_depends-cli.php               97 checks, every one passed, from the Example's assembly, & 94 from the Starter's, which
                                     ships no ScanCore. Twenty six planted faults in the Dependency Core, both halves of the
                                     manifest, six pipelines & engine.php, each failed it. Its first run found the Document
                                     pipeline running xpstopdf, which nothing declared. From v5.0.0 two more, the ScanCore
                                     pipeline & the manifest each looking where ScanCore was, each failed it, & its first run
                                     at v5.0.0 found Identify starting its command with exec, which the Shell's entry did not
                                     name among its builtins. From v5.0.1 four more, ScanCore's pipeline leaving out Git &
                                     then Curl, the manifest losing PHP Zlib, & the suite not knowing runShellCommand(), each
                                     failed it. The last is how ScanCore v2.0.0 first failed it. From v5.1.0 HRConvert2 ran it
                                     from its own root, & thirty planted faults in the Dependency Core, the Engine's half & what
                                     an install of a subsystem covers each failed it, one of them a list of missing programs
                                     named as before. Its first run there found the Dependency Core running apt-cache, which the
                                     Engine's half did not declare.
  test_contract-cli.php              34 checks, every one passed, from the Example's assembly & from the Starter's. Nineteen
                                     planted faults, ten in engine.php & nine in the two code checkers, each failed it.
  test_pages-cli.php                 54 checks, every one passed, from the Example's assembly & from the Starter's.
  test_storage-cli.php               237 checks, every one passed, from the Example's assembly & from the Starter's. One
                                     planted fault, the trash lifetime's warning naming HRCloud3's label again, failed it.
  test_limits-cli.php                31 checks, every one passed, from the Example's assembly & from the Starter's. Fifteen
                                     planted faults in engine.php, the Resource Manager, the LibreOffice module & the OCR &
                                     Identify pipelines, each failed it. The first, a user scope's variables written after
                                     timeout, is the fault HRConvert2's copy carries, & it failed with 127.
  test_approvals-cli.php             102 checks, every one passed, from the Example's assembly & from the Starter's, with
                                     Python 3.13 running the approvals tool. HRConvert2 ran it from its own root, & thirty seven
                                     planted faults, in the Dependency Core, the Pipeline Core, engine.php & the approvals tool,
                                     each failed it, three of them the tool's. A short year read as a date survived its first
                                     run, because no date it tried was short, & one now is. -v, read by eye, showed a name as
                                     long as its column run into what followed it, & the suite holds that too. Its check 3.4
                                     reads the approvals tool's own plan of each record, because the Starter's records hold
                                     sections its manifest does not plan, which --check is not asked about, & a --check that
                                     said nothing of one record failed it. From v5.1.0 two more, a refresh & a --readme each
                                     writing over what the manifest does not hold, each failed it.
  test_gate-cli.php                  149 checks, every one passed, from the Example's assembly & from the Starter's.
                                     HRConvert2 ran it from its own root, & sixteen planted faults, ten in the Gate Core & six in
                                     the Pipeline Core, each failed it. They are the faults of those two files HRConvert2's own
                                     gate suite was held to.
  test_encryption-cli.php            94 checks, every one passed, from the Example's assembly & from the Starter's.
  test_userkeys-cli.php              60 checks, every one passed, from the Example's assembly & from the Starter's. From
                                     v5.1.1, 65 from the Example's, & three planted faults in its two new parts each failed it.
                                     From v5.1.2, 65 from the Starter's as well.

ScanCore's own scancore-check-cli.php & scancore-test-cli.php have been run from its folder in the Example's assembly,
inside contained.sh, from v5.0.1. Every check passed, & all 98 cases. With /tmp writable by root alone, as contained.sh left it
until v5.0.1, the test could not make its scratch folder & stopped.

Run anywhere but inside contained.sh, each stops before it runs anything, & says why.


WHAT IS NOT CHECKED.

Nothing here has run under a systemd that is running, & no unit has been loaded, enabled or started by one.
Nothing here reaches a network. A test that would need one is a test this folder does not hold.
Nothing here has been run on a machine that matters.
