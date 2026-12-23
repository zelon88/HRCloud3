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
                                     -v reports. From HRCloud3 v1.1.3, the interface, the language & the color a signed in account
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
                                     Compression, from HRCloud3 v1.1.1: a library's Compression read & refused, a space
                                     compressing where its library says on & where its user chose it, an upload & a copy
                                     compressed, a name that says a file is compressed already never tried, a compressed file
                                     copied as its bytes, decrypted & sealed again, the compress action, a choice that cannot be
                                     read, --storage --encrypt & a user's page compressing what each encrypts, what a copy is
                                     measured as, -v, & a PHP without its zlib extension, where error 53008 is raised.
                                     Versions & shares, from HRCloud3 v1.1.6: what a file's version is made of, & a write over
                                     a file of a library on a share that does with a file that is open what NFS & SMB do: the
                                     lock each write takes, the disk asked first, the file set aside & put back, another write
                                     that waits for it meanwhile, a write stopped at each moment that matters, a share with a
                                     clock & inode numbers of its own, a library's own record replaced as it is read, & a disk
                                     that does not keep what it is handed. Stand-ins play the shares & the disk, so it needs
                                     neither.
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
                                     HRCloud3 v1.1.1, read back by an opener of the suite's own written from ABOUT_ENCRYPTION.txt:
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
                                     HRCloud3 v1.1.5, a pass that keeps the keys its sign in keeps, which open with the pass alone
                                     once the page's key is spent, & a pass whose keys did not wrap or were changed, & the limit on
                                     attempts for the password a signed in page gives again, as for signing in. From HRCloud3
                                     v1.1.6, a pass whose account was disabled or given a new password since it was given, which
                                     signs nothing in, & a pass presented by another sign in, which opens none of its keys.
  test_administration-cli.php        What the Engine gives an administrator's page, from HRCloud3 v1.1.2, through the
                                     Authentication Core's own functions against accounts it makes: the four account actions
                                     & SignInAccount, the password a page gives again for keys & for administration, refused
                                     for a user before it is checked or counted, counted & limited for an administrator,
                                     each change & each refusal, a record made an administrator's between two looks, one that
                                     cannot be opened or written, every account described & nothing more of one, 1000 at
                                     most, --account's disable & enable ending sign ins, the newest warnings & errors read
                                     back out of logfiles it writes, links, a FIFO & a file with two names among them, & the
                                     policy that keeps every page out of a frame of another site, beside its opener policy. From
                                     HRCloud3 v1.1.3, the appearance a user's own page keeps in their account, with its key alone,
                                     each choice it may send, & a record that cannot be read or written.
  test_apps-cli.php                  The App Core, from v5.1.4ur, which HRCloud3 v1.1.4 brought, against apps it writes: what
                                     may name an app's file, the allowlist, what a folder may hold & every way it may not, the
                                     manifest & every way it is refused, an app refused once a request with a warning, what a
                                     page is told of each app, the app a request names, every status, header & body a browser is
                                     sent for an app's file, through stand-ins for header() & the rest, the policy the page that
                                     frames an app is sent, & what -v reports. From HRCloud3 v1.1.6, the open permission & a
                                     manifest's Opens & every way it is refused, the apps a Files page is told of, the file a
                                     form names for an app, & never one the address names, & what -v says an app opens.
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
test_administration-cli.php is HRCloud3's, from its v1.1.2, for what it changed the Engine to give an administrator's page.
test_apps-cli.php is HRCloud3's, from its v1.1.4, for the App Core it brought to the Engine.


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


HRCLOUD3'S OWN.

  test_hrcloud3-cli.php              HRCloud3's acceptance test, from v0.9.8. test_starter-cli.php held to HRCloud3's contract: it
                                     installs HRCloud3, runs --config --repair, -v, -h, an --app argument & -fp, manages an
                                     account from --add to --remove, & runs strict contract mode. From v0.9.9 it sends the loader
                                     web requests through php-cgi as the web server account, with mail handed to a stand-in in the
                                     scratch folder: the sign in page, signing in, home, settings, changing the address & the
                                     password, the provenance log, the component markers & a base interface of the wrong version.
                                     From v1.0.0 it asks the loader every library action as a page's script does, multipart
                                     uploads & ranges included, as an administrator & as a user, & who may delete forever in a
                                     library everyone writes. It checks the sweep, the repair of an older config.php, a library
                                     that cannot be used, removing an account's spaces & the interfaces settings offers. From
                                     v1.0.1 it checks that -fp takes away the folder v1.0.0 kept ScanCore in, & sweeps every
                                     session with -c now. From v1.0.2 it checks the data key -fp makes & keeps, & keeps a library
                                     at the install level: uploads, a listing, downloads whole & by range, copies in & out, a
                                     damaged file, --storage --encrypt & --storage --keys as root, & -fp refusing to make a key
                                     while a library needs the one set aside. From v1.0.3 it keeps a personal library at the user
                                     level: a sign in giving a user a key of their own, which it opens with sodium alone, what he
                                     uploads sealed with it, what the library held sealed by root with the data key & then by his
                                     page with his key, his password changed, a recovery key made & found written nowhere, his
                                     password reset by an administrator, his files locked, & his recovery key unlocking them.
                                     From v1.0.4 it raises & lowers Drive, requires & forbids recovery keys, runs -fp without
                                     sodium & with something else holding the install secret's name, & repairs a config.php from
                                     v1.0.3. From v1.0.5 it reads the name each settings form that asks for a password carries,
                                     & puts a plain file in a user's space for a listing to find & his page to seal. From v1.1.0
                                     it opens every name sealed on the disk with sodium alone, as it opens a key, & seals names
                                     a space held as his page converts it, asks HRAI every kind of request as a page does, offers
                                     the terms of service & the privacy policy & requires agreeing to them, & to them again, &
                                     organizes files by his rules, as he uploads them too. From v1.1.1 it keeps a library that
                                     compresses what it keeps encrypted & one that lets each user choose, uploads to each,
                                     downloads & copies what was written compressed whole & by range, damages a compressed
                                     file's index, has root compress what --storage --encrypt encrypts, & repairs a config.php
                                     from v1.1.0. From v1.1.2 it draws the Admin page for an administrator & for nobody else,
                                     reads what it shows, & has her page confirm, disable, enable & sign out an account through
                                     the loader, each with her password, & reads the policies every page is sent, & that a page
                                     something was written before is sent neither & says so. From v1.1.3 a user keeps a color &
                                     an interface in her account, every page she is signed in to is drawn with them whatever it
                                     carries, a visitor's with none of them, & one no longer offered is passed over. From v1.1.4
                                     the App Launcher draws Notes, the app page frames it in a sandbox & keeps its frames on this
                                     site, every page is kept out of every frame & Notes's page is not, the loader answers each of
                                     Notes's files to whoever asks & an app's page only into a frame of this site, & a user keeps
                                     a file through the Storage Core's write action, new & over one that is there, & is refused
                                     what it refuses. From v1.1.5 a write over a file locked to its user is refused & leaves it as
                                     it was, a write over is held to the quota by how much more it takes, & an upload to Mine sent
                                     with a key two trades spent is signed in by its pass & sealed with his key, & refused sent again.
                                     From v1.1.6 a file is read with its version, & one made new is answered with its own, a
                                     write over that names the version it read is written & one that names an older version is
                                     refused, changed, a version that cannot be one is refused, a rename keeps a file's version,
                                     a write over a file another write holds waits about two seconds, is answered busy & leaves
                                     no lock behind, the Files page is told of Images & Music, & the app page opens a file with
                                     Images, by a form & never by the address, & names it as text. From v1.1.6 HRAI is asked to
                                     find names that begin or end with a digit or a letter, one that ends in an accented letter,
                                     & names in quotes.
                                     It reads every version it checks from the tree, the kernel's, the Engine's & each core's among
                                     them from v1.0.1, so a release changes it only where its checks change. It installs, so it runs
                                     inside contained-install.sh, from the root of the HRCloud3 tree.

    cd /path/to/HRCloud3
    sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_hrcloud3-cli.php

test_starter-cli.php needs the kit's Starter, which HRCloud3 does not carry, so it is run from the kit. Every other suite is run from
the root of the HRCloud3 tree, as the Starter's assembly runs them.

HRCLOUD3'S RUNNERS, BROWSER CHECK, PAGE VALIDATION, FAULT PLANTER & UPGRADE TEST, IN THE REPOSITORY FROM v1.1.3, & ITS SHARE TEST, FROM
v1.1.6.
Each is HRCloud3's own, runs from the root of the HRCloud3 tree, & says at its top what it does, what it needs & how it reports.
None removes anything. Each writes only into the results folder it is handed, which must exist, & which each keeps apart, but for
plant.py, which also writes each fault into the copy of the tree it is handed, & writes that file back as it was, & share-cli.php, which
writes in the folder it is handed for its libraries.

  Tests/run-suites.sh                Runs the suites named, or every one but test_starter-cli.php, each in the runner it needs, & writes
                                     each one's log & a line of summary.txt naming its exit status, its time & its last line.
    sudo bash Documentation/Build/Tests/run-suites.sh <results folder> [suite ...]

  Browser/browsercheck.py            The browser check. browsercheck.sh installs HRCloud3 inside Browser/contained-out.sh, which is
  Browser/browsercheck.sh            contained-install.sh with one folder bound writable at /mnt/out, adds an administrator & a user,
  Browser/contained-out.sh           & runs browsercheck.py, which drives every page in headless Chrome as they would: signing in &
  Browser/shownames.php              out, settings, Files at the level the mode names, rules, the Admin page, & from v1.1.3 each
  Browser/run-browsers.sh            setting kept as it changes & a level changed through its dialog. From v1.1.4 it opens Notes
                                     from the App Launcher, keeps, reads back, renames & deletes a note, has the page ask before it
                                     is left while a note is not kept, & has Notes's frame ask what the page must refuse & try to
                                     leave for another site. From v1.1.5 it sends an upload the browser slows until the page has
                                     traded its key twice, which its pass signs in & Drive keeps, sealed at the user level, & loses
                                     the answer to a trade, to the network & with the page left during it, & finds the page asks
                                     again with the same key & number & stays signed in. From v1.1.6 it opens a picture with Images
                                     & a sound with Music from the Files page, & goes back by the bar above a picture to the folder
                                     it is in, two below the top. It has a note changed or deleted somewhere else at each moment
                                     Notes could lose one, & types while the server is slow to answer, & finds nothing typed lost &
                                     nothing written over unseen. It reloads a page, & leaves one by an address, with the next page
                                     slow to come & the old one about to trade its key, & finds the next one signed in, & a page
                                     that was not left after all trading again. From v1.1.5 PHP is handed the moment each request's
                                     first line arrived as REQUEST_TIME_FLOAT, as Apache's PHP module hands it over, by a file it
                                     runs first. A request for cloudCore.php is answered by php-cgi as the web server account, from
                                     v1.1.4 through a server on the sandbox's loopback that the browser connects to, so PHP is
                                     handed what the browser says of where each request is going, as Apache hands it over. Every
                                     other address is answered from the hosted location, & a request for any other site is refused.
                                     It saves each page as it was sent, & a picture of each step, & holds what each step leaves on
                                     the disk to what the documents say, opening every sealed name with shownames.php, which uses
                                     sodium alone.
                                     run-browsers.sh runs it once for each mode, none, install, user, choice, compress & mark. The
                                     slow upload is sent in none & user, & the lost trade, the reload & the address in none.
                                     It needs Python 3 with Playwright, & Chrome or Chromium, named by HRC3_CHROME where it is set.
    sudo bash Documentation/Build/Browser/run-browsers.sh <results folder> [mode ...]

  Browser/validate-pages.sh          Validates every page the browser check saved with vnu, the Nu Html Checker, errors alone. It
                                     needs Java & vnu.jar, named by HRC3_VNU where it is set.
    bash Documentation/Build/Browser/validate-pages.sh <results folder>

  Faults/plant.py                    The fault planter, which calibrates every tool above. It plants each fault a declared list names
  Faults/v1.1.3.json                 into a copy of the tree, one at a time, runs the tool that must catch it, puts the file back as it
  Faults/v1.1.4.json                 was, & says KILLED only where the check the list names failed. A control, which changes only a
  Faults/v1.1.5.json                 comment, must survive, so a planter or a runner that calls anything a failure is seen to.
  Faults/v1.1.6.json                 v1.1.3.json declares the faults v1.1.3 was calibrated with, v1.1.4.json those of v1.1.4,
  Faults/planter-check.json          v1.1.5.json those of v1.1.5, & v1.1.6.json those of v1.1.6.
                                     planter-check.json calibrates the planter itself: each of its five faults must come out as its
                                     Why says, one for each verdict the planter gives, & the planter must then exit 1.
    sudo python3 -I -B Documentation/Build/Faults/plant.py <copy of the tree> Documentation/Build/Faults/v1.1.6.json <results folder> [id ...]

  Upgrade/upgrade-cli.php            The upgrade test, from the release before to this one, which each release changes to begin at the
                                     one before it. It installs the older tree, uses it as an administrator & a user would, unpacks
                                     the newer over it as README.md says, & holds what each kept to what it should be.
    sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Upgrade/upgrade-cli.php <v1.1.5 tree> <v1.1.6 tree>

  Shares/share-cli.php               The share test, from v1.1.6: HRCloud3 itself, installed as README.md says, with every library on one
                                     folder it is handed, such as a network share, mounted there first as an administrator mounts one
                                     for a library. A user writes a note over again & again by its version, from two pages at once five
                                     times over & while another program reads it, writes over a file while it is downloaded, does
                                     everything else the Files page does, & raises Drive to the user level while the record of its
                                     level is read. A folder of a disk does as well, & shows what a share is held against. What it
                                     makes there is in a folder of its own, which it leaves.
    sudo HRC3_OUT=<a folder www-data can write> bash Documentation/Build/Browser/contained-out.sh php Documentation/Build/Shares/share-cli.php <tree>

From the root of the HRCloud3 v1.1.6 tree, as git archive gives it with tar.umask at 022, on canon v5.1.5 with HRCloud3's changes,
with PHP 8.3.6 & bubblewrap 0.9.0, each suite by its own command, & every fault planted by Faults/plant.py from Faults/v1.1.6.json &
Faults/v1.1.5.json, & from Faults/v1.1.4.json but F114-06 to F114-08, whose upgrade test began at v1.1.3, & F114-16, whose text
v1.1.6 changed, which F116-09 plants again. The browsers were Chrome for Testing 153.0.8010.12 & Chromium 158.0.8127.36, headless,
driven by Playwright 1.63.0. The tree before this one differs from it only in how storageCore.php writes over a file, in what
test_storage-cli.php & Faults/v1.1.6.json hold of that, & in what the documents say. No page & no script is another, so the browser
check, vnu, planter-check.json & every fault that is not planted in storageCore.php were run on that tree, & not again on this one:
  test_userkeys-cli.php              94 checks, every one passed, inside contained.sh. From v1.1.6 its Part 15 holds that a pass signs
                                     nothing in once its account is disabled or given a new password, & that a request opens no keys
                                     with another sign in's pass. F116-01 & F116-02, the Inspector's I115-02 & I115-06, each failed
                                     the check it names.
  test_apps-cli.php                  124 checks, every one passed, inside contained.sh. Its Part 12 holds the open permission. F116-03
                                     to F116-06 each failed the check it names, & the control, C116-01, passed.
  test_storage-cli.php               282 checks, every one passed, inside contained.sh. Its Part 19 is versions & shares. F116-12,
                                     F116-23 to F116-30, F116-32 & F116-42 to F116-50 each failed the check it names. The first tree
                                     meant for v1.1.6 lost a file written over on SMB & answered every write over on NFS busy,
                                     NCR-0041, & nothing here looked. 25 of these checks fail on that tree. The tree before this one
                                     put what was sent in a file's place before the disk had kept it, so a power cut could leave
                                     neither text, NCR-0064. 3 of them fail on that one.
  test_hrcloud3-cli.php              308 checks, every one passed, inside contained-install.sh. F116-07 to F116-11, F116-13, F116-14,
                                     F116-21, F116-22, F116-31 & F116-33 each failed the check it names, & the control, C116-02,
                                     passed. F116-21 is HRAI's find as v1.1.5 had it, NCR-0039, & F116-22 the fix NCR-0039 warns
                                     against. The first time F116-08 was planted, on a tree before this one, another check failed,
                                     which nothing it changed reaches: the one that looks for big among the names on the disk. A
                                     sealed name's letters are random, & hold big about one run in two hundred, so that check & three
                                     like it now look only among names that are not sealed.
  Every suite but test_starter-cli.php passed, 2,624 checks over twenty one suites, & run-suites.sh gave every count again.
  The browser check passed in every mode, with the same count in each browser, none with 317 checks, install 296, user 330, choice
  354, compress 308 & mark 317, & twice more in modes none & user in Chrome 153, & vnu found no error in any page the six modes saved,
  541 of them in Chromium 158. F116-16 to F116-20 & F116-34 to F116-41 each failed the check it names in mode none, & the control,
  C116-03, passed.
  The upgrade test from v1.1.5, 16 checks, every one passed. F116-15 failed the check it names.
  The share test, 14 checks, every one passed, on this machine's own disk & in a virtual machine of Ubuntu 24.04's kernel, 6.8.0, on
  the shares of Samba 4.19.5 at SMB 3.1.1, mounted with inode numbers of the server's & with noserverino, & of the kernel's NFS server
  at 4.2 & 3. The first tree meant for v1.1.6 loses the note at its first write over there, on SMB. A tree after it had two pages
  write one note at once on SMB, & answered one missing, which F116-43 is now.
  v1.1.5.json's faults, planted in this tree, each failed the check it names, & both its controls passed. So did v1.1.4.json's but
  F114-06 to F114-08 & F114-16, & its three controls.
  planter-check.json's five faults came out SURVIVED, KILLED ELSEWHERE, CAUGHT, NOT PLANTED & KILLED, as each says it must, & the
  planter exited 1.

From the root of the HRCloud3 v1.1.5 tree, made from a git archive of c4d20bd with the drop-in unpacked over it, on canon v5.1.5 with
HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0, each suite by its own command, & every fault planted by Faults/plant.py from
Faults/v1.1.5.json, & from Faults/v1.1.4.json but F114-06 to F114-08, whose upgrade test began at v1.1.3. The browser was Chrome for
Testing 153.0.8010.12, headless, driven by Playwright 1.63.0, & PHP was handed the moment each request began, as Apache's module hands it:
  test_userkeys-cli.php              91 checks, every one passed, inside contained.sh. Its Parts 13 & 14 are canon v5.1.5's, its Part 15
                                     holds a pass that keeps keys, & its Part 16 the limit on attempts for the password a signed in page
                                     gives again. F115-01 to F115-04 each failed the check it names, & the control, C115-01, passed.
  test_hrcloud3-cli.php              291 checks, every one passed, inside contained-install.sh. F115-05 to F115-08 each failed the check
                                     it names, & the control, C115-02, passed. F115-06 & F115-07 are the Inspector's I114-02 & I114-03,
                                     which v1.1.4's copy let through.
  test_administration-cli.php        60 checks, every one passed, inside contained.sh. Its first run on a draft of this tree stopped
                                     before its first check, because it lifted checkSignInPassword(), which counts with claimAttempt()
                                     from v1.1.5, & not claimAttempt(). It lifts claimAttempt() & withdrawAttempt() now.
  Every other suite but test_starter-cli.php passed, inside contained.sh, 2,533 checks over twenty one suites, & run-suites.sh gave
  every count again.
  The browser check passed in every mode, none with 253 checks, install 243, user 277, choice 301, compress 255 & mark 253, & vnu found
  no error in the 355 pages the six modes saved. F115-10 to F115-14 each failed the check it names in mode none, & F115-15 in mode
  user. Before this tree it failed one check in modes none & user, which read the tab while a trade was under way, when the tab holds
  the trade's number too, & it reads the tab once no trade is under way now. The planter's first run found two of its new steps weak:
  a fault that ended the sign in stopped the slowed upload's step before its checks ran, & the lost trade's first check read the tab &
  not the number the page holds. Each is fixed. F114-22 met the Files page's own race in files-trash before files-crossed could catch
  it on purpose, so the trash step waits for each listing an action asks for again before it shows the other view.
  The upgrade test from v1.1.4, 12 checks, every one passed. F115-09 failed the check it names.
  v1.1.4.json's faults but F114-06 to F114-08, planted in this tree, each failed the check it names, & its three controls passed.
  planter-check.json's five faults came out SURVIVED, KILLED ELSEWHERE, CAUGHT, NOT PLANTED & KILLED, as each says it must, & the
  planter exited 1.

From the root of the HRCloud3 v1.1.4 tree, made from a git archive of 45847f0 with the drop-in unpacked over it, on canon v5.1.4 with
HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0, each suite by its own command, & every fault planted by Faults/plant.py from
Faults/v1.1.4.json, & from Faults/v1.1.3.json but F113-29, whose upgrade test began at v1.1.2. The browser was Chrome for Testing
153.0.8010.12, headless, driven by Playwright 1.63.0, & cloudCore.php was answered through the browser check's server on the sandbox's
loopback:
  test_apps-cli.php                  80 checks, every one passed, inside contained.sh. F114-09 to F114-13 & F114-20, planted in the App
                                     Core, each failed the check it names, & the control, C114-03, passed. Its first draft passed with
                                     Cross-Origin-Resource-Policy same-origin on an app's files, which stopped Notes in Chrome, so the
                                     check of that header names what a page of no site needs now.
  test_hrcloud3-cli.php              285 checks, every one passed, inside contained-install.sh. Its Part 16 holds apps, the write action &
                                     the policy that keeps every page out of every frame. F114-15 to F114-18 & F114-24 each failed the
                                     check it names. Its first run failed 12 checks, each the suite's own: it still counted 16 files
                                     the loader serves, logged no Apps asset, & its Part 16 asked for bob's pages after Part 15 signed
                                     him out.
  test_userkeys-cli.php              65 checks, every one passed, inside contained.sh. F114-01, F114-03 & F114-04 each failed the check it
                                     names, & the control, C114-01, passed.
  test_administration-cli.php        60 checks, every one passed, inside contained.sh. F114-02 failed the check it names.
  test_install-cli.php               72 checks, every one passed, inside contained-install.sh. F114-05 failed the check it names.
  Every other suite but test_starter-cli.php passed, inside contained.sh, 2,501 checks over twenty one suites. run-suites.sh gave every
  count again, ten times over.
  The browser check passed in every mode, none with 238 checks, install 242, user 271, choice 300, compress 254 & mark 238, & its found
  steps, in modes install & user, passed four times more. vnu found no error in the 346 pages the six modes saved. F114-14, F114-19,
  F114-21 & F114-22 each failed the check it names in mode none, & F114-23 in mode user.
  The upgrade test from v1.1.3, 13 checks, every one passed. F114-06 to F114-08 each failed the check it names, & the control, C114-02,
  passed.
  v1.1.3.json's faults but F113-29, planted in this tree, each failed the check it names, & both its controls passed, but F113-32, which
  takes both of the Engine's framing headers out. From v1.1.4 every page HRCloud3 draws is sent frame-ancestors 'none' as well, so the
  framing step still sees the sign in page refused, & passes, as it should. v1.1.4.json declares the same fault as F114-24, which
  test_hrcloud3-cli.php failed by its check of both of the Engine's headers.
  planter-check.json's five faults came out SURVIVED, KILLED ELSEWHERE, CAUGHT, NOT PLANTED & KILLED, as each says it must, & the
  planter exited 1.
  Testing found four faults of HRCloud3's, each fixed before this run: app files sent same-origin, which a page of no site cannot load;
  a sign out sent while the key was being traded, which left the tab signed in; the Files page drawing an answer to a listing it had
  since replaced; & an account action sent while the key was being traded, so what a recovery key unlocked was kept for the key the
  trade spent. The browser check found the last three once it answered cloudCore.php through a server, where requests are answered side
  by side as Apache answers them. Before then a route answered each in turn, & never handed PHP the Sec-Fetch headers, which the browser
  adds after a route sees a request. Five of its steps read the page before it had settled, & wait for it now.

From the root of the HRCloud3 v1.1.3 tree, made from a git archive of 8509e30 with the second delivery's drop-in unpacked over it, on
canon v5.1.0 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0, each suite by its own command, & every fault planted by
Faults/plant.py from Faults/v1.1.3.json. The browser was Chrome for Testing 153.0.8010.12, driven by Playwright 1.63.0:
  test_administration-cli.php        60 checks, every one passed, inside contained.sh. Its Part 10 holds the appearance action. F113-01
                                     to F113-08, planted in it, each failed the check it names. One more, the record's lock left to the
                                     end of its handle, cannot be seen, because PHP frees a lock with the handle that holds it as
                                     setAccountAppearance() returns, & it is planter-check.json's P113-01.
  test_pages-cli.php                 67 checks, every one passed, inside contained.sh. Its Part 9 holds a kept choice on the request's
                                     rung. F113-11 to F113-14 each failed the check it names, & the control, C113-01, passed.
  test_userkeys-cli.php              60 checks, every one passed, inside contained.sh. F113-15 failed the check it names.
  test_hrcloud3-cli.php              271 checks, every one passed, inside contained-install.sh. Its Part 8 holds the appearance through
                                     php-cgi. F113-10 failed the check it names.
  Every other suite but test_starter-cli.php passed, inside contained.sh, 2,128 checks with test_administration-cli.php's,
  test_pages-cli.php's & test_userkeys-cli.php's. run-suites.sh gave every count again, with test_install-cli.php inside
  contained-install.sh.
  The browser check passed in every mode, none with 206 checks, install 212, user 240, choice 270, compress 224 & mark 206, & vnu
  found no error in the 308 pages they saved. F113-20 to F113-28, planted in the settings page, & F113-31, in its level dialog,
  each failed the check it names, F113-30, a block drawn inside a button, failed vnu, & the control, C113-02, passed. With both
  headers taken out of sendFramingPolicy(), F113-32, the framing step failed in each of the six modes, & in none did anything else.
  The upgrade test from v1.1.2, 11 checks, every one passed. F113-29 failed the check it names.
  planter-check.json's five faults came out SURVIVED, KILLED ELSEWHERE, CAUGHT, NOT PLANTED & KILLED, as each says it must, & the
  planter exited 1.
  The planter's first run, on a draft of this tree, found faults in the tools themselves, each fixed before this run: the planter
  read the suite pages as vnu's pages:<mode>, & two faults ended the browser check with an exception before the check they name
  ran, because Playwright will not press a button marked aria-disabled. Writing planter-check.json found that the planter's
  summary counted a fault it could not plant as planted, which is fixed too.
  The first delivery's framing step looked for the frame by its name & a chrome-error: address. Chrome for Testing 158 gives a
  frame it refused neither, so the step failed with the protection & without it. From the second delivery it judges what the
  browser reports of the refusal, & every run names the browser it used.

From the root of the HRCloud3 v1.1.2 tree, on canon v5.1.0 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_administration-cli.php        50 checks, every one passed, inside contained.sh. Of seventy faults planted in what the
                                     Engine does from v1.1.2, sixty six failed its first draft. A logfile opened whatever kind
                                     of file it was has a check of its own now, & fails it, through a stand-in for fopen() that
                                     notes every file it opens. The other three leave the framing policy or the opener policy
                                     unasked for, or unwarned of where something was written first, at the call only a page
                                     reaches, & each failed test_hrcloud3-cli.php's first draft.
  test_hrcloud3-cli.php              263 checks, every one passed, inside contained-install.sh. Its Part 15 holds the Admin page
                                     & the policies every page is sent. Of fourteen faults planted in what HRCloud3 & the Admin
                                     page do from v1.1.2, each failed its first draft.
  test_userkeys-cli.php              60 checks, every one passed, inside contained.sh.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  2,105 checks with test_administration-cli.php's & test_userkeys-cli.php's.

From the root of the HRCloud3 v1.1.1 tree, on canon v5.1.0 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_storage-cli.php               255 checks, every one passed, inside contained.sh. Its Part 18 holds compression. Of twenty
                                     seven faults planted in what the Storage Core does from v1.1.1, twenty six failed its first
                                     draft, one of them through test_hrcloud3-cli.php. A name with no dot read as though it were all
                                     extension has a check of its own now, & fails it.
  test_encryption-cli.php            115 checks, every one passed, inside contained.sh. Its Part 14 holds the compressed format. Of
                                     twenty one faults planted in the Encryption Core's compression, eighteen failed its first
                                     draft. A chunk placed past what its file's chunks take, & a chunk read that does not hold its
                                     length, have checks of their own now, & fail it. The last kept a chunk marked 2, which the
                                     reader's second guard throws away, so nothing it holds is ever handed on. Its first run found
                                     one fault of the core's, fixed before release: an encrypted file longer than its header says
                                     was encrypted again, which canon's reencryptFileStream() refuses. A compressed file is held to
                                     its footer too now.
  test_userkeys-cli.php              60 checks, every one passed, inside contained.sh.
  test_hrcloud3-cli.php              243 checks, every one passed, inside contained-install.sh. Its Part 14 holds compression
                                     through php-cgi.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  2,055 checks with test_storage-cli.php's, test_encryption-cli.php's & test_userkeys-cli.php's.

From the root of the HRCloud3 v1.1.0 tree, on canon v5.0.1 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_storage-cli.php               237 checks, every one passed, inside contained.sh. Its Part 17 holds sealed names, search & the
                                     rules for organizing files. Of twenty faults planted in what the Storage Core does from v1.1.0,
                                     thirteen failed its first draft. Six it did not fail each have a check of their own now, & fail
                                     it: a name of 127 bytes looked up as a shorter one would be, an IV whose line has no end taken
                                     for a whole one, the data key outranking a user's, a later rule winning, a search finding a
                                     hidden name by what it is on the disk, & a thirty third rule. The last made a folder's IV with a
                                     mode that follows a link, which only another request racing this one could ever show.
  test_encryption-cli.php            94 checks, every one passed, inside contained.sh. Of fifteen faults planted in the Encryption
                                     Core's names, eleven failed its first draft, & a name of nothing, which the core never seals,
                                     opening, has a check of its own now. Two each took away one of the reader's two guards against a
                                     second spelling of the same bytes, which the other still kept, & the suite fails both taken away
                                     at once. The last kept twelve bits where sixteen were kept, which is all the writer ever holds.
  test_userkeys-cli.php              60 checks, every one passed, inside contained.sh. Of thirteen faults planted in the agreement,
                                     eleven failed its first draft. A file a byte order mark takes past 256 KiB read, & a hash
                                     shorter than 64 digits taken, have checks of their own now, & fail it.
  test_hrcloud3-cli.php              228 checks, every one passed, inside contained-install.sh. Of nine faults planted in HRAI, eight
                                     failed its first draft, & a visitor who must sign in first being greeted has a check now.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  1,696 checks with test_storage-cli.php's, test_encryption-cli.php's & test_userkeys-cli.php's.

From the root of the HRCloud3 v1.0.5 tree, on canon v5.0.1 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_storage-cli.php               207 checks, every one passed, inside contained.sh. Its Part 16 holds the listing that
                                     finds a plain file. Of thirty two faults planted in what the Storage Core does from v1.0.5,
                                     thirty failed its first draft. One, a folder judged as a file is, could not fail it on a
                                     disk that gives a folder two links, & it now holds a check that gives a folder one, as
                                     btrfs does. The other changed a warning's last character, which a check that finds text in
                                     the log cannot see, & a fault that changes the warning's words failed it. Before the suite
                                     was written, reading the change found that a space whose record of keys could not be read
                                     would have read every file in it as plain, & that a folder on another disk would have had
                                     its space walked again at every listing, & each is fixed & checked.
  test_hrcloud3-cli.php              209 checks, every one passed, inside contained-install.sh. Five faults planted in the
                                     settings page's forms, & one in the list action, each failed it.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  1,640 checks with test_storage-cli.php's.

From the root of the HRCloud3 v1.0.4 tree, on canon v5.0.1 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_hrcloud3-cli.php              207 checks, every one passed, inside contained-install.sh. Thirteen planted faults in
                                     engine.php, each failed it. Two survived its first draft, which now holds a check for each:
                                     a config.php from v1.0.3 repaired, & --Recovery Keys-- named as having no effect only once
                                     it is changed. Six faults in the Authentication Core that test_userkeys-cli.php's first
                                     draft let through failed it. Running -fp without sodium, & with a folder holding the
                                     install secret's name, found that -fp exited 0 while it said the secret was not in Secrets,
                                     which is fixed & checked.
  test_userkeys-cli.php              45 checks, every one passed, inside contained.sh. Thirty six planted faults in the
                                     Authentication Core, each failed it or test_hrcloud3-cli.php. Six survived both first
                                     drafts, & it now holds a check for each: a recovery key, & a seal, let go & written where
                                     nothing else in the record changes, a wrong password at an unlock left uncounted, a notice
                                     mailed only where a recovery key was let go, by either of two faults, & the page refusing
                                     to make one with no password typed. Its Part 9 keeps a key whose identifier is only digits,
                                     which the browser found a sign in could not keep, & which is fixed.
  test_encryption-cli.php            83 checks, every one passed, inside contained.sh. Its new check failed on the Encryption
                                     Core before the fix for a key whose identifier is only digits, as test_userkeys-cli.php's
                                     did.
  test_storage-cli.php               199 checks, every one passed, inside contained.sh. Of seventy one faults planted in what
                                     the Storage Core does from v1.0.4, fifty six failed its first draft. Of the fifteen left,
                                     it now holds a check for fourteen: a shared record never offering a choice, what install &
                                     user each need to be usable, a record in a library that offers no choice never read, a link
                                     leading nowhere, a short write & a file that would not close, a level the disk would not
                                     take, never recorded & warned of, a raise to user giving a key, the data key needed &
                                     recovery keys named for a library its users may only raise, a walk that answered nothing
                                     readable, & the spaces a run leaves counted by library. The last cannot fail it, because at
                                     the install level the walk never reseals with the data key, the key every file there is
                                     already encrypted with.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  1,632 checks with test_storage-cli.php's, test_encryption-cli.php's & test_userkeys-cli.php's.

From the root of the HRCloud3 v1.0.3 tree, on canon v5.0.1 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_hrcloud3-cli.php              187 checks, every one passed, inside contained-install.sh. Eleven planted faults, in the
                                     page state the Authentication Core gives, the libraries & convert actions, the Authentication
                                     Manager & the settings page, each failed it. Its first run failed 2 checks that held v1.0.2's
                                     answers, a library named without its level & a refusal of --storage --encrypt.
  test_userkeys-cli.php              36 checks, every one passed, inside contained.sh. Thirty three planted faults in the
                                     Authentication Core, each failed it. Seven survived its first draft, which now holds a check
                                     for each: a record of more than 64 keys, a key given where no library is at the user level
                                     while every key was locked, a key open & unsealed while a recovery key is set, a key the record
                                     would no longer wrap handed back, a ring for the key before kept as the ring of the key now, &
                                     a recovery key that unlocks nothing & a wrong password each left uncounted. Why two of them
                                     survived found two faults in the core, each fixed & checked: a key an older recovery key
                                     unlocked stayed sealed for that one alone, & a recovery key made while a change of password was
                                     cut short sealed none of the keys the password the account kept opens.
  test_encryption-cli.php            82 checks, every one passed, inside contained.sh. Twenty one planted faults in the Encryption
                                     Core's new functions, each failed it. Six survived its first draft, which now holds a check for
                                     each: a cost whose memory is below the floor, a recovery key's last three bits, L read as 1, a
                                     ring whose keys are not the ones their identifiers name, a ring of more than 64 keys, & an empty
                                     file whose one chunk does not open encrypted again. Two survived because the recovery key the
                                     suite made at random held no 1, or its last character was not 0, & it now makes one that does.
  test_storage-cli.php               177 checks, every one passed, inside contained.sh. Thirty one planted faults in what the
                                     Storage Core does at the user level, each failed it. Seven survived its first draft, which now
                                     holds a check for each: a key the account no longer holds, the trash's own records sealed, a
                                     walk that met a file it could not seal recorded as done, by either of two faults, the record of
                                     a sealed space kept after a sweep put a file back or a run encrypted one, & a run that took no
                                     space's lock. Three of its checks kill a page in a process of its own, at the moment a file is
                                     set aside & at the moment its copy takes its name, & the next request finishes each.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  1,600 checks with test_storage-cli.php's, test_encryption-cli.php's & test_userkeys-cli.php's.

From the root of the HRCloud3 v1.0.2 tree, on canon v5.0.1 with HRCloud3's changes, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_hrcloud3-cli.php              157 checks, every one passed, inside contained-install.sh. Thirteen planted faults in the
                                     Engine & the Storage Core, twelve of which failed it. The one left, the records of the keys
                                     counted read whatever --storage --keys exits with, changes nothing, because it prints that
                                     they were read only where it exits 0. Its first run failed 1 check, which expected the
                                     install secret to be named for HRCloud3's identity, as the data key is, & not for its name.
  test_encryption-cli.php            68 checks, every one passed, inside contained.sh. Thirty one planted faults in the Encryption
                                     Core, thirty of which failed it. One, a key placed where its mode could not be set, survived
                                     its first draft, which now holds a check for it. The one left lets a chunk past the last
                                     through a bound, & that chunk is refused all the same, because nothing of it opens. Two more,
                                     a key never handed to the disk & one the disk would not take given its name all the same,
                                     each failed it.
  test_storage-cli.php               149 checks, every one passed, inside contained.sh. Forty planted faults in what the Storage
                                     Core does with encryption, each failed it. Eight survived its first draft, which now holds a
                                     check for each: another key's file copied into a library at the install level, a file
                                     swapped for one of the same size & time, a file set aside where a change was already seen,
                                     a key that failed its own sanity check used, a copy made without the Encryption Core, a half
                                     encrypted upload left behind, & a file set aside whose size or second name was not compared.
                                     Thirty six more, planted once a run of --storage --encrypt that stops was made to lose
                                     nothing, each failed it, among them a sweep that takes a folder a file is set aside in, a
                                     file set aside without a record, a damaged record read, a file from a folder the trash held
                                     let go, & a run that puts nothing back. Two survived its first draft, which now holds a check
                                     for each: a copy the disk would not take used all the same, & a folder on the way back to a
                                     file joined to the rest, & a link in it followed. Two of its runs are killed with SIGKILL in
                                     a process of their own, at the moment a file is set aside & at the moment its copy takes its
                                     name, & the next run finishes each.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  1,522 checks with test_storage-cli.php's & test_encryption-cli.php's.

From the root of the HRCloud3 v1.0.1 tree, on canon v5.0.1, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_hrcloud3-cli.php              128 checks, every one passed, inside contained-install.sh. Three planted faults, each failed
                                     it: no Resources/ScanCore in $EngineRetiredPaths, -c now sweeping by 60 minutes, & a core
                                     declaring a version its pin does not name, which stops it before it runs anything. Its first
                                     run failed 8 checks that held the v1.0.0 Engine's versions written into them.
  Every other suite but test_starter-cli.php passed, inside contained.sh, test_install-cli.php inside contained-install.sh,
  1,377 checks, test_limits-cli.php's 31 among them.
  ScanCore's own scancore-check-cli.php & scancore-test-cli.php passed, from its folder, inside contained.sh, all 98 cases.

From the root of the HRCloud3 v1.0.0 tree, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_hrcloud3-cli.php              127 checks, every one passed, inside contained-install.sh. Fifteen planted faults, fourteen
                                     of which failed it: a signed out request drawn a page, no nosniff, no buffer let go, no spaces
                                     removed with an account, a repair that skips a section, the quota & the reserve called inert,
                                     no sweep, no Libraries in the contract, no Files page, every writer deleting forever, an
                                     upload with no author, every interface offered & verbose logging off. The one left, no line
                                     turning compression off, changes nothing a request sees. Its first runs found a repair that
                                     could not add a section, warnings PHP raised for a missing file, & a reader shown a shared
                                     library's trash.
  test_storage-cli.php               72 checks, every one passed, inside contained.sh. Thirty four planted faults in the Storage
                                     Core, each failed it, twelve of them in who added what. Two of the others, a sweep taking the
                                     wrong entry & /tmp allowed for a library, survived its first draft, which now holds a check for
                                     each.
  Every other suite but test_starter-cli.php passed, inside contained.sh, 1,274 checks, test_pages-cli.php's 54 among them.

From the root of the HRCloud3 v0.9.9 tree, with PHP 8.3.6 & bubblewrap 0.9.0:
  test_hrcloud3-cli.php              62 checks, every one passed, inside contained-install.sh. Ten planted faults, each failed it:
                                     the served location guard in engine.php, a password change that ends no sign in, an address
                                     change that sends no notice or sends its code to the old address, every sign in landing home,
                                     a page that cannot be drawn answered 200, no hosted assets, a page with no stylesheet, no
                                     provenance log & the settings page left out of the contract.
  test_pages-cli.php                 54 checks, every one passed, inside contained.sh. Thirteen planted faults in the Page Core,
                                     each failed it. Two of them, a newer interface accepted & a page built after preparePages()
                                     could not choose, survived its first draft, which now holds a check for each. Its first run
                                     found a language code ending in a line break accepted, because a pattern lacked D.
  Every other suite but test_starter-cli.php passed as it does from the Starter's assembly, inside contained.sh, 1,220 checks.

From the root of the HRCloud3 v0.9.8 tree:
  test_hrcloud3-cli.php              34 checks, every one passed, inside contained-install.sh. Four planted faults in the contract,
                                     each failed it: registration on by default, no UserLoc, Documentation left out of the layout
                                     & no AccountLocation.
