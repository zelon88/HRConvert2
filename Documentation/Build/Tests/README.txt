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

HRDyno runs every one of them from the root of the kit, in memory, each from the example it names. It finds them in this folder &
reads how each is run from its header, so a suite's header keeps its first sentence, the command that runs it & the assembly it
needs. See Example/HRDyno/Documentation/ABOUT_HRDYNO.txt.

  sudo bash Example/HRDyno/hrdyno-start.sh --test

An application built on the Engine carries this folder with the rest of Documentation, so its developer runs these rather
than writing their own.

A suite that passes says it found nothing, & not that it could have. engine-plant-faults.py, in the folder above, plants the
faults engine-faults.txt declares, one at a time in a copy of the tree, & says whether the suite each names caught it, from
v5.2.1. ABOUT_QUALITY_CONTROL.txt has the rest.

  sudo python3 Documentation/Build/engine-plant-faults.py --suite=test_storage


WHAT THEY NEED OF THE HOST.

Each suite says what it lacks & stops with STOPPED. & exit status 4, or fails the one check that needs it & says why, from v5.1.8.
Until then a host that lacked one of these failed checks that said nothing of it. Purple_Team NCR-0034.

  PHP 8.1 or later, its command line, with posix & tokenizer, which every distribution's php-cli brings or requires.
  PHP's mbstring, for test_userkeys, test_administration & one check of test_kernel. The Engine asks an installation for it as well.
  PHP's xml, for the twelve checks of test_gate that read XML, each of which says so without it.
  PHP's sodium, pcntl & zlib, for the suites of encryption, accounts & storage. Ubuntu & Debian build all three into php-cli.
  Python 3, for test_approvals, test_checkers & test_contract, which run the shared checkers.
  bubblewrap, for every suite, & util-linux's setpriv, for those that run a sandbox as another account.
  util-linux's setsid, bash & stty, for test_looking_glass, which watches a command on a terminal of its own.
  A machine with little else to do, for test_listener, test_looking_glass, test_scans & test_budgets, because a listener lets no job in on a busy one.
  Each waits up to five minutes for it to be quiet, & where it is not says so & ends with 75. The same command passes once it is.
  ClamAV, for test_scanners, which asks it with signatures of its own. 7-Zip, for the 7z it makes, without which a NOTE line says so.
  git, for the check of test_checkers that asks engine-changelog.py about a repository. Without it that one is skipped, & a SKIP line says so.
  A web server's account, www-data, for the suites of encryption, accounts & storage, & for every suite that installs.
  AN ACCOUNT THAT MAY BUILD A SANDBOX inside the runner, for test_sandbox_root, as nobody, & for test_pdf_pages, test_sessions, test_scans,
  test_scanners, test_sweeps, test_budgets, test_tool_folders, test_container & HRDyno's test_dyno_engine, as the web server's account.
  Ubuntu 24.04 denies one that no AppArmor profile speaks
  for every capability in a user namespace it makes, & then bubblewrap says  loopback: Failed RTM_NEWADDR: Operation not permitted .
  An installation is given a copy of bubblewrap & a profile of its own by -fp, & a suite in the runner cannot be. On such a host a
  suite is run under a profile that lets an account make one, as REL-HRProprietary-v5.1.6 records for test_sandbox_root:
    sudo systemd-run --scope --quiet -- aa-exec -p flatpak -- bash Documentation/Build/Tests/contained-install.sh php <the suite>
  /DATA & /var/www/html, empty folders are enough, for contained-install.sh to mount over.


WHAT IS HERE.

  testlib-cli.php                    The library every suite loads first. It refuses to run anywhere but inside contained.sh,
                                     or contained-install.sh for a suite that installs, hands a suite every path it writes, &
                                     lifts real functions out of the tree under test. From v5.1.8 it installs & serves an application
                                     for a suite, & says what an answer's headers lack of Documentation/Build/engine-headers.txt.
  testtools-cli.php                  What the suites that ask every pipeline for something share, from HRConvert2 v4.5.1: a stand-in for
                                     each tool, the files a session holds, one request for each kind of thing a tool is run for, & the
                                     settings an installation is given. It is no suite. test_tool_folders, test_no_sandbox, test_sweeps,
                                     test_budgets & test_scanners require it.
  contained.sh                       Runs a command in bubblewrap, with everything this machine has mounted bound read only,
                                     two scratch filesystems in memory & no network. Root inside, because what is tested is root's.
                                     From v5.0.1 its /tmp is open to every account, as a real one is, so ScanCore's own test,
                                     which scans as nobody, runs inside it too.
  contained-install.sh               contained.sh with an installation's folders in memory as well, /DATA & /var/www/html, for
                                     a test that installs & runs a whole application. Both folders must exist on this machine,
                                     & an empty one is enough. Nothing is ever written to either. From v5.1.8 HRP_OUT may name a
                                     folder of this machine that the command may write in, at /mnt/out, for what must outlast it.
  assemble-example.sh                Assembles one of the kit's examples, the Example, the Starter or HRDyno, into an application.
                                     It copies & removes nothing.
  test_events-cli.php                The Event Core, held to every rule it has. It loads the tree's own core.
  test_events_load-cli.php           What engine.php does where the Event Core is not ready, with the kernel's loader a stand-in.
  test_events_engine-cli.php         The kernel loads the real Event Core by the path engine.php names, & events are kept & read back.
  test_kernel-cli.php                An application's argument, sanitizePath(), printableText(), a worker of the application's own
                                     & a file the kernel opens, makes, writes & copies, by a name as long as a disk keeps & with a
                                     link at it. Handed an earlier Engine's tree as well, it holds sanitize(), sanitizeString() & the
                                     Workflow Core's printableWorkflowText() to that Engine's. From v5.1.8, that purging memory
                                     says once how many objects a call dropped.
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
                                     From v5.1.0, what an install of a subsystem covers from another. From v5.1.8, that
                                     --subsystem names one by whole words, for an install & a removal alike.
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
  test_gate_programs-cli.php         The gate programs the library carries, from v5.1.6, each loaded by the Gate Core at the
                                     version it reports. The OBJ program handed OBJ files as gateUpload() hands the Model
                                     pipeline its input: the OBJ's own name, in any case, quoted or percent encoded, white space
                                     up to 0x20 before mtllib & after it, a plain name kept, & a path, a drive, a scheme & the
                                     folder above left out, with the count the gate gives. The Model pipeline's $PipelineGates,
                                     & each program opened directly, which names the application as an error does.
  test_sandbox_root-cli.php          The sandbox root builds, from v5.1.6, inside contained-install.sh, where a sandbox makes a
                                     /proc of its own. sandboxCommand() run as root binds /proc/sys read only straight after
                                     --proc, & a tool in it is refused a setting opened to write, & still reads it. Built by
                                     another account it is built as before, & the same open is refused, as it is in root's
                                     sandbox run by that account. It needs a host where nobody, 65534, may build a sandbox inside
                                     the runner, which Ubuntu 24.04's default does not allow, & stops with that reason where it
                                     may not, from v5.1.8. WHAT THEY NEED OF THE HOST, above, says how it is run on such a host.
                                     Purple_Team NCR-0034.
  test_contract-cli.php              Strict contract mode: the six values, what sets one in a contract's text, & an Engine that
                                     does not start without one. Each code checker's check named strict, run as a program from
                                     folders the suite writes, must name exactly what the Engine names.
  test_pages-cli.php                 The Page Core, from v5.0.0, against interfaces it writes: names, the contract's pages &
                                     assets, the interface, language & color ladders, inheritance from the base, exact versions,
                                     building a page, the interfaces a page offers, the provenance log, component markers & what
                                     -v reports. From v5.1.7, the interface, the language & the color a signed in account
                                     keeps, on the request's rung of each ladder, & the colors an interface offers.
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
                                     Compression, from v5.1.7: a library's Compression read & refused, a space
                                     compressing where its library says on & where its user chose it, an upload & a copy
                                     compressed, a name that says a file is compressed already never tried, a compressed file
                                     copied as its bytes, decrypted & sealed again, the compress action, a choice that cannot be
                                     read, --storage --encrypt & a user's page compressing what each encrypts, what a copy is
                                     measured as, -v, & a PHP without its zlib extension, where error 53008 is raised.
                                     From v5.1.8, versions & shares: what a file's version is made of, & a write over a file
                                     of a library on a share that does with a file that is open what NFS & SMB do: the lock each
                                     write takes, the disk asked first, the file set aside & put back, another write that waits
                                     for it meanwhile, a write stopped at each moment that matters, a share with a clock & inode
                                     numbers of its own, a library's own record replaced as it is read, & a disk that does not
                                     keep what it is handed, by a write over, an upload & a copy, of a file & of a folder.
                                     Stand-ins play the shares & the disk, so it needs neither.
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
                                     what is never taken for a sealed name, & a folder's IV. The compressed format, from
                                     v5.1.7, read back by an opener of the suite's own written from ABOUT_ENCRYPTION.txt:
                                     which version each file is written at, each chunk deflated or kept, only every sixteenth
                                     chunk tried after four that did not shrink, ranges, each part of the index & the footer
                                     damaged, chunks the suite seals that the core never writes, a chunk that would inflate to
                                     16 MiB, a file encrypted again uncompressed & compressed, & a PHP without zlib.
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
                                     From v5.1.5, the limit on attempts, what an attempt that did not fail takes back, & an
                                     attempt whose record cannot be opened, which is refused. From v5.1.5, a trade asked again
                                     with its number, & a pass for an upload, each request's $_FILES & start made up. From
                                     v5.1.7, a pass given before its account is disabled or takes a new password,
                                     which signs nothing in, & a pass that keeps the keys its sign in keeps, which open with the pass
                                     alone once the page's key is spent, & a pass whose keys did not wrap or were changed, & the
                                     limit on attempts for the password a signed in page gives again, as for signing in, & how
                                     long a wrong password takes to refuse, by the work each check does, with a PHP that has
                                     Argon2id & as one without it, & by the clock. From v5.1.8, that a pass whose account was
                                     disabled or given a new password leaves no keys for its request either, & that one presented
                                     by another sign in opens none.
  test_administration-cli.php        What the Engine gives an administrator's page, from v5.1.7, through the Authentication Core's
                                     own functions against accounts it makes: the four account actions & SignInAccount, the password
                                     a page gives again for keys & for administration, refused for a user before it is checked or
                                     counted, counted & limited for an administrator, each change & each refusal, a record made an
                                     administrator's between two looks, one that cannot be opened or written, every account described
                                     & nothing more of one, 1000 at most, --account's disable & enable ending sign ins, the newest
                                     warnings & errors read back out of logfiles it writes, links, a FIFO & a file with two names
                                     among them, & the policy that keeps every page out of a frame of another site, beside its opener
                                     policy, & the appearance a user's own page keeps in their account, with its key alone, each
                                     choice it may send, & a record that cannot be read or written. An account the Authentication
                                     Manager removes takes its folder & what is kept about its workflow with it.
  test_apps-cli.php                  The App Core, from v5.1.7, against apps it writes: what may name an app's file, the allowlist,
                                     what a folder may hold & every way it may not, the manifest & every way it is refused, an app
                                     refused once a request with a warning, what a page is told of each app, the app a request names,
                                     every status, header & body a browser is sent for an app's file, through stand-ins for header()
                                     & the rest, the policy the page that frames an app is sent, & what -v reports. From v5.1.8,
                                     the open permission, a manifest's Opens & every way it is refused, the apps a page that
                                     offers to open a file is told of, the file a form names for an app, & never one the address
                                     names, & what -v says an app opens.
  test_fallback-cli.php              What the dispatcher does when the first pipeline that converts a pair fails & another converts it
                                     too, from v5.1.8: a pair's own place in the order, each way a pipeline fails, its time & memory
                                     limits stopping real commands, the window every attempt shares, nothing a failed attempt wrote
                                     left behind, a gltf's buffer among them, & what the user is told. Given the release before as a
                                     second tree, it holds every pair's first choice to that release's.
                                     From HRConvert2 v4.5.0 its 8.3 holds every pair a pipeline converts to a first pipeline that
                                     declares it, & from v4.5.1 its 8.4 every other pair a page may offer to the family's last, so
                                     one that goes before it is never asked for what it does not convert.
  test_limits-cli.php                The limits a command runs under, from v5.0.0: a command a user scope holds, run for real
                                     through a stand-in systemd-run, & the time limit, whether sandboxCommand() built a
                                     sandbox, what it hands back & what sandboxWasBuilt() keeps, the LibreOffice module's command with & without
                                     one, the OCR page split refused, Identify's watchdog leaving nothing running, & the three
                                     sweeps --File Deletion Age Threshold-- decides, which sweep nothing at 0.
  test_pipeline_output-cli.php       What the LaTeX & OCR pipelines take from a converter & hand on, from v5.1.7, with a stand-in for
                                     each converter writing what it would: the PDF TeX writes, the line its log says it stopped at &
                                     a second pass, with the user's folder on the conversion's filesystem & on another, the pages of
                                     a scanned PDF by each OCR method, in the order of their numbers, a PDF that holds its text & a
                                     selection of both, Purple_Team NCR-0040, the name a scan's text is given, & the copy the shared
                                     LibreOffice module reads.
  test_outputs-cli.php               How the OCR & LaTeX pipelines take what their tools leave, & the pages of a PDF OCR & Image
                                     hand over, from v5.1.7: a scan by each method, eleven pages in order, two scans in one request,
                                     a second scan of one name, a PDF that holds its text, a page or a count that does not come, the
                                     most pages & the time a scan may take, & what each step takes, with the user's folder on the
                                     same filesystem & on another, what has the name a typeset PDF is given, how the pages of a gif
                                     are kept apart & given room for the largest, & a picture ImageMagick could not finish, as the
                                     Image, Trace & Identify pipelines take it. It holds a webp to the policy, the pages & the room
                                     it is made with, & the two policies Image carries to each other. From HRConvert2 v4.5.0 its
                                     Part 6 holds how a picture is asked for: what a clear part hides on white where a format holds
                                     no transparency, & an OpenEXR & a Radiance HDR read as light. It holds why one is refused as
                                     well, by what ImageMagick & its encoders say, & what Identify asks of an animation it may not
                                     list. Its tools are made up, & write what pdftotext, PDFInfo, ImageMagick, Tesseract & XeLaTeX
                                     do.
  test_session_files-cli.php         What the pipelines & a workflow's scan read & write by a name they know beforehand, from
                                     v5.1.7: a file placed, a scan's logs & report, an OpenSCAD source, the folder it is rendered in
                                     & whose accounts its render is shown, the JSON one data tool leaves for the next, the names
                                     data, a model, a gltf's buffer, a workflow's report, Identify's report & a file the core places
                                     are given, on one filesystem & on two, a file an archive holds under two names, a stream's
                                     playlist & what was fetched for it, & what the PDF, Metadata, Preview & Archive pipelines copy
                                     for a tool to read, each with something else at its name. It runs each of the eight pipelines
                                     given a folder of their own from end to end, & looks where that is. It makes each kind of
                                     bootable image, with boot files it writes where the tree ships none, has mkisofs & isohybrid
                                     fail part way, & asks for a UEFI one with no loader to start from. Its launcher & its tools are
                                     made up. From HRConvert2 v4.5.1 it holds what ScanCore's pipeline says of each kind of archive
                                     ScanCore cannot read inside, alone & in a folder. Purple_Team NCR-0097.
  test_scans-cli.php                 Scans, from HRConvert2 v4.5.1, inside contained-install.sh: the application installed, served &
                                     listened for, with a stand-in where ScanCore was, each run in the sandbox the Engine builds. The
                                     stand-in ends each way a scan can, & tries to put a link in the place of a folder another part of
                                     the application works in. A group whose files take longer together than a job may run is scanned
                                     by a workflow & by the button. What a workflow hands on after a scan, what it names, how it is
                                     stopped between two files & what a page is told before it runs. A conversion whose own scan takes
                                     too long. What is made of each answer a scanner can give, & what a scan asks the listener for. An
                                     application that takes no request to scan a file or to run a workflow is held to that alone.
                                     Purple_Team NCR-0090 & NCR-0094.
  test_scanners-cli.php              What the scanners themselves say, from HRConvert2 v4.5.1, inside contained-install.sh: the
                                     application installed & served, with its own ScanCore & this machine's ClamAV. An archive nobody can
                                     read without its password, as a zip, a 7z & a rar, scanned from the list, by a workflow, as it arrives
                                     & as it is converted, by either & by both. Each must say that it was not read in full, ClamAV of a
                                     kind it reads, & each is treated alike whichever ran. One archive of every kind config.php lists,
                                     none of which ScanCore may call clean but those it reads inside, & a workflow that makes a zip of one
                                     & finds what was in it, where the application has its 7-Zip. What each said before of a clean file, an
                                     infected one & a suspicious one, & a file a scanner fails on or takes too long over, which goes no
                                     further. Purple_Team NCR-0097 & NCR-0094.
  test_sweeps-cli.php                What a sweep takes & what it leaves, from HRConvert2 v4.5.1, inside contained-install.sh. The sweep
                                     with something else taking a session away before each call it makes, one planted data location swept
                                     as v4.5.0 swept it, what is held & by whom, & then the application installed & served: a session that
                                     holds a folder nobody may open, 300 requests, 12 at once, into sessions that have expired, & a conversion
                                     & a workflow that work on while their sessions look old. Purple_Team NCR-0095, NCR-0100 & NCR-0102.
  test_budgets-cli.php               The time the listener gives an operation, from HRConvert2 v4.5.1, inside contained-install.sh:
                                     thousands of operations under settings chosen at random, on a clock of its own, & then the application
                                     installed, served & listened for, with a stand-in for each tool that works for longer than an
                                     operation is first given, for each kind of thing a tool is run for & for two workflows. A command that
                                     outlives its own limit, a worker that outlives its time, one that is gone & a ceiling below a type's
                                     figure. With HRP_SHIPPED_FIGURES=1 the figures are as shipped, which takes about 20 minutes.
                                     Purple_Team NCR-0096 & NCR-0100.
  test_tool_folders-cli.php          Where a tool may write, from HRConvert2 v4.5.1, inside contained-install.sh: the application
                                     installed & served, with a stand-in for every tool, each run in the sandbox the Engine builds.
                                     Each tries to reach what is not its own, as a tool that had been taken over could, looks for a
                                     file or a folder it was left a handle on, & waits to be looked at as it makes its file. A request
                                     for each pipeline that runs a tool, & it fails where a pipeline has none. How a run may end, a
                                     request that is killed & what the sweep takes after it among them, streams, a workflow that waits
                                     for one, pipelines planted to hand a tool a folder that is not its own, which the Engine must
                                     refuse, & a user who signed in. An application that converts nothing is held to that alone.
                                     Purple_Team WO-0026 & NCR-0073.
  test_no_sandbox-cli.php            A server & a container where no sandbox can be built, from HRConvert2 v4.5.1, inside
                                     contained-install.sh: the application installed & served, with a stand-in for every tool & a
                                     Bubblewrap that refuses. A request for each pipeline that runs a tool, a playlist that names another,
                                     a file from an address & an upload to be scanned. As the release ships its settings all of it is
                                     refused, no tool is run, & the page, the log & -v name one fix & the error's number, & no setting. It is
                                     asked again with the setting that decides there turned off, & each error's entry in
                                     ERROR_DESCRIPTIONS.txt is held to what the code did: whether that releases it at all. An application
                                     that converts nothing is held to that alone. Purple_Team WO-0026 & MN-0027.
  test_pdf_pages-cli.php             Every page of a PDF, from v5.1.7, inside contained-install.sh: the application installed & served,
                                     sent scans of 3, 11, 127, 128 & 130 pages & two of one name, & asked for their text & for
                                     pictures of them, with the ImageMagick, Ghostscript, PDFInfo & Tesseract this machine has. A gif
                                     & a webp of a PDF whose pages are ink alone, of three sizes, are read as a viewer shows them. It
                                     says which ImageMagick ran, & fails on 7.1.2-36 with a pipeline that reads a PDF whole. Purple_Team
                                     HOLD-0009. It is run from the Example's assembly, because the Starter converts nothing.
  test_folders-cli.php               The folders a request is served from & works in, & what a sandbox's scratch folders may hold, from
                                     v5.1.7, inside contained-install.sh: the rules a web server is given, asked of an Apache of the
                                     suite's own where one is installed, a session's folders & the tally of what it fetched, a tool
                                     writing more than its conversion is allowed, with this machine's bubblewrap & with an older one,
                                     & where a workflow's status & job are kept, how each is written, let go & swept, & how one is stopped.
  test_update-cli.php                What an update keeps of an administrator's settings, resets & drops, from v5.1.7, against
                                     configuration files it writes, with a setting of each shape, each merged file read by PHP
                                     itself, & the Engine's own template. Purple_Team NCR-0043.
  test_updater-cli.php               An update itself, from v5.1.8, inside contained-install.sh: the application installed, its
                                     settings changed as an administrator changes them, & -u walked to releases made for the run,
                                     packed as GitHub packs one, with a curl of its own to answer for GitHub. One brings no
                                     config.php & needs a setting nobody had, one needs one it cannot add & is rolled back, one
                                     brings a link in its place & one brings a config.php. Purple_Team NCR-0042. From HRConvert2
                                     v4.5.1, a config.php put aside earlier, which an update keeps in the data location.
  test_reinstall-cli.php             A whole release installed over an installation, from HRConvert2 v4.5.1, inside contained-install.sh:
                                     the application installed, closed to visitors & given other settings, a list, an account & a user's
                                     file, & the release unpacked over the folder the web server serves & installed by -fp. A visitor asks
                                     for its first page at every step, & is never let in. The same release again, a config.php an earlier
                                     release put aside, settings that cannot be read, a release that cannot be installed, an install that
                                     was stopped half way & a data location that was moved. A container whose administrator mounted a
                                     config.php, stood in for by a mount. Given an earlier release as a second tree, that one is what it
                                     is installed over. Purple_Team NCR-0098 & NCR-0101.
  test_config-cli.php                The configuration utility, from v5.1.8, inside contained-install.sh: the application's own --config
                                     & -v, on a config.php an administrator has written in, repaired & reset with a comment behind a
                                     value, behind an array on several lines & with two settings on a line. PHP says what each file
                                     sets & its text is compared byte for byte. It puts v5.1.7's reading back into its copy, & the look
                                     the utility takes before it writes must stop what follows. Purple_Team NCR-0069, WO-0020.
  test_checkers-cli.php              The shared checkers in Documentation/Build, from v5.1.8, each on a tree made to be caught & on
                                     one it cannot check: the message checker where the account it drops to cannot read a file,
                                     cannot list a folder or finds no message, each of which it once passed. It has the runner of a
                                     whole installation refuse each folder it must not hand a command to write in, & the marks &
                                     the tools checks find what they are for. engine-changelog.py is asked about repositories made
                                     for the run, Purple_Team ASP-0010. It needs Python 3, as those checkers do, & git for the last.
  test_headers-cli.php               The headers an answer must carry while accounts are on, from v5.1.8, inside contained-install.sh:
                                     the application installed & served with its accounts on, & what it answers a visitor, each page
                                     of the sign in, a sign in refused, one let in & a user who signed in each held to
                                     Documentation/Build/engine-headers.txt. Purple_Team CAPA-0001. Any application runs it as it is.
                                     One that offers no accounts, as the Starter, or serves no page, as HRDyno, is held to that.
  test_sessions-cli.php              A session, from v5.2.1, inside contained-install.sh: every time zone PHP lists, the pair of
                                     tokens on other days & with each part of it changed, what a workflow's step names counted in
                                     characters, & verifyFile() asked for a file that is gone & for the name of a result, the
                                     Engine's or the one an application's core still carries. Then the application installed &
                                     served from two zones that are never on the same day: two files listed, converted & scanned as
                                     the day turns, folders old enough to be swept, a request for three files with the second gone, &
                                     a name that holds its extension twice. Purple_Team NCR-0076 & NCR-0078. Any application runs its
                                     first four parts, & one that converts files the rest.
  test_container-cli.php             A sandbox in a container, from v5.2.1, inside contained-install.sh: the parts of /proc Docker
                                     covers are covered in the runner, & the kernel refuses a sandbox a /proc of its own, as it does in
                                     a container. The launcher asked for one of its own first & only then to share the one there, what
                                     a tool in a sandbox that shares it can see & change of three processes outside, & stand-ins for
                                     bubblewrap that refuse, each in its own way. The application is installed & served, & every
                                     conversion this machine has the tools for is asked for before /proc is covered & after. Last, what
                                     -v, -fp, config.php & the errors tell whoever starts a container. Docker's own seccomp & AppArmor
                                     filters are not in it, because only a container has them. Purple_Team NCR-0018. Any application
                                     runs it, & one that takes no request to convert a file makes none.
  test_listener-cli.php              The listener, from v5.1.7, inside contained-install.sh: the application installed & its listener
                                     started as an administrator would, each manager held up in turn while a job asks for a budget,
                                     with --Require Resource Awareness-- off & on, Purple_Team NCR-0037, & -k stopping it. It gives
                                     the installation it makes the poll interval its last held row rests on, whatever the tree's own
                                     config.php says. It is run from the Example's assembly, because the Starter hands its work
                                     downward & opens no listener.
  test_looking_glass-cli.php         The looking glass, --status --watch, from v5.1.8, inside contained-install.sh: the application
                                     installed & its listener started, with a marked name wherever a person or an administrator may
                                     give one, & every byte the looking glass writes searched for it. It is watched on a terminal of
                                     its own & off one, as root & as the web server account, ended by Ctrl-C, by q, by a stop signal &
                                     by an error of PHP's, with each manager held up in turn & with the listener stopped or an earlier
                                     release's. Then the suite answers for the listener itself, with words, escape sequences & numbers
                                     out of bounds where figures belong. Purple_Team WO-0017. From the Starter's assembly or HRDyno's,
                                     neither of which opens a listener, it runs the parts that need none.

The library, both runners, test_events-cli.php & test_kernel-cli.php were HRProtect's, from its v0.0.7. test_events_load-cli.php
is HRProtect's suite of that name for the Engine's copy of its functions. The rest are the Engine's own, from v4.3.1.
test_install-cli.php is from v4.3.2. So are test_schedule-cli.php, the Engine's half of HRProtect's suite of that name, &
test_quarantine-cli.php, HRProtect's suite of that name with a section of the Engine's own. test_starter-cli.php is the
Engine's own, from v4.3.2. test_identity-cli.php is the Engine's own, from v4.3.3. test_depends-cli.php &
test_contract-cli.php are the Engine's own, from v4.3.4. test_pages-cli.php & test_storage-cli.php are the Engine's own, from
v5.0.0, HRCloud3's suites for the Page & Storage Cores. HRDyno pins the Storage Core, & none the Page Core. test_limits-cli.php is
the Engine's own, from v5.0.0. test_approvals-cli.php is the Engine's own, from v5.1.0. So is test_gate-cli.php, written for
the Gate Core from the parts of HRConvert2's own gate suite that need none of its gate programs. test_encryption-cli.php &
test_userkeys-cli.php are the Engine's own, from v5.1.0, HRCloud3's suites for the Encryption Core & for each user's own key.
test_gate_programs-cli.php is the Engine's own, from v5.1.6, for the gate programs canon took from HRConvert2 v4.4.8. Its OBJ
part holds the program to what parts 3.20 & 3.21 of HRConvert2's hrconvert2-test-e2e.py show through Blender, without Blender.
test_sandbox_root-cli.php is the Engine's own, from v5.1.6, for Change 16 of HRProtect v1.0.0. It holds what part 25 of HRProtect's
hrprotect-e2e.sh holds, without an installation.
test_administration-cli.php is the Engine's own, from v5.1.7, for what HRCloud3 v1.1.2 & v1.1.3 changed the Engine to give
an administrator's page & a user's. test_apps-cli.php is the Engine's own, from v5.1.7, for the App Core canon took from HRCloud3
v1.1.4. test_pipeline_output-cli.php, test_pdf_pages-cli.php, test_folders-cli.php, test_update-cli.php & test_listener-cli.php are the
Engine's own, from v5.1.7. The last is the first suite that starts a listener. test_outputs-cli.php & test_session_files-cli.php are
HRConvert2's, from its v4.4.9, taken with the pipelines they test, & so is test_fallback-cli.php, from v5.1.8. test_config-cli.php,
test_checkers-cli.php, test_headers-cli.php & test_updater-cli.php are the Engine's own, from v5.1.8, & test_sessions-cli.php &
test_container-cli.php from v5.2.1. test_scans-cli.php, test_scanners-cli.php, test_sweeps-cli.php, test_budgets-cli.php,
test_tool_folders-cli.php, test_no_sandbox-cli.php, test_reinstall-cli.php & testtools-cli.php are HRConvert2's, from its v4.5.1.


WHAT HAS BEEN RUN.

From v5.1.8 each has been run from the root of the Example, of the Starter & of HRDyno, assembled from the v5.1.8 kit at candidate 10,
each in a machine of its own on Ubuntu 24.04 with PHP 8.3.6. What an entry says of an earlier version was seen on that one's kit.
Where an entry gives no count from v5.1.8, the last it gives was seen again, & HRDyno's assembly gave what the Starter's did.

Every fault Documentation/Build/engine-faults.txt declares was planted by engine-plant-faults.py in candidate 9's tree, 118 of
them. Each was caught, & the 39 suites & checkers they name passed with every fault taken out.

  test_events-cli.php                440 checks, every one passed. From v5.1.7 Part 15 passes over an empty line, as the Event Core's
                                     reader does. Until then it failed one run in four of candidate 5, where the writer that made the
                                     day's file wrote a line break before its event.
                                     From v5.1.8, 441 from each of the three.
  test_events_load-cli.php           27 checks, every one passed. Four planted faults in engine.php, each failed it.
  test_events_engine-cli.php         17 checks, every one passed.
  test_kernel-cli.php                170 checks, every one passed. 172 with the v4.3.0 kit named as the earlier Engine.
                                     From v5.1.7, 197 from the Example's assembly & 191 from the Starter's, whose tree holds no
                                     convertCore.php. Eleven planted faults, ten in the kernel & one in the Example's, each failed
                                     it. With candidate 8 named 9 failed, & with candidate 11 named 9.
                                     From v5.1.8, 203 from each of the three, because the Engine judges a name & a format itself.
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
                                     From v5.1.8, 176 from each of the three.
  test_starter-cli.php               36 checks, every one passed, from the Starter's assembly inside contained-install.sh.
                                     Three planted faults, two in the Engine & one in the Starter, each failed it. Five more
                                     in strict contract mode, from v4.3.4, each failed it. Its first run at v5.0.1 found
                                     ScanCore v2.0.0's files writable by root's group, as GitHub's tarball of the tag holds
                                     them, & root refused the copy with 28008 until each was given the mode the rest have.
                                     From v5.1.0 three more, a bootstrap script that is not shipped refused, or counted as a
                                     pin that failed, & --check-depends said to be --pipeline's, each failed it. From v5.1.2
                                     two more, an Engine pin & an application pin each left behind, each failed it.
                                     From v5.1.7, 41, & with --pipeline asking whether a pipeline loaded before it reads the option,
                                     1 failed it, the check of an option it does not know.
                                     From v5.1.8, 44.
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
                                     Engine's half did not declare. From v5.1.7, 99 from the Example's assembly & 96 from the
                                     Starter's, & with candidate 7's Dependency Core put back, part 12's first check failed it.
                                     From v5.1.8, 102 from the Example's assembly & HRDyno's, & 99 from the Starter's.
  test_contract-cli.php              34 checks, every one passed, from the Example's assembly & from the Starter's. Nineteen
                                     planted faults, ten in engine.php & nine in the two code checkers, each failed it.
  test_pages-cli.php                 54 checks, every one passed, from the Example's assembly & from the Starter's. From
                                     v5.1.7, 67 from each.
  test_storage-cli.php               237 checks, every one passed, from the Example's assembly & from the Starter's. One
                                     planted fault, the trash lifetime's warning naming HRCloud3's label again, failed it.
                                     From v5.1.7, 255 from each.
                                     From v5.1.8, 286 from each of the three.
  test_limits-cli.php                31 checks, every one passed, from the Example's assembly & from the Starter's. Fifteen
                                     planted faults in engine.php, the Resource Manager, the LibreOffice module & the OCR &
                                     Identify pipelines, each failed it. The first, a user scope's variables written after
                                     timeout, is the fault HRConvert2's copy carries, & it failed with 127.
                                     From v5.1.7, 41 from the Example's assembly & 38 from the Starter's, whose tree holds no
                                     profiles of the Example's. With LibreOffice's refusal of a command no sandbox was built for
                                     taken out, with v5.1.6's attempt loop put back in the Audio pipeline, with RequireSandbox taken
                                     out of the Example's imagemagick profile, with OCR running a command the sandbox refused & with
                                     its page split going on though it was refused, each failed it.
                                     From v5.1.8, 44 from the Example's assembly & 41 from the two others.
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
                                     From v5.1.8, 126 from each of the three.
  test_gate-cli.php                  149 checks, every one passed, from the Example's assembly & from the Starter's.
                                     HRConvert2 ran it from its own root, & sixteen planted faults, ten in the Gate Core & six in
                                     the Pipeline Core, each failed it. They are the faults of those two files HRConvert2's own
                                     gate suite was held to.
                                     From v5.1.8, 151 from each of the three.
  test_encryption-cli.php            94 checks, every one passed, from the Example's assembly & from the Starter's. From
                                     v5.1.7, 115 from each.
  test_userkeys-cli.php              60 checks, every one passed, from the Example's assembly & from the Starter's. From
                                     v5.1.1, 65 from the Example's, & three planted faults in its two new parts each failed it.
                                     From v5.1.2, 65 from the Starter's as well. From v5.1.5, 83 from each, & five planted
                                     faults in Parts 13 & 14 each failed it. From v5.1.7, 85 from each in HRConvert2 v4.4.8's
                                     run. A pass path that ignores the account's Generation failed it once, & one that ignores
                                     whether the account is disabled as well failed it twice, each in Part 14's two new checks
                                     alone. v5.1.5's 83 checks passed with either. In canon's, 103 from each, with HRCloud3
                                     v1.1.5's Parts 15 & 16 & canon's Part 17, & with the Generation left alone in the password
                                     branch of changeAccountByAdministrator(), NCR-0014's check failed it. Five planted faults
                                     in how a password is hashed & checked each failed it.
                                     From v5.1.8, 106 from each of the three.
  test_gate_programs-cli.php         45 checks, every one passed, from the Example's assembly & from the Starter's.
                                     HRConvert2's faults F34 & F35, planted in obj.php, failed it with 11 & 4 checks, the
                                     OBJ's own name kept, & only a space or a tab taken after mtllib. From v5.1.7, 44 from
                                     each, with the Model pipeline's six inputs, & every program opened directly.
  test_administration-cli.php        61 checks, every one passed, from the Example's assembly & from the Starter's, v5.1.7. One
                                     planted fault in the Authentication Manager failed it.
                                     From v5.1.8, 62 from each of the three.
  test_apps-cli.php                  80 checks, every one passed, from the Example's assembly & from the Starter's, v5.1.7,
                                     each with a Notes the suite writes, because neither carries one.
                                     From v5.1.8, 124 from each of the three.
  test_sandbox_root-cli.php          8 checks, every one passed, from the Example's assembly & from the Starter's, inside
                                     contained-install.sh. With the flag taken out of sandboxCommand(), as HRProtect's
                                     F100-17 takes it, 2 failed, 1.1 & 1.2, the tool's open let through, & nothing written.
  test_pipeline_output-cli.php       36 checks, every one passed, from the Example's assembly & from the Starter's, v5.1.7.
                                     With candidate 6's LaTeX pipeline put back 4 failed, & with its shared LibreOffice module 2.
                                     With a PDF TeX left taken whatever it is 2 failed, with one page counted of every scan 16, with
                                     no line's end after a page's text 15, with a page that could not be read passed over 2, & with
                                     a scan's text renamed, or copied by copy(), into its place 2.
  test_outputs-cli.php               126 checks, every one passed, from the Example's assembly, & 120 from the Starter's, whose tree
                                     holds no convertCore.php, v5.1.7. With candidate 8 named 56 failed, two scans in one request
                                     & a second scan of one name among them, & with candidate 12 named 16. A picture of a PDF
                                     handed over whatever ImageMagick held of it, one handed over however it ended, & a selection
                                     read in one folder, each planted, failed it, & so did HRConvert2's F50 to F64, F74 to F77,
                                     F86, F94 to F96, F105, F114 & F127 to F133.
                                     From v5.1.8, 127 from the Example's assembly & 121 from the two others.
  test_session_files-cli.php         198 checks, every one passed, from the Example's assembly, v5.1.7. From the Starter's it stops
                                     & says why, because that tree holds no convertCore.php. With candidate 8 named 123 failed &
                                     with candidate 12 named 26. HRConvert2's F66 to F73, F82 to F85, F87 to F93, F98 to F104,
                                     F107, F109 to F113, F115 to F118, F120 to F125 & F134 each failed it.
                                     From v5.1.8, 233, & from v5.2.1, 234. From HRDyno's it stops too.
  test_pdf_pages-cli.php             19 checks, every one passed, from the Example's assembly inside contained-install.sh, in three
                                     minutes, with ImageMagick 7.1.2-38, again with 7.1.2-36, & on a clean Ubuntu 24.04 where the
                                     Example's own --setup --install-depends had put each tool, & 1 from the Starter's, v5.1.7.
                                     On candidate 8 with the 7.1.2-36 it builds 17 failed. Three planted faults in how the
                                     pages of a gif & a webp are kept apart & given room each failed 2.
  test_folders-cli.php               77 checks, every one passed, from the Example's assembly & from the Starter's, inside
                                     contained-install.sh, with Ubuntu's Apache there, v5.1.7. With candidate 8 named 46 failed &
                                     with candidate 11 named 9. Thirteen planted faults, in the Engine, the Setup Core & the
                                     Workflow Core, each failed it, & so did HRConvert2's F79, F80, F137 & F139.
  test_update-cli.php                20 checks, every one passed, from the Example's assembly & from the Starter's, v5.1.7. With
                                     candidate 8 named 13 failed. A dropped setting that is not named, & HRConvert2's F81, an
                                     array put back to its default & not named, each failed it.
  test_listener-cli.php              15 checks, every one passed, from the Example's assembly inside contained-install.sh, in
                                     38 seconds, & 1 from the Starter's, v5.1.7. With v5.1.6's Core Manager put back 2 failed,
                                     the Resource Manager held up, & with its Request Manager 4, the Core Manager held up & a
                                     silent connection to it, each job refused in 4 seconds, as NCR-0037's table has it.
  test_config-cli.php                65 checks, every one passed, from each of the three, inside contained-install.sh, v5.1.8.
  test_checkers-cli.php              14 checks, every one passed, from each of the three, v5.1.8. One of them asks git, & is
                                     skipped without it.
  test_fallback-cli.php              63 checks, every one passed, from each of the three, v5.1.8.
  test_updater-cli.php               13 checks, every one passed, from each of the three, inside contained-install.sh, v5.1.8.
  test_headers-cli.php               32 checks, every one passed, from the Example's assembly, 8 from HRDyno's, which serves
                                     no page, & 7 from the Starter's, which offers no accounts, inside contained-install.sh, v5.1.8.
                                     HRConvert2 v4.4.9 & HRCloud3 v1.1.6, each given the suite & the list, passed 32 of 32. With any
                                     one of the three headers the list names taken out of the Engine, 12 of 32 failed on each & on
                                     the Example.
  test_looking_glass-cli.php         54 checks, every one passed, from the Example's assembly inside contained-install.sh, in a
                                     hundred seconds, & 20 from each of the two others, v5.1.8.
  test_sessions-cli.php              48 checks, every one passed, from the Example's assembly inside contained-install.sh, in eight
                                     seconds, & 30 from each of the two others, v5.2.1's candidate 2. It converted an srt to a vtt
                                     with FFMPEG, & a png to a gif on a machine with ImageMagick 7.1.2-38. On v5.1.8, served from
                                     two zones it accepts, 30 of 47 failed, one or more for each of the five corrections. The 23
                                     faults declared for it, E155 to E177, were each caught.
  test_container-cli.php             29 checks, every one passed, from the Example's assembly inside contained-install.sh, in 15
                                     seconds, & 28 from each of the two others, v5.2.1's candidate 3. Before /proc was covered &
                                     after it made an odt of a txt, a vtt of an srt, a png of an svg & an stl of a scad, & on a
                                     machine with ImageMagick 7.1.2-38 a jpg of a png. On v5.1.8 23 of the 29 failed, each conversion
                                     among them.
                                     The 17 faults declared for it, E178 to E195 without E183, were each caught, & E183 by
                                     test_session_files-cli.php.

HRDyno's own two are in its folder & ran from its assembly alone, v5.1.8.

  test_dyno-cli.php                  231 checks, every one passed.
  test_dyno_engine-cli.php           27 checks, every one passed, inside contained-install.sh, on a machine where the Example's own
                                     --setup --install-depends had put its tools, & 33 there by hrdyno-start.sh, which lends HRDyno
                                     what the Example built. Where a machine lacks a converter, or its copy is too old, a line that
                                     begins SKIP says which & the count is smaller. With the Graph pipeline's option for Graphviz
                                     broken 1 of 32 failed.

ScanCore's own scancore-check-cli.php & scancore-test-cli.php have been run from its folder in the Example's assembly,
inside contained.sh, from v5.0.1. Every check passed, & all 98 cases. With /tmp writable by root alone, as contained.sh left it
until v5.0.1, the test could not make its scratch folder & stopped.

Run anywhere but inside contained.sh, each stops before it runs anything, & says why.


WHAT IS NOT CHECKED.

Nothing here has run under a systemd that is running, & no unit has been loaded, enabled or started by one.
Nothing here reaches a network. A test that would need one is a test this folder does not hold.
Nothing here has been run on a machine that matters.
