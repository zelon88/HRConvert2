<?php
// / This file is generated from Resources/Contract/config-template.php & Resources/Engine/config-template.php. Edit the values below, never the structure.
// / A repair adds whatever either template holds & keeps every value set here. A structural edit is lost when the file is generated again.
// / -----------------------------------------------------------------------------------
// / Copyright information ...
// / HRConvert2, Copyright on 9/22/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application information ...
// / This application is designed to provide a web-interface for converting file formats
// / on a server for users of any web browser without authentication. 
// /
// / File information ...
// / v4.5.1.
// / This file contains the configuration information for HRConvert2.
// / Fill out this file completely & accurately before running the application.
// / Serious filesystem damage could occur from incorrect directory settings.
// / Be careful to preserve all syntax & formatting.
// /
// / Hardware requirements ...
// / See the application's README, where its requirements are kept & checked.
// /
// / Dependency requirements ...
// / The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine's half & the application's, & nothing else.
// / Run  php convertCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Refuse direct execution. This file is a component & has no standalone context.
// / This halt cannot use quickDie. Reaching this line means convertCore.php was never
// / loaded, so quickDie is not defined & calling it would replace a clear refusal with an
// / undefined function error.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-2: This file cannot process your request! Please submit your file to convertCore.php instead!'.PHP_EOL);
// / -----------------------------------------------------------------------------------

// / ------------------------------
// /  --Config Version--
// /   The version of HRConvert2 in which this config file last gained or lost a setting.
// /   The core refuses to run against a config file that is missing settings it requires.
// /   Do not change this value by hand. An update & --config --repair keep it current.
$ConfigVersion = 'v4.2.8';
// / ------------------------------

// / ------------------------------
// / ---Security Informations---
// /
// /  --Server URL--
// /   Externally or internally accessible domain or IP.
// /   Do not include a trailing slash.
// /   Default is localhost.
$URL = 'localhost';
// /  --Enable Memory Protection--
// /   This application includes an extremely robust, heavily fortified memory protection routines.
// /   The memory routines contained in this application are designed to protect sensitive data against debugging tools.
// /   The memory routines contained in this application rely on defensive coding standards established in 'Documentation/CODING_CONVENTIONS.txt'.
// /   This setting controls the default fallback behaviour in the event that a sensitive memory operation failed to cleanup sensitive memory.
// /   If set to TRUE, failed memory protection operations are considered fatal. 
// /   If set to TRUE, the core will produce fatal ERROR 40000 upon failure of a sensitive memory cleanup operation.
// /   If set to FALSE, failed memory protection operations are not considered fatal.
// /   If set to FALSE, failed memory protection operations will result in a non-fatal WARNING being written to the logfile.
// /   If this is set to TRUE or FALSE, a failed memory protection operation will result in a log entry containing the origin function.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$EnableMemoryProtection = TRUE;
// /  --Delete Build Environment--
// /   Automatically remove the build environment when it is no longer needed.
// /   Production servers should not keep the 'Build' folder in the installation as a security precaution.
// /   If set to TRUE, the Dockerfile in Documentation/Build & any 'Build' folder in the root of the
// /   installation are deleted. Only the files directly inside that 'Build' folder are
// /   removed. A folder inside it is left where it is & the failure is logged as error 26000.
// /   Documentation/Build itself is NOT removed. The Resource Manager & the source builds read scripts
// /   from it while the application runs.
// /   If set to FALSE, nothing is deleted.
// /   A build environment could be used by an adversary to obtain configuration information about the application or server.
// /   This will NOT remove any documentation, logs, or required configuration files.
// /   If you want to keep the 'Build' folder, move it out of the installation before setting this to TRUE.
// /   It is recommended to eventually set this to TRUE.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$DeleteBuildEnvironment = FALSE;
// /  --Delete Development Documentation--
// /   Automatically remove 'README.md' & 'Documentation/CHANGELOG.txt' files when they are no longer needed.
// /   Production servers should not keep these files in the installation as a security precaution.
// /   If set to TRUE, the 'README.md' & 'Documentation/CHANGELOG.txt' files will be deleted.
// /   If set to FALSE, the 'README.md' & 'Documentation/CHANGELOG.txt' files will NOT be deleted.
// /   These files could be used by an adversary to obtain configuration information about the application or server.
// /   This will NOT remove any other documentation, logs, or required configuration files.
// /   If you want to keep these files, move them out of the installation before setting this to TRUE.
// /   It is recommended to eventually set this to TRUE.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$DeleteDevelopmentDocumentation = FALSE;
// /  --Maintain HTAccess--
// /   Whether the application writes & maintains the .htaccess that protects its DATA directory.
// /   The DATA directory sits inside the web root & holds the files users upload & convert,
// /   because a browser has to be able to fetch them by URL. That makes the web server hand
// /   out user supplied content from this application's own origin, & for any format a
// /   browser treats as ACTIVE that content is code rather than data. An SVG is the clear
// /   case; it is served as image/svg+xml & a script element inside it executes.
// /   The rules that close this belong in the server configuration, which the -fp argument
// /   writes & activates. The .htaccess is the FALLBACK for a server this cannot configure.
// /   If set to TRUE, the -fp & --setup arguments write the file, & every web request checks
// /   that it still matches this release & rewrites it when it does not.
// /   If set to FALSE, the file is never written, & a file this application previously wrote
// /   is REMOVED so that turning this off actually takes effect. A file an administrator
// /   wrote themselves is never touched either way.
// /   Set this to FALSE where the DATA rules are already applied in the server configuration
// /   & a second copy in a .htaccess would be redundant, or where policy forbids the
// /   application writing into the web root at all.
// /   Turning this off does NOT make the DATA directory safe by itself. Run the -fp argument
// /   & read the DATA exposure line it prints to confirm the tree is still protected.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$MaintainHTAccess = TRUE;
// /  --Require Sandbox--
// /   Whether a conversion or a scan is refused where no sandbox can be built for its tool, or has it run without one.
// /   Each tool parses an untrusted file, & most of them have a history of memory corruption bugs. Bubblewrap bounds
// /   what a successful exploit can reach.
// /   If set to TRUE, a server without a working sandbox refuses every conversion & every scan that runs a tool.
// /   If set to FALSE, their tools run there without one, & every run writes a warning.
// /   THAT COMPROMISES THE HOST'S SECURITY. A tool's folder of its own holds nothing back without a sandbox. A file
// /   crafted to take over a converter then runs with everything the application can reach, every user's files, its
// /   settings & data, & the network.
// /   A tool whose sandbox profile sets RequireSandbox is refused either way, because it reads a file an upload names,
// /   which is no bug this setting can accept.
// /   A server that can build a sandbox always uses one. Where it cannot, the fix is to install or repair Bubblewrap, as
// /   README.md says, & not this setting.
// /   In a container this setting is not read. --Require Sandbox On Docker-- decides there.
// /   Run -v to see whether this server has a working sandbox.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$RequireSandbox = TRUE;
// /  --Require Sandbox On Docker--
// /   Whether a conversion or a scan is refused in a container where no sandbox can be built for its tool, or has it run
// /   without one.
// /   This is the container equivalent of --Require Sandbox--. Outside a container it is not read, & --Require Sandbox--
// /   decides there.
// /   Bubblewrap builds its sandbox from unprivileged user namespaces, & Docker's default seccomp & AppArmor profiles
// /   both block what that requires. A container started normally therefore has NO working sandbox.
// /   To give a container one, start it as README.md says, with the following options.
// /     --security-opt seccomp=unconfined
// /     --security-opt apparmor=unconfined
// /   No capability is needed, & --cap-add SYS_ADMIN does not build one.
// /   Some hosts, Ubuntu's from 23.10 among them, refuse a user namespace to any program no
// /   AppArmor profile grants one, whatever the container is given. Such a host needs a
// /   profile of its own, named in the place of unconfined.
// /   Documentation/ABOUT_NETWORK_ISOLATION.txt gives one, says what each option takes away
// /   & what a tool can see from inside a sandbox built in a container.
// /   If set to TRUE, a container without a working sandbox refuses every conversion & every scan that runs a tool, as a
// /   server does. Where --Virus Scanning-- is TRUE & --User Virus Scanning-- FALSE, every upload is scanned as it arrives.
// /   That scan is refused with the rest, & an upload nothing scanned is not kept.
// /   The page, the log & -v each say why, & how the container is started.
// /   If set to FALSE, their tools run there without one, & every run writes a warning unless --Throw Sandbox Warning-- is
// /   FALSE. A tool whose sandbox profile sets RequireSandbox is refused either way, for the reason given above.
// /   THAT COMPROMISES THE HOST'S SECURITY. A tool's folder of its own holds nothing back without a sandbox. A file
// /   crafted to take over a converter then runs with everything the application can reach, every user's files, its
// /   settings & data, & the network.
// /   A container that can build a sandbox always uses one. Where it cannot, the fix is how it is started, & not this setting.
// /   Run -v inside the container to see whether a sandbox works.
// /   The container is detected automatically, by any one signal only a container leaves.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE, from HRConvert2 v4.5.1. It was FALSE until then, & an installation keeps what its config.php sets.
$RequireSandboxOnDocker = TRUE;
// /  --Require Current Dependency Approvals--
// /   Whether a pipeline is offered only while its record approves everything it runs.
// /   Each pipeline's folder holds a DEPENDENCY_APPROVALS.txt, a record of the dependencies it runs that says, for each one,
// /   who audited it, when, & when that approval expires. See Documentation/ABOUT_DEPENDENCIES.txt.
// /   An approval is current where its status is ADOPTED or OWNED & it has not expired. It holds through the day it
// /   expires on, in UTC, & an ADOPTED one expires on a 1 January, as ABOUT_DEPENDENCIES.txt says.
// /   If set to TRUE, a pipeline whose record holds an approval that is not current, or that cannot be read, is offered
// /   nowhere, & a request for it is refused with a warning.
// /   A virus scanner is a pipeline too. With --Virus Scanning-- TRUE, an upload or a conversion its scanner cannot scan is
// /   refused, so the record of the scanner --Default Virus Scanner-- names must approve what it runs before this is TRUE.
// /   If set to FALSE, every pipeline is offered whatever its record says, & one that runs on an approval that has lapsed
// /   writes a warning, once a request.
// /   Either way, -v & --setup --check-depends name every approval that is not current.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$RequireCurrentDependencyApprovals = FALSE;
// /  --Throw Sandbox Warning--
// /   Whether a tool run without a sandbox writes a warning to the log.
// /   One runs so only where no sandbox can be built & an administrator has turned --Require Sandbox-- off, or
// /   --Require Sandbox On Docker-- in a container. Each of the two says what that costs.
// /   If set to TRUE, every such run writes a warning. A busy server on which the
// /   sandbox is permanently unavailable will produce one per conversion.
// /   If set to FALSE, those warnings are suppressed. The state is still reported by
// /   -v & is still recorded once at startup.
// /   This does NOT suppress a refusal. A refusal is a failure & is always reported.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$ThrowSandboxWarning = TRUE;
// /  --Stream Duration Timeout--
// /   Set the maximum amount of time in minutes that FFMPEG will stream a file from a streaming provider for a user.
// /   This setting must be lower than the PHP execution timer. -fp writes one two minutes longer, so run -fp once this is changed.
// /   It may be longer than the --File Deletion Age Threshold--, from v4.5.1, because a session is not swept while something works in it.
// /   This setting is costly because it requires FFMPEG & the application to both maintain dedicated threads for the duration of the users stream.
// /   On popular public facing servers, setting this too high can result in the server becoming overwhelmed by on-going streams.
// /   Valid options are integers greater than 1, but not more than the PHP execution time.
// /   This option MUST be set higher than 0.
// /   Default is 15.
$StreamWatchTimeout = 15;
// /  --Stream Connection Timeout--
// /   Set the minimum amount of time in seconds that FFMPEG will wait after attempting to make a connection to a remote stream provider.
// /   Valid options are integers between 3 and 10.
// /   This option MUST be set higher than 2.
// /   Default is 10.
$StreamConnectionTimeout = 10;
// /  --Allow Streams Over HTTP--
// /   During stream conversions, the application will attempt to connect to the stream provider specified in the stream file provided by the user.
// /   If set to TRUE, the application will attempt to connect to non-encrypted, plain-text providers over HTTP when specified by the stream file.
// /   If set to FALSE, the application will not utilize HTTP.
// /   Requires FFMPEG v6.1 or later. Note that FFMPEG v2.0 through v6.0 carry a severe vulnerability related to downloading stream files.
// /   If you have FFMPEG v6.0 or earlier installed, disable Stream Conversions & remove m3u8 from the list of supported file formats.
// /   Check FFMPEG version by opening a terminal on the server and running 'ffmpeg -version'
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$AllowStreamOverHTTP = FALSE;
// /  --Maximum Stream Inspection Size--
// /   The Stream Inspector will download up to this many bytes of a manifest file for validation during operation.
// /   The max file potential download amount observed at the server per stream request is...
// /   --Stream Inspection Layers--  X  --StreamInspectionFilesPerLayer--  X  --MaxStreamInspectionFileSize--
// /   Valid options are integers greater than 940.
$MaxStreamInspectionFileSize = 8191;
// /  --Allow Unprivileged Namespaces--
// /   Permits the application to switch off kernel.apparmor_restrict_unprivileged_userns, as a last resort.
// /   Ubuntu 23.10 & later turn that restriction on, & every sandbox is built in an unprivileged namespace.
// /   Where the restriction is on, the application builds each sandbox through its own copy of bubblewrap, which only root & the web server's group may run.
// /   Where it is off, the system's bubblewrap builds them, because it needs no profile & stays up to date with the host.
// /   Its own AppArmor profile is attached to that copy, as Ubuntu attaches its own to Steam, Flatpak & Chrome.
// /   --setup --install-depends, --update-depends & --install-complete install the copy, & so does an update.
// /   -fp only installs the profile.
// /   Where the copy works, a restriction in force stays in force & this setting changes nothing.
// /   The restriction is never switched off to cover a copy that is missing or that the web server's account cannot run.
// /   One an earlier release switched off stays off until it is switched back on, & -fp then lets it go.
// /   Other programs on the host may rely on it by then, so the application never switches it back on itself.
// /   Once the copy is in place, -fp & -v say so & name the command that switches it back on.
// /   Where bubblewrap refuses a sandbox twice, the -fp argument switches the restriction off, & nothing else ever does.
// /   An attempt a time limit or a signal cut short is never taken for a refusal.
// /   The restriction protects a general purpose desktop from a hostile local user.
// /   On a dedicated appliance it disables the sandbox that isolates every hostile file the machine exists to process.
// /   That file is the threat which actually arrives on an appliance like this one.
// /   Set this to FALSE on a shared host carrying untrusted local users.
// /   The restriction is then never switched off, & one the application switched off is switched back on by the next -fp.
// /   Where kernel.apparmor_restrict_unprivileged_unconfined is 0, any local account can enter a profile that permits a
// /   namespace by name, this one & the distribution's own among them. Setting it to 1 closes that for every profile, &
// /   costs the application nothing, because its profile is attached by path rather than entered by name. Do so on a shared host.
// /   Where the copy does not work conversions & scans are refused, & the fix is to repair it, as README.md says.
// /   Turning --Require Sandbox-- off as well is no fix. It has every tool that may run without a sandbox do so, & says what that costs.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUnprivilegedNamespaces = TRUE;
// /  --Permitted Private Ranges--
// /   Private address ranges this server MAY fetch from, as CIDR, for stream inspection &
// /   URL downloads only.
// /
// /   Empty is the default & means what it has always meant. A private, reserved or
// /   loopback address is refused, & that is the right answer for anything a stranger can
// /   reach.
// /
// /   It is not the right answer everywhere. An intranet installation with a media server
// /   at 10.0.4.20 or a NAS at 192.168.1.50 is asking this application to reach a resource
// /   the administrator owns, on a network nobody outside can address. Refusing that is
// /   not security, it is an application refusing to do its job on the network it was
// /   installed on.
// /
// /   Example:
// /     $PermittedPrivateRanges = array('10.0.4.0/24', '192.168.1.0/24');
// /
// /   NAME THE SMALLEST RANGE THAT CONTAINS WHAT YOU NEED. '10.0.0.0/8' permits sixteen
// /   million addresses & every service on all of them, including things nobody remembers
// /   installing. A /24 around one server is a decision. A /8 is a shrug.
// /
// /   Three ranges are refused NO MATTER WHAT IS LISTED HERE & listing them does nothing.
// /     127.0.0.0/8 & ::1     This host. Every service bound to localhost was bound there
// /                           precisely so nothing off this machine could reach it, & a
// /                           fetcher that reaches them hands that decision to whoever can
// /                           type a URL.
// /     169.254.0.0/16        Link local, which is where cloud metadata lives. Reaching
// /                           169.254.169.254 on a cloud host returns credentials.
// /     ::ffff:0:0/96 forms   IPv4 written as IPv6. The address is judged after unwrapping,
// /                           so this is not a range you can list your way around.
// /
// /   Every fetch from a permitted range is logged as a warning naming the address, because
// /   an allowance an administrator forgot they made should be visible in a log rather than
// /   only in this file.
// /   Default is an empty array.
$PermittedPrivateRanges = array();
// /  --URL Download Maximum Bytes--
// /   The largest file this server will fetch on a user's behalf, in bytes.
// /   A fetch is a stranger spending YOUR bandwidth & YOUR disk, so it needs a ceiling that
// /   an upload does not, because an upload is bounded by what a browser will push.
// /   The fetch asks for no more than this figure. A server that honours the request stops
// /   at it, & the file is placed & reported as truncated. A server that ignores the request
// /   & sends more fails the fetch instead, & nothing is placed.
// /   0 means no ceiling. Do not use 0 on anything a stranger can reach.
// /   Valid options are integers 0 and larger.
// /   Anything else is replaced with the default & a warning is written.
// /   Default is 2147483648, which is two gigabytes.
$URLDownloadMaximumBytes = 2147483648;
// /  --Scan URL Downloads--
// /   Whether a fetched file is scanned before it is placed in the session.
// /   An upload is scanned. A fetch was not, which meant the easiest way to get an
// /   unscanned file onto this server was to ask it to fetch one.
// /   The scanner is whichever --Default Virus Scanner-- names.
// /   A file that fails a scan is NOT placed in the session & the temporary copy is
// /   removed, so nothing infected reaches a place a user can convert or download it from.
// /   Default is TRUE.
$ScanURLDownloads = TRUE;
// /  --Default Virus Scanner--
// /   Which scanner runs when the application scans a file on its own.
// /   The name matches a scanner pipeline's family, case insensitively, so the scanners on
// /   offer are the scanner pipelines the application ships & any an installation adds.
// /     scancore   Ships inside the application, so it is present wherever it is. The default.
// /     clamav     Installed on the host. Better signatures, & it has to be there.
// /   It is read only where the application's contract maps the scanner a shared layer asks for.
// /   A user may choose the other one if the interface offers it. This decides what runs
// /   when nobody chose.
// /   A name no pipeline provides is an error rather than a silent fall back to whatever
// /   happens to be installed, because a scan that quietly used a different scanner than
// /   the one an administrator configured is worse than a scan that refused.
// /   Default is 'scancore'.
$DefaultVirusScanner = 'scancore';
// /  --Record Events--
// /   Whether what the application does & finds is written to the event record, in the Events folder of the data location.
// /   An event is one line of JSON, such as a scan that began or a file that was found. The application decides what is an event.
// /   The application does its work & reports it the same whether this is TRUE or FALSE.
// /   Only root keeps or reads the record, & only root can open the Events folder, because an event may name files on this server.
// /   It was HRProtect's setting until v4.3.1, when the Event Core became the Engine's.
// /   See Documentation/ABOUT_EVENTS.txt.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$RecordEvents = TRUE;
// /  --Environment Manager May Repair--
// /   Whether the Environment Manager may change this host, or only report on it.
// /   It runs as root on a timer, opens no socket & reads no input from anywhere but this
// /   file. See Documentation/ABOUT_ENVIRONMENT_MANAGER.txt.
// /   FALSE means it looks, logs what has drifted & changes nothing. That is the default &
// /   is what a new installation should run until an administrator has read what it WOULD
// /   have done.
// /   TRUE means it also repairs, once a day, & a repair is what --fix-permissions does. It
// /   calls the same function, so there is no second definition of a correct installation.
// /   The one difference is that nobody is watching it, so it starts & enables no service.
// /   A repair is logged as a warning rather than as normal activity, because an
// /   installation repairing the same thing every day is not healthy.
// /   Default is FALSE.
$EnvironmentManagerMayRepair = FALSE;
// /  --Environment Manager May Rewrite Configs--
// /   Whether a permitted repair may rewrite the host configuration this application owns.
// /   Only ever applies when --Environment Manager May Repair-- is TRUE. --fix-permissions
// /   typed by an administrator rewrites them whatever this says.
// /   Those are the application's OWN drop ins, settings & policies. The php drop in in the php
// /   conf.d & the Apache configuration in conf-available, each named after the application,
// /   the sandbox kernel settings & the policies & AppArmor profiles this application ships. With this FALSE each
// /   one is checked, reported & left exactly as it is. This defaults to TRUE while repair
// /   itself defaults to FALSE, because every one of them is something this application writes.
// /   Set it FALSE if you have tuned one of those files by hand. A rewrite reverts it to
// /   the shipped version silently & you will find out at the next conversion.
// /   Default is TRUE.
$EnvironmentManagerMayRewriteConfigs = TRUE;
// /  --Enable Authentication--
// /   Usernames & passwords. A user who signs in keeps their files in a folder of their own,
// /   which no sweep removes, & every other visitor works exactly as before.
// /   No cookie is ever set. A signed in page holds a short lived key in its memory & trades
// /   it for a new one on a timer, so closing the tab ends the sign in.
// /   Accounts are kept in Accounts & each user's files in Users, both in the data location
// /   & outside the web root. -fp makes both, whether or not this is on.
// /   Confirming an address & recovering an account need the Email Core & a mail system on
// /   this host. Without them, signing in with valid credentials still works, & --config
// /   names what is missing.
// /   See Documentation/ABOUT_AUTHENTICATION.txt.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$EnableAuthentication = FALSE;
// /  --Allow Anonymous Visitors--
// /   Whether a visitor who has not signed in may still use this server, in a session that
// /   is removed after --File Deletion Age Threshold-- as every session always has been.
// /   Set it FALSE to require every visitor to sign in first.
// /   Requires --Enable Authentication--.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowAnonymousVisitors = TRUE;
// /  --Allow Registration--
// /   Whether a visitor may create an account of their own.
// /   Set it FALSE to have only an administrator create accounts, with --account --add.
// /   Requires --Enable Authentication--.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowRegistration = TRUE;
// /  --Require Email Confirmation--
// /   Whether a new account must confirm its address with a code emailed to it before it
// /   may sign in. An account an administrator creates is confirmed already.
// /   Requires --Allow Registration--.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$RequireEmailConfirmation = TRUE;
// /  --User Storage Quota--
// /   The megabytes each signed in user may keep. A write that would take them past it is
// /   refused. Set it to 0 for no limit.
// /   The listener keeps the quota, as it keeps the storage reserve, so it is kept only where
// /   --Enable Resource Awareness-- is TRUE & the listener runs.
// /   An application that offers libraries keeps it for every write to a user's own library
// /   itself, listener or not, & counts their trash, because a trash still fills the disk.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 0 and larger.
// /   Default is 1024.
$UserStorageQuota = 1024;
// /  --Sign In Key Lifetime--
// /   The seconds a signed in page's key may be presented for. A page trades it for a new
// /   one long before then. A key that is not traded in time ends the sign in.
// /   Values below 10 are raised to 10.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 10 and larger.
// /   Default is 30.
$SignInKeyLifetime = 30;
// /  --Sign In Exchange Interval--
// /   The seconds between a page's trades. It is held to half of --Sign In Key Lifetime-- at
// /   most, so every key is traded at least twice before its life is over.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 2 and larger.
// /   Default is 6.
$SignInExchangeInterval = 6;
// /  --Sign In Upload Pass Window--
// /   The seconds within which an upload must begin once its page is given a pass for it. A
// /   signed in page takes a pass just before each upload, & the pass signs that upload in
// /   however long it takes, where it began inside this window, so the window covers only the
// /   pass reaching the page & the upload's first line reaching the server. A pass is spent as
// /   its upload is judged. Values below 1 are raised to 1, & values above
// /   --Sign In Key Lifetime-- are lowered to it.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 1 and larger.
// /   Default is 5.
$SignInUploadPassWindow = 5;
// /  --Sign In Maximum Lifetime--
// /   The seconds a sign in may last however busy its page is, after which the user signs
// /   in again. Set it to 0 to let a sign in last as long as its page is open.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 0 and larger.
// /   Default is 43200, which is twelve hours.
$SignInMaximumLifetime = 43200;
// /  --Minimum Password Length--
// /   The fewest characters a new password may have. Values below 8 are raised to 8.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 8 and larger.
// /   Default is 12.
$MinimumPasswordLength = 12;
// /  --Sign In Attempt Limit--
// /   The failed attempts an account, or an address a request comes from, may make inside
// /   --Sign In Attempt Window-- before every further attempt is refused until the oldest
// /   is that old. It limits registrations, codes & recovery requests from an address too.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 1 and larger.
// /   Default is 5.
$SignInAttemptLimit = 5;
// /  --Sign In Attempt Window--
// /   The seconds --Sign In Attempt Limit-- counts over. Values below 60 are raised to 60.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 60 and larger.
// /   Default is 900, which is fifteen minutes.
$SignInAttemptWindow = 900;
// /  --Unconfirmed Account Lifetime--
// /   The seconds a new account has to confirm its address, & the life of the code sent to
// /   it. An account still unconfirmed after it is removed. Values below 600 are raised to 600.
// /   Requires --Require Email Confirmation--.
// /   Valid options are integers 600 and larger.
// /   Default is 86400, which is one day.
$UnconfirmedAccountLifetime = 86400;
// /  --Recovery Code Lifetime--
// /   The seconds a recovery code may be used for. Values below 300 are raised to 300.
// /   Requires --Enable Authentication--.
// /   Valid options are integers 300 and larger.
// /   Default is 1800, which is thirty minutes.
$RecoveryCodeLifetime = 1800;
// /  --Recovery Keys--
// /   Whether a user may make a recovery key, which unlocks what their own encryption key seals
// /   after a password reset. offered lets them. required seals nothing with a user's key until
// /   they have made one, so what they add at the user level waits for it. forbidden makes none,
// /   & lets go of one made before as its user next signs in, so a reset loses what it seals.
// /   Requires --Enable Authentication--.
// /   Valid options are offered, required & forbidden.
// /   Default is offered.
$RecoveryKeys = 'offered';
// /  --Email Sender--
// /   The address the emails this server sends are from. Leave it empty to let this host's
// /   mail system name the sender.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailSender = '';
// /  --Email Confirmation Subject--
// /   The subject of the email that confirms a new account's address. Leave it empty for
// /   the one this release ships. It may name {APPLICATION}, {USERNAME}, {CODE},
// /   {MINUTES} & {ADDRESS}, & each is replaced before the email is sent.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailConfirmationSubject = '';
// /  --Email Confirmation Body--
// /   The text of that email. Leave it empty for the one this release ships. It may name
// /   the same five, & should name {CODE}, because the code is what the reader types.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailConfirmationBody = '';
// /  --Email Recovery Subject--
// /   The subject of the email that lets the owner of an account choose a new password.
// /   Leave it empty for the one this release ships. It may name the same five.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailRecoverySubject = '';
// /  --Email Recovery Body--
// /   The text of that email. Leave it empty for the one this release ships. It may name
// /   the same five, & should name {CODE}.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailRecoveryBody = '';
// /  --Email Address Subject--
// /   The subject of the email that confirms the new address a signed in user gave their
// /   account. It is sent to the new address. Leave it empty for the one this release ships.
// /   It may name the same five.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailAddressSubject = '';
// /  --Email Address Body--
// /   The text of that email. Leave it empty for the one this release ships. It may name
// /   the same five, & should name {CODE}.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailAddressBody = '';
// /  --Email Notice Subject--
// /   The subject of the email that tells the owner of an account it was changed, sent when
// /   a signed in user changes their password, & to the old address when they change their
// /   address. Leave it empty for the one this release ships. It may name the same five.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailNoticeSubject = '';
// /  --Email Notice Body--
// /   The text of that email. Leave it empty for the one this release ships. It may name
// /   the same five & {CHANGE}, the sentence that says what was changed, & should name {CHANGE}.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$EmailNoticeBody = '';
// /  --Virus Scanning--
// /   Scan for viruses before performing file operations.
// /   The scanner is the one --Default Virus Scanner-- names. ScanCore comes with HRConvert2 & is the default. ClamAV has to be installed.
// /   Set to TRUE to enable virus scanning during file operations.
// /   Set to FALSE to disable virus scanning during file operations.
// /   The --User Virus Scanning-- config entry has a major impact on how regular virus scans are performed.
// /   If set to TRUE & --User Virus Scanning-- is set to TRUE infected files detected during virus scans will not be removed automatically.
// /   If set to TRUE & --User Virus Scanning-- is set to FALSE a file found infected as it arrives, or as it is converted, is deleted at once.
// /   Any other operation that finds one refuses it & leaves it where it is.
// /   If set to TRUE & --User Virus Scanning-- is set to TRUE incoming file uploads will not be scanned for viruses.
// /   If set to TRUE & --User Virus Scanning-- is set to FALSE incoming file uploads will be scanned for viruses.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$VirusScan = FALSE;
// /  --User Virus Scanning--
// /   Provide users with options to scan their uploaded files for viruses.
// /   A user is offered each scanner this server has. ScanCore comes with HRConvert2, & ClamAV has to be installed.
// /   Set to TRUE to allow users to upload potentially infected files.
// /   Set to FALSE to disallow users uploading potentially infected files.
// /   This config entry has a major impact on how regular virus scans are performed.
// /   If set to TRUE & --Virus Scanning-- is set to TRUE infected files detected during virus scans will not be removed automatically.
// /   If set to FALSE & --Virus Scanning-- is set to TRUE a file found infected as it arrives, or as it is converted, is deleted at once.
// /   If set to TRUE & --Virus Scanning-- is set to TRUE incoming file uploads will not be scanned for viruses.
// /   If set to FALSE & --Virus Scanning-- is set to TRUE incoming file uploads will be scanned for viruses.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserVirusScan = TRUE;
// /  --User Virus Scanning ScanCore Memory Limit--
// /   The number of bytes of memory ScanCore is allowed to allocate to large files during User Virus Scans.
// /   Files larger than this limit will be broken into chunks controlled by the --User Virus Scanning ScanCore Chunk Size-- config entry.
// /   Default is 268435456.
$ScanCoreMemoryLimit = 268435456;
// /  --User Virus Scanning ScanCore Chunk Size--
// /   In order to scan files that are larger than the memory limit, large files will be broken into chunks.
// /   The number of bytes to break large files into in order to fit them into memory.
// /   Keep this at a quarter of the memory limit or less. ScanCore holds about three chunks
// /   in memory at once, so a larger chunk exhausts the memory limit on any file bigger than
// /   one chunk. A larger value is reduced to a quarter at scan time & a warning is logged.
// /   Default is 67108864.
$ScanCoreChunkSize = 67108864;
// /  --User Virus Scanning ScanCore Debug Mode--
// /   Enable an absolutely insane amount of verbosity from ScanCore during file scan operations.
// /   If set to TRUE these events will be included in the report that is submitted to the user.
// /   If set to FALSE a normal amount of logging will be submitted to the user. Enough to get the job done.
// /   If you scanned an entire 500GB hard drive with this set to TRUE ScanCore would generate 10's of GB worth of logs.
// /   This setting will have an impact on ScanCore scanning performance.
// /   Seriously, it's a lot of logs.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$ScanCoreDebug = FALSE;
// /  --User Virus Scanning ScanCore Enhanced Verbosity--
// /   Enable an absolutely insane amount of console output from ScanCore during file scan operations.
// /   If set to TRUE these events will be included in the log file that is stored on the server.
// /   If set to FALSE a normal amount of logging will be stored on the server. Enough to get the job done.
// /   If you scanned an entire 500GB hard drive with this set to TRUE ScanCore would generate 10's of GB worth of logs.
// /   This setting will have an impact on ScanCore scanning performance.
// /   Seriously, it's a lot of logs.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$ScanCoreVerbose = TRUE;
// /  --Stream Inspection Layers--
// /   Stream operations are especially sensitive as they require allowing dependencies to connect to remote hosts from user-supplied URLs.
// /   HRConvert2 inspects stream files uploaded by the user to prevent malicious abuse of the FFMPEG dependency.
// /   During inspection, HRConvert2 may discover that a stream file will request FFMPEG to download additional stream files from remote hosts.
// /   The first inspection is performed on the file that was uploaded by the user. This inspection cannot be disabled. 
// /   Subsequent inspections are performed on the stream that FFMPEG would be asked to download, if the operation were allowed to proceed.
// /   The maximum possible cost for inspecting each stream conversion is one remote connection * ($StreamInspectionLayers * $StreamInspectionFilesPerLayer).
// /   This setting tells HRConvert2 how many nested layers of stream files it is allowed to inspect before making a decision based on cost.
// /   This setting determines how much effort HRConvert2 is willing to spend before an inspection is considered complete.
// /   Set to 0 to not perform any inspection on remote stream files. Local stream files uploaded by the user will still be inspected.
// /   Valid options are integers 0 and larger.
// /   Default is 3.
// /   Maximum recommended value is 10.
$StreamInspectionLayers = 3;
// /  --Stream Inspection Files Per Layer--
// /   Stream operations are especially sensitive as they require allowing dependencies to connect to remote hosts from user-supplied URLs.
// /   HRConvert2 inspects stream files uploaded by the user to prevent malicious abuse of the FFMPEG dependency.
// /   During inspection, HRConvert2 may discover that a stream file will request FFMPEG to download additional stream files from remote hosts.
// /   The first inspection is performed on the file that was uploaded by the user. This inspection cannot be disabled. 
// /   Subsequent inspections are performed on the stream that FFMPEG would be asked to download, if the operation were allowed to proceed.
// /   The maximum possible cost for inspecting each stream conversion is one remote connection * ($StreamInspectionLayers * $StreamInspectionFilesPerLayer).
// /   This setting tells HRConvert2 how many files per layer of stream files it is allowed to inspect before making a decision based on cost.
// /   This setting determines how much effort HRConvert2 is willing to spend before an inspection is considered complete.
// /   Set to 0 to not perform any inspection on remote stream files. Local stream files uploaded by the user will still be inspected.
// /   Valid options are integers 0 and larger.
// /   Default is 7.
// /   Maximum recommended value is 15.
$StreamInspectionFilesPerLayer = 7;
// /  --Default Stream Inspection Forfeit Action--
// /   Stream operations are especially sensitive as they require allowing dependencies to connect to remote hosts from user-supplied URLs.
// /   HRConvert2 inspects stream files uploaded by the user to prevent malicious abuse of the FFMPEG dependency.
// /   During inspection, HRConvert2 may discover that a stream file will request FFMPEG to download additional stream files from remote hosts.
// /   The first inspection is performed on the file that was uploaded by the user. This inspection cannot be disabled. 
// /   Subsequent inspections are performed on the stream that FFMPEG would be asked to download, if the operation were allowed to proceed.
// /   The maximum possible cost for inspecting each stream conversion is one remote connection * ($StreamInspectionLayers * $StreamInspectionFilesPerLayer).
// /   This setting tells HRConvert2 what to do in the event that it has reached the end of its inspection budget with no adverse findings.
// /   If set to 'ALLOW', HRConvert2 will allow FFMPEG to process the file only when the inspection has exhausted the budget with no findings.
// /   If set to 'DENY', HRConvert2 will not allow FFMPEG to process the file unless it can afford to inspect & approve every required stream file.
// /   Valid options are 'DENY' or 'ALLOW'.
// /   Default is 'DENY'.
$DefaultStreamInspectionForfeitAction = 'DENY';
// /  --Allow SCAD Include Resolution--
// /   OpenSCAD sources reference other sources with include <file> & use <file>.
// /   A multi file assembly cannot render at all unless those references resolve to something.
// /   If set to FALSE, every reference is removed & multi file assemblies will not render.
// /   If set to TRUE, an include or use may resolve to another source the SAME user uploaded.
// /   Resolution matches on filename alone & ignores whatever directory the reference carried.
// /   A reference that matches no uploaded file is removed regardless of this setting.
// /   This setting does NOT control whether OpenSCAD may read arbitrary files.
// /   HRConvert2 removes every file reading primitive from every uploaded source unconditionally.
// /   import(), surface(), the deprecated import_stl() family & every dxf file= form are always removed.
// /   Those removals happen whether this setting is TRUE or FALSE & cannot be turned off.
// /   A removal overwrites the call with whitespace of the same length & never with a comment.
// /   Writing a comment marker was the subject of GHSA-mqvr-h4q5-chg9. Do not reintroduce one.
// /   Every uploaded source is sanitized into a temporary location before OpenSCAD runs.
// /   A resolved reference points at a sanitized copy, never at the file the user uploaded.
// /   Nothing outside the users own session directory can be reached at any point.
// /   Enabling this therefore lets one uploaded file read another file the same user uploaded.
// /   Both files came from the same person, in the same session, in the same directory.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowSCADIncludeResolution = TRUE;
// /  --URL Downloads Per Session--
// /   How many files one visitor may fetch before this server stops accepting more.
// /   Without this, one visitor can queue as many fetches as they can type, & each one
// /   costs bandwidth & disk whether or not anything is ever converted.
// /   The count is per session, so it resets when a session does.
// /   0 means no limit. Do not use 0 on anything a stranger can reach.
// /   Default is 10.
$URLDownloadsPerSession = 10;
// /  --Allow User URL Download--
// /   Whether a user may type a URL & have this server fetch it into their session.
// /   Anyone who can reach the page can use this, unless --Allow Anonymous Visitors-- is
// /   FALSE & every visitor has to sign in. A server that fetches any address a stranger
// /   names is an open proxy. It can be used to scan, to launder traffic, or to make this
// /   host's address appear in somebody else's logs. That is why it is FALSE by default &
// /   why a server on a public network should probably leave it that way.
// /   What it is NOT is an SSRF hole. Every fetch goes through the same address filter a URL
// /   inside a playlist receives, so a private, reserved or loopback address is refused, the
// /   address is pinned with curl --resolve, no redirect is followed, & the fetch runs in a
// /   namespace with a network & no resolver.
// /   Turn it on for a trusted network where users need to convert something they can only
// /   reach by link. Leave it off everywhere else.
// /   Default is FALSE.
$AllowUserURLDownload = FALSE;
// /  --Maximum Extracted Size--
// /   The most one archive may hold once it is extracted, in megabytes.
// /   An archive is small & what it holds may not be. A few kilobytes can hold gigabytes of zeros,
// /   so an archive extracted without a ceiling can fill the disk this server writes to.
// /   An archive is listed before it is extracted, & refused when it says it holds more than this.
// /   It is held to this while it is extracted too, & stopped once it passes it, because an archive
// /   may say anything about itself. A gzip names its size in four bytes & a bzip2 not at all.
// /   It applies to every extraction, by a file's Extract button, by a workflow's Extract step &
// /   by an archive converted into another. An extraction still running after an hour is stopped.
// /   It holds a PDF split into its pages too, & a split whose pages hold more keeps none of them.
// /   0 means no ceiling. Do not use 0 on anything a stranger can reach.
// /   Valid options are integers 0 and larger.
// /   Default is 1024, which is one gigabyte.
$MaxExtractedSize = 1024;
// /  --Maximum Extracted Files--
// /   The most files & folders one archive may hold once it is extracted, counted together.
// /   A folder counts whether or not the archive lists it, because extracting a file makes every
// /   folder it sits in.
// /   An archive holding more is refused before it is extracted, & stopped if it makes more while
// /   it is extracted. It applies wherever --Maximum Extracted Size-- does.
// /   A PDF with more pages than this is not split.
// /   0 means no limit. Do not use 0 on anything a stranger can reach.
// /   Valid options are integers 0 and larger.
// /   Default is 1000.
$MaxExtractedFiles = 1000;
// / ------------------------------

// / ------------------------------
// / ---Directory Information---
// / 
// /  --Installation Directory--
// /   The directory the web server serves the application from.
// /   The application itself is installed in Application inside the --Data Storage Directory--,
// /   outside the web root, & this directory holds only its loader, the static files a browser
// /   fetches & DATA, which -fp writes. See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Changing this value is not recommended.
// /   Default is the folder named after the application in the --Proprietary Directory--.
$InstLoc = '/var/www/html/HRProprietary/HRConvert2';
// /  --Proprietary Directory--
// /   Install the application's folder to the following directory.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Changing this value is not recommended.
// /   Default is '/var/www/html/HRProprietary'.
$ProprietaryLoc = '/var/www/html/HRProprietary';
// /  --Server Root Directory--
// /   This should be pointed at the root of your web server directory.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Changing this value is not recommended.
// /   Default is '/var/www/html'.
$ServerRootDir = '/var/www/html';
// /  --Data Storage Directory--
// /   This is the data location, a folder root owns with a folder for each kind of file below
// /   it. Sessions are kept in Sessions, the web server user's caches & home in Cache, its logs
// /   in Logs & its sockets in Sockets. Root's log is in Engine & the previous installation in
// /   Last-Installed-Version. The install secret sits at the top of it. Root creates & owns this
// /   folder; the web server user owns only Sessions, Cache, Logs & Sockets below it.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Default is the folder named after the application in /DATA.
$ConvertLoc = '/DATA/HRConvert2';
// /  --Log Storage Directory--
// /   This is where permanent Log files are stored.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Default is $ConvertLoc.'/Logs'.
$LogDir = $ConvertLoc.'/Logs';
// /  --Home Directory--
// /   This is the Home directory for the web server user, where its tools keep their own
// /   configuration & caches. It is the Cache folder inside the data location by default, which
// /   the web server user owns. A value equal to the data location itself, as older releases
// /   shipped, is the folder root now owns & the web server user cannot write, so the Cache
// /   folder is used instead & a warning says so.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Default is $ConvertLoc.'/Cache'.
$HomeLoc = $ConvertLoc.'/Cache';
// /  --Backup Location--
// /   Where the previous installation is preserved after a successful update.
// /   The update first moves the old installation aside in the folder that holds it, because
// /   rename() is only atomic within one filesystem & that is what makes a rollback instant.
// /   It is copied here & removed from that folder as soon as the update succeeds.
// /   An install that replaces an installation keeps the one it replaced here too.
// /   This location must NOT be inside the web root & must NOT be inside the installation
// /   directory. It holds exactly one previous version & is replaced on every update.
// /   The DATA directory is never part of the backup, because it holds live user sessions.
// /   Do not include a trailing slash.
// /   Do not use a path with whitespace.
// /   Default is $ConvertLoc.'/Last-Installed-Version'.
$BackupLoc = $ConvertLoc.'/Last-Installed-Version';
// /  --Append Log Hash To Log Files--
// /   This setting is used to append an 18 character identifier to the name of every log file.
// /   The identifier is derived from the install secret with a keyed hash, so it differs between
// /   installations & cannot be worked out by anybody who does not hold that secret.
// /   It protects log files from requests that guess their names.
// /   If set to TRUE, the application will add the identifier to the end of every log file name.
// /   If set to FALSE, a log file is named by the application, its role, its number & the date alone.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AppendLogHashToLogFiles = TRUE;
// /  --Unique Daily Log Hash Rotation--
// /   This setting decides whether the identifier from --Append Log Hash To Log Files-- changes daily.
// /   If set to TRUE, a new identifier is derived every day, so one day's name says nothing of the next.
// /   If set to FALSE, the identifier stays the same from day to day until the install secret changes.
// /   A new log file is started every day either way, because the date is part of every log file name.
// /   This setting has no effect if --Append Log Hash To Log Files-- is set to FALSE.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$UniqueDailyLogHash = TRUE;
// /  --Additional Data Locations--
// /   Extra locations are used to load balance sessions across more than one data location.
// /   Each entry is an array of a path & a type, in that order.
// /   Leave this as an empty array to keep a single data location.
// /   This setting only has any effect if --Enable Resource Awareness-- is also set.
// /   If --Enable Resource Awareness-- is not set, the application will fall back to the --Data Storage Directory--.
// /   If a resource listener is not running, the application will fall back to the --Data Storage Directory--.
// /   The listener decides. Every front end sharing the install secret gets the same answer.
// /   Each location is a data root of its own, as the --Data Storage Directory-- is.
// /   -fp gives it to root & gives the Sessions folder it makes inside it to the web server user.
// /   Every location must be OUTSIDE the web root.
// /   A location that does not exist is skipped rather than created.
// /   Valid storage types.
// /     roundrobin   Joins the distribution. New sessions are spread across the pool by
// /                  session identifier, which needs no shared counter between servers.
// /     leastactive  Joins the distribution. If ANY location declares this type, the whole
// /                  pool is selected by fewest sessions held instead of by identifier.
// /     redundant    A standby. Takes a session only when every other location is unusable.
// /   Example.
// /     $AdditionalConvertLocs = array(
// /       array('/DATA2/Application', 'roundrobin'),
// /       array('/DATA3/Application', 'leastactive'),
// /       array('/DATA4/Application', 'redundant'));
// /   The second element of the array must be a string containing the storage type.
// /   The first element of the array must be a string containing a valid directory path.
// /   Default is an empty array.
$AdditionalConvertLocs = array();
// /  --Storage Cleanup Interval--
// /   How often the Resource Manager sweeps every configured data location, in seconds.
// /   The sweep uses --File Deletion Age Threshold-- to decide what has expired.
// /   Set to 0 to disable the scheduled sweep entirely.
// /   Standalone installations, or installs where no listener is available are unaffected by this setting.
// /   Standalone workers also sweep for stale files at runtime.
// /   If a standalone worker encounters stale files, the worker will also sweep them.
// /   This setting ONLY sets the Manager cleanup CHECK interval.
// /   Valid options are integers 0 and larger.
// /   Default is 300.
$StorageCleanupInterval = 300;
// / ------------------------------

// / ------------------------------
// / ---General Information---
// / 
// /  --Application Name String--
// /   The default name to display for this application.
// /   You can change this to make it fit with other services your organization provides.
// /   The installation's secret is kept under this name. Stop the listener before changing it, run -v as root once after, &
// /   start the listener again. Every page is refused until root has run a command, & every session ends.
// /   Default is the application's own name.
$ApplicationName = 'HRConvert2';
// /  --Application Title String--
// /   The default title to display in taskbars & window managers.
// /   You can change this to make it fit with other services your organization provides.
// /   Default is the title the application gives itself.
$ApplicationTitle = 'Convert Anything!';
// /  --Enable Automatic Updates--
// /   Allow the application to replace its own code from the command line.
// /   It is not possible to perform an update via the web interface.
// /   If set to TRUE, an administrator may run -u to update.
// /   If set to FALSE, that command refuses & the application may only be updated by hand.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$EnableAutoUpdates = FALSE;
// /  --Automatic Update Target Version--
// /   Which release an update installs when no version is supplied on the command line.
// /   If set to 'latest', the newest tagged release is installed.
// /   If set to 'edge', the current state of the default branch is installed, whatever its name.
// /   If set to a version such as 'v3.6.8', exactly that tag is installed.
// /   An update to a tag that does not exist fails rather than installing something else.
// /   A version supplied on the command line always overrides this setting.
// /   Default is 'latest'.
$AutoUpdateTargetVersion = 'latest';
// /  --Update Source Repository--
// /   The GitHub repository an update is fetched from, as owner/name.
// /   Change this only if you maintain your own fork & want updates to come from it.
// /   Default is the repository the application is published from.
$UpdateSourceRepository = 'zelon88/HRConvert2';
// /  --Maximum Update Package Size--
// /   The largest update package that will be accepted, in bytes.
// /   A source that serves something larger is refused rather than filling the disk.
// /   Default is 524288000, which is 500 megabytes.
$MaxUpdatePackageSize = 524288000;
// /  --Update Connection Timeout--
// /   The maximum number of seconds an update download may take in total.
// /   This bounds the whole transfer, not just the time taken to connect.
// /   Default is 1000.
$UpdateConnectionTimeout = 1000;
// /  --Enable Workflows--
// /   Provide users with workflows, each a list of steps that runs one operation after another on the files a user selects.
// /   A workflow converts, archives, reads text from, identifies & scans files, as the buttons do, & passes what each step made to the next.
// /   It runs in the background, so a user may watch it, stop it or leave it, & each operation takes a resource budget as a button does.
// /   The workflows offered are the ones this release ships & the ones an administrator installs with --workflow --install.
// /   A workflow that uses an operation switched off here is not offered.
// /   If set to TRUE the user will be provided with a Workflows panel, & a page may ask for the library, run one & watch it.
// /   If set to FALSE no workflow is offered or run.
// /   See Documentation/ABOUT_WORKFLOWS.txt.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$EnableWorkflows = TRUE;
// /  --Enable Workflow Builder--
// /   Provide users with a builder in the Workflows panel, where a workflow is put together from the operations this server offers & run.
// /   A workflow a page builds is checked exactly as a library's is, & is held to every limit a library's workflow is held to.
// /   It may use Select, which reads the files in a user's session again at that step, so a step after it can take what earlier steps made.
// /   If set to TRUE the Workflows panel offers the builder, & a page may run a workflow it built.
// /   If set to FALSE only the workflows in the libraries are offered.
// /   Requires --Enable Workflows--.
// /   See Documentation/ABOUT_WORKFLOWS.txt.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$EnableWorkflowBuilder = TRUE;
// /  --Enable Workflow Import & Export--
// /   Let users save a workflow as a file, & open a workflow file in the builder.
// /   A file holds the workflow alone, as generic JSON naming no file of a user's & no path, so it can be shared, & --workflow --install installs it as it is.
// /   Opening a file needs --Enable Workflow Builder-- too, because a workflow is opened in the builder. Saving one from the libraries does not.
// /   If set to TRUE the Workflows panel offers Export, & Import when the builder is on.
// /   If set to FALSE neither is offered.
// /   Requires --Enable Workflows--.
// /   See Documentation/ABOUT_WORKFLOWS.txt.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$EnableWorkflowImportExport = TRUE;
// /  --File Deletion Age Threshold--
// /   Age in minutes of files to be deleted.
// /   A session something is still working in is kept until that has ended, however old it is, from v4.5.1.
// /   Set to 0 to keep files forever.
// /   Valid options are integers 0 or larger.
// /   Default is 60.
$DeleteThreshold = 60;
// /  --Enhanced Logging Verbosity--
// /   Enable verbose logging.
// /   If set to TRUE all core events will be logged.
// /   If set to FALSE only errors & certain core events will be logged.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$Verbose = TRUE;
// /  --Maximum Log File Size--
// /   Set the number of bytes to store in each logfile before splitting to a new one.
// /  Default is 1048576.
$MaxLogSize = 1048576;
// /  --Supported Format Detection Type--
// /   Decides what decides which conversions this installation offers.
// /   Three things have an opinion & this setting says how they are combined.
// /   The arrays below are yours & say what is permitted on this machine.
// /   Every conversion pipeline declares the formats it is willing to claim at all.
// /   Dependency Core asks each installed tool what it can actually read & write.
// /   Nothing here ever widens the accepted format surface past what a pipeline declares.
// /   ImageMagick reports that it reads MSL, which is a scripting language it executes,
// /   & http, https & file, which fetch a URL without passing any guard this application
// /   owns. A tool's own opinion of itself is a filter & is never a source of formats.
// /
// /   Set this to hardcoded-only to let the arrays below decide everything.
// /   Detection never runs & a pipeline declaration is never enforced.
// /
// /   Set this to detected-advisory to run detection & change nothing.
// /   Every disagreement is logged & every conversion carries on exactly as before.
// /   This is the setting to run first & to leave running for a while.
// /   A tool names its formats after its own internals rather than after the extension a
// /   user types. FFMPEG has no mkv & no wmv, it has matroska & asf. Assimp has no dae, it
// /   has collada. Seven of Assimp's twenty two export names are not the extension.
// /   Those are corrected by a table in depends.php, & a gap in that table looks exactly
// /   like a tool that cannot do something it does perfectly well.
// /   Advisory finds the gaps on your machine & names them in the log, without any of them
// /   costing you a conversion while you are finding out.
// /
// /   Set this to detected-restrictive once the log is quiet.
// /   A format no installed tool can produce is dropped, so the interface stops offering
// /   conversions that were always going to fail. This can never widen anything.
// /
// /   Set this to detected-additive to also offer a format a pipeline declares & the
// /   arrays below omit, where the tool confirms it. Still bounded by the declaration.
// /   Use it only where you trust every installed pipeline.
// /
// /   A pipeline can always refuse a pair its own exclusion list names, in every mode.
// /   Refusing is safe anywhere, because it only ever removes a broken pairing.
// /   Valid options are 'hardcoded-only', 'detected-advisory', 'detected-restrictive'
// /   or 'detected-additive'.
// /   Default is 'detected-advisory'.
$SupportedFormatDetectionType = 'detected-advisory';
// /  --Warn On Capability Mismatch--
// /   Logs a warning when a pipeline declaration disagrees with the arrays below.
// /   The warning names the format, the conversion family & which side it came from.
// /   This has no effect while --Supported Format Detection Type-- is hardcoded-only.
// /   Detection never runs in that mode, so there is nothing to report.
// /   Under detected-advisory this warning is the entire point of the setting.
// /   Leaving this enabled is recommended wherever detection is active.
// /   A format quietly appearing or disappearing is worth knowing about.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$WarnOnCapabilityMismatch = TRUE;
// /  --File Operation Retry Count--
// /   Set this to the number of attempts to make during file operations.
// /   The application will attempt significant file operations this many times, with a pause in between.
// /   If a significant file operation fails, the application will retry the operation this many times.
// /   A pipeline whose converter was stopped from outside, as by a memory ceiling, runs it again, up to this many times in all.
// /   Valid options are integers smaller than 10.
// /   Default is 5.
$RetryCount = 5;
// /  --Supported GUIs--
// /   The list of GUIs that are supported by this application.
// /   Before adding a supported GUI be sure to add the matching folder full of GUI files to /UI.
// /   Errors will occur if you add an element to this array without also adding a matching GUI folder.
// /   Default is 'Default', 'Original'.
// /   Wide was removed at v3.9.1. It was Original with one number changed, & that number is
// /   now --GUI Maximum Width-- below. Set that to 2000 for the layout Wide used to give.
$SupportedGuis = array('Default', 'Original');
// /  --Default GUI--
// /   The default GUI to use.
// /   See README.md for the latest GUI support information.
// /   If the specified GUI is not available 'Default' will be used instead.
// /   Valid options are the names in the list of --Supported GUIs--. Each is the name of a folder in /UI.
// /   Default is Default.
$DefaultGui = 'Default';
// /  --Allow User Selectable GUI--
// /   Provide users with the option to adjust which GUI is displayed via appending a parameter to the URL.
// /   Enable or disable dynamic GUI selection via the $_GET['gui'] variable.
// /   If set to TRUE a user will be able to select different GUIs via $_GET['gui'].
// /   If set to FALSE the $DefaultGui will always be used.
// /   To submit a $_GET request append ?gui=<CODE> to the URL & replace <CODE> with name of the desired GUI.
// /   If a user attempts a GUI that is not available --Default GUI-- will be used instead.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserSelectableGui = TRUE;
// /  --Supported Languages--
// /   The list of languages that are supported by this application.
// /   Default is 'en', 'fr', 'es', 'zh', 'hi', 'ar', 'ru', 'uk', 'bn', 'de', 'ko', 'it', 'pt', 'vi', 'tr', 'ja', 'id', 'pl', 'nl', 'sw', 'my', 'ur', 'fa', 'he', 'aii', 'arc'.
// /   The key is the ISO 639-1 code & is the name of the folder inside /Languages.
// /   The value is the endonym, which is the name of the language in that language itself.
// /   The endonym is used for alt text & for the title of each flag button in the UI.
// /   A user who has landed on a language they cannot read still recognizes their own.
// /   Before adding a supported language be sure to add the matching folder to /Languages.
// /   Errors will occur if you add an element to this array without also adding a matching folder.
// /   Aramaic has no ISO 639-1 code, so aii & arc use their ISO 639-3 codes instead.
$SupportedLanguages = array(
  'en' => 'English',   'fr' => 'Français',    'es' => 'Español',
  'zh' => '中文',      'hi' => 'हिन्दी',        'ar' => 'العربية',
  'ru' => 'Русский',   'uk' => 'Українська',  'bn' => 'বাংলা',
  'de' => 'Deutsch',   'ko' => '한국어',        'it' => 'Italiano',
  'pt' => 'Português', 'vi' => 'Tiếng Việt',  'tr' => 'Türkçe',
  'ja' => '日本語',     'id' => 'Bahasa Indonesia',
  'pl' => 'Polski',    'nl' => 'Nederlands',  'sw' => 'Kiswahili',
  'my' => 'မြန်မာ',      'ur' => 'اردو',         'fa' => 'فارسی',
  'he' => 'עברית',     'aii' => 'ܣܘܪܝܝܐ',     'arc' => 'ܐܪܡܝܐ');
// /  --Default Language--
// /   The default language to use for GUI elements.
// /   See README.md for the latest language support information.
// /   If the specified language is not available 'en' will be used instead.
// /   ISO 639-1 reference is available here at https://www.andiamo.co.uk/resources/iso-language-codes/
// /   Valid options are ISO 639-1 language codes found in the list of --Supported Languages--.
// /   Default is en.
$DefaultLanguage = 'en';
// /  --Allow User Selectable Language--
// /   Provide users with the option to adjust which language is displayed via appending a parameter to the URL.
// /   Enable or disable dynamic language selection via the $_GET['language'] variable.
// /   If set to TRUE a user will be able to select different languages via $_GET['language'].
// /   If set to FALSE the $DefaultLanguage will always be used.
// /   To submit a $_GET request append ?language=<CODE> to the URL & replace <CODE> with a 2 digit ISO 639-1 language code.
// /   If a user attempts a language that is not available --Default Language-- will be used instead.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserSelectableLanguage = TRUE;
// /  --User Shareable File Links--
// /   Provide users with the option to generate shareable URLs for the files they upload or convert.
// /   If set to TRUE the user will be provided with buttons to create URLs to files that can be copied & pasted elsewhere.
// /   If set to FALSE the user will not be provided with the buttons to create URLs to files.
// /   Files with active links will be removed after the --File Deletion Age Threshold-- is met.
// /   Active file links will break after the --File Deletion Age Threshold-- is met.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserShare = TRUE;
// /  --User File Identification--
// /   Provide users with the option to identify the files they upload or convert.
// /   Identify reports a file's size, when it changed, its SHA-256, SHA-1 & MD5 hashes, what it holds & whether its name agrees.
// /   An image, an audio or video file, a PDF & an archive are also read by the tool for that format, each inside the sandbox.
// /   A user may also ask for the same details as a plain text report, which is saved beside their files.
// /   If set to TRUE the user will be provided with buttons to identify one file or every file.
// /   If set to FALSE the user will not be provided with the buttons, & a request to identify a file is refused.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserIdentify = TRUE;
// /  --Allowed Conversion Types--
// /   The list of supported conversion types.
// /   Only conversion types contained in this list will be processed.
// /   If a conversion type is disabled, options for processing that conversion will not be displayed by the UI.
// /   Data, LaTeX, Trace, Email & Markup were added in v4.2.5, & Graph in v4.2.6. A config.php kept by hand from an earlier release lacks them until they are added here.
// /   Default is 'Document', 'Image', 'Model', 'Scad', 'Drawing', 'SVG', 'Video', 'Subtitle', 'Audio', 'Archive', 'Stream', 'OCR', 'Ebook', 'Data', 'LaTeX', 'Trace', 'Email', 'Markup', 'Graph'.
$SupportedConversionTypes = array('Document', 'Image', 'Model', 'Scad', 'Drawing', 'SVG', 'Video', 'Subtitle', 'Audio', 'Archive', 'Stream', 'OCR', 'Ebook', 'Data', 'LaTeX', 'Trace', 'Email', 'Markup', 'Graph');
// /  --Allow Creation Of Bootable ISO Images--
// /   Allow or disallow users to create bootable ISO images for multiple target systems.
// /   The list of supported bootable image formats is contained in the --Supported Bootable ISO Output Formats-- config.php section.
// /   Creating bootable .iso images is only possible through the Archive conversion process.
// /   This setting requires that Archive conversions be a member of --Allowed Conversion Types-- in config.php.
// /   This setting requires that the iso format is a member of --Supported Archive Formats-- in config.php.
// /   If this is set to TRUE, users will be allowed to create bootable .iso files that match the list of supported formats.
// /   If this is set to FALSE, users will be NOT allowed to create bootable .iso files of any kind.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowBootableIsoImage = TRUE;
// /  --UI Element Font--
// /   Set the default font to use throughout HRConvert2 GUI elements.
// /   The selected font must be installed on the client's machine.
// /   If the font is not available the client default will be used.
// /   Default is Arial.
$Font = 'Arial';
// /  --Allow User Selectable Colors--
// /   Provide users with the option to adjust which colors are displayed via appending a parameter to the URL.
// /   Enable or disable dynamic color selection via the $_GET['color'] variable.
// /   If set to TRUE a user will be able to select different colors via $_GET['color'].
// /   If set to FALSE the --Button Color-- will always be used.
// /   To submit a $_GET request append ?color=<CODE> to the URL & replace <CODE> with name of the desired color.
// /   If a user attempts a color that is not available --Button Color-- will be used instead.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserSelectableColor = TRUE;
// /  --Supported Colors--
// /   The list of colors that are supported by this application.
// /   Before adding a supported color be sure to add the matching $ButtonStyle code to styleCore.php for each installed GUI.
// /   Errors will occur if you add an element to this array without also adding code to each GUI to support the added color.
// /   Default is 'red', 'green', 'blue', 'grey', 'orange', 'purple', 'dark'.
$SupportedColors = array('red', 'green', 'blue', 'grey', 'orange', 'purple', 'dark');
// /  --Button Color--
// /   Set the default color scheme to use for buttons.
// /   Valid options are 'RED', 'GREEN', 'BLUE', 'GREY', 'ORANGE', 'PURPLE' or 'DARK'.
// /   Default is BLUE.
$ButtonStyle = 'BLUE';
// /  --Spinner Style--
// /   Set the default spinner to use as a loading indicator while operations are being processed.
// /   Valid options are 0, 1, 2, 3, 4, 5 or 6.
// /   Default is 6.
$SpinnerStyle = 6;
// /  --Spinner Color--
// /   Set the default color to use for the loading spinner.
// /   If you would like the spinner to automatically match the rest of the color scheme, set this to $ButtonStyle.
// /   Valid options are 'RED', 'GREEN', 'BLUE', 'GREY', 'ORANGE', 'PURPLE', 'DARK' or $ButtonStyle.
// /   Default is $ButtonStyle.
$SpinnerColor = $ButtonStyle;
// /  --Show Full GUI--
// /   Set whether or not to display a full GUI by default.
// /   If set to TRUE a full GUI with text will be displayed.
// /   If set to FALSE a minimal GUI with only required elements will be displayed.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$ShowGUI = TRUE;
// /  --Show Fine Print--
// /   Set whether or not to display the Terms of Service & Privacy Policy links.
// /   If set to TRUE links to the --Terms of Service URL-- and --Privacy Policy URL-- will display at the bottom of the page.
// /   If set to FALSE links to the --Terms of Service URL-- and --Privacy Policy URL-- will be hidden.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$ShowFinePrint = TRUE;
// /  --Terms of Service URL--
// /   Set the URL to use for the Terms of Service link at the bottom of the GUI.
// /   Only takes effect if --Show Fine Print-- is set to TRUE.
$TOSURL = 'https://www.honestrepair.net/index.php/terms-of-service/';
// /  --Privacy Policy URL--
// /   Set the URL to use for the Privacy Policy link at the bottom of the GUI.
// /   Only takes effect if --Show Fine Print-- is set to TRUE.
$PPURL = 'https://www.honestrepair.net/index.php/privacy-policy/';
// /  --Logo URL--
// /   Where the logo at the top of the page sends somebody who clicks it.
// /   'preserve-session' is the default & is not an address. It means come back HERE,
// /   carrying the session, the language, the colour & the interface, so a click on the
// /   logo is a way back to a clean page rather than a way out of the application.
// /   That matters because this application has no navigation. A logo that leaves takes
// /   a user's session with it & their files are gone.
// /   Any http or https address is used as written. Use one to send visitors to your own
// /   site, & accept that they lose their session by going there.
// /   Anything else is refused & treated as 'preserve-session'.
// /   Default is 'preserve-session'.
$LogoURL = 'preserve-session';
// /  --RAR Archive Method--
// /   Set the software package to use for creating .rar archives.
// /   This setting allows you to specify which software to use when creating .rar archives.
// /   Currently only RAR is supported.
// /   Valid options are 'rar'.
// /   Default is rar.
$RARArchiveMethod = 'rar';
// /  --GUI Maximum Width--
// /   The widest the interface is allowed to become, in pixels, on a large display.
// /   This is a CEILING & not a fixed width. The interface is fluid below it & takes the
// /   width of the device it is on, so a phone gets the whole screen & a wide monitor gets
// /   this number rather than a line of text running the full two metres of glass.
// /   1400 suits most desktops. 1000 is the classic narrow layout this application shipped
// /   with for years. 2000 is what the separate Wide interface used to be, & is why that
// /   interface no longer needs to exist.
// /   Anything below 600 or above 3840 is ignored & the default is used, because a value
// /   outside that range is a typo rather than a preference.
// /   Default is 1400.
$GuiMaxWidth = 1400;
// / ------------------------------

// / ------------------------------
// / ---Resource Management Information---
// / 
// /  --Enable Per Conversion Limits--
// /   Runs every conversion inside a transient systemd scope carrying a processor & memory
// /   ceiling, so one conversion cannot starve the host.
// / This requires permission the web server user does not have by default.
// /   Creating a transient scope on the system bus is a privileged operation. The application
// /   proves it can create one before it relies on it, & falls back to running unlimited
// /   with a warning when it cannot. To grant the permission, install a polkit rule
// /   allowing the web server user to manage transient units, then restart the web server.
// /   A conversion that reaches its memory ceiling is killed by the kernel & is reported as
// /   a failed conversion rather than as a memory error. Keep the ceilings generous.
// /   Where no scope can be made, a conversion is given a lower scheduling priority instead, &
// /   each of its processes a data limit of its memory figure, through prlimit, which needs no
// /   permission. A process that reaches it is refused the memory & the conversion fails.
// /   A sandbox's scratch folders, which are memory as well, are held to the same figure.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$EnablePerConversionLimits = TRUE;
// /  --Maximum Per Conversion Resources--
// /   The ceiling one conversion of each type may claim, as 'processor,memory'.
// /   The processor figure is a percentage of ONE core. 200 is two whole cores.
// /   If you have an 8 core processor, 800 is all 8 cores.
// /   The memory figure is a hard ceiling in megabytes.
// /   These are MAXIMA. With a listener running they are scaled down against current load
// /   & against how many conversions are already in flight, & never below
// /   --Minimum Per Conversion Resources--. With no listener they are used unchanged.
// /   Scan's memory is the one figure that is never scaled. Only its processor share is.
// /   A type that is not listed falls back to --Default Per Conversion Resources--.
// /   An entry that cannot be read is reported & falls back to the default.
// /   Valid keys are the types the sandbox profiles name: Document, Image, Video, Archive, Model, Scad,
// /   Drawing, SVG, OCR, Ebook, Scan, LaTeX, Markup, Graph, Trace, Data & Email.
// /   Document covers Spreadsheet & Presentation, which LibreOffice converts under the same profile, &
// /   Video covers Audio, Subtitle & Stream, which FFMPEG converts under the same one. An entry of theirs is
// /   read by nothing, so a config.php that names one may lose it or keep it.
// /   Scan covers BOTH virus scanners, ClamAV & ScanCore.
// /   Be generous with Scan & treat its memory figure as a floor rather than a target.
// /   A ClamAV signature database is well over a gigabyte once it is loaded, so a ceiling
// /   that is merely tight does not slow a scan down, it has the kernel kill it, & the
// /   scan is then reported as a failed scan rather than as a memory problem.
// /   If scans begin failing on a server where they used to work, raise this first.
$MaximumPerConversionResources = array(
  'Document' => '50,512',
  'Image'    => '75,1024',
  'Video'    => '90,2048',
  'Archive'  => '50,512',
  'Model'    => '75,2048',
  'Scad'     => '75,1024',
  'Drawing'  => '50,512',
  'SVG'      => '50,512',
  'OCR'      => '75,1024',
  'Ebook'    => '50,768',
  'Scan'     => '50,2048');
// /  --Default Per Conversion Resources--
// /   The ceiling used for any conversion type not named above.
// /   Same 'processor,memory' format.
// /   Default is '50,512'.
$DefaultPerConversionResources = '50,512';
// /  --Minimum Per Conversion Resources--
// /   The floor a scaled ceiling is never reduced below.
// /   A loaded server must still hand out a ceiling a conversion can actually run inside,
// /   or it refuses work by starving it instead of by refusing it, which is worse.
// /   Same 'processor,memory' format.
// /   Default is '10,128'.
$MinimumPerConversionResources = '10,128';
// /  --Maximum Per Conversion Runtime--
// /   The most seconds one conversion command of each type may run before it is stopped.
// /   A converter can loop for ever over a crafted file, so this bounds what one upload can cost.
// /   It applies whether or not --Enable Per Conversion Limits-- is TRUE, & it is never scaled by load.
// /   It bounds each command, so a conversion of several steps may take several times as long.
// /   Where two or more pipelines can convert a pair, --Maximum Fallback Runtime-- bounds every attempt at it together.
// /   A command it stops is not attempted again, & whatever it had written is removed.
// /   Set a type to 0 to give it no time limit.
// /   With resource awareness on, the listener ends a worker that outlives the time it was given. Each
// /   command is given its type's figure as it begins, so the listener ends no worker before that command
// /   ends here. It gives no more at once than --Maximum Expected Runtime--, so keep that no smaller than
// /   the largest figure here. A type with a larger one, or with none, is held to that setting & --Worker
// /   Stale Grace Period-- wherever the listener runs.
// /   A type that is not listed falls back to --Default Per Conversion Runtime--.
// /   An entry that cannot be read is reported & falls back to the default.
// /   Valid keys are Document, Image, Video, Archive, Model, Scad, Drawing, SVG, OCR, Ebook, Scan,
// /   LaTeX, Markup, Graph, Trace, Data & Email, the types the sandbox profiles name.
// /   Video covers Audio, Subtitle & Stream, which FFMPEG converts under the same profile.
// /   Valid options are whole numbers of seconds, 0 & larger.
$MaximumPerConversionRuntime = array(
  'Document' => 600,
  'Image'    => 600,
  'Video'    => 7200,
  'Archive'  => 3600,
  'Model'    => 300,
  'Scad'     => 180,
  'Drawing'  => 300,
  'SVG'      => 300,
  'OCR'      => 1800,
  'Ebook'    => 900,
  'Scan'     => 3600,
  'LaTeX'    => 120,
  'Markup'   => 120,
  'Graph'    => 120,
  'Trace'    => 300,
  'Data'     => 300,
  'Email'    => 120);
// /  --Default Per Conversion Runtime--
// /   The time limit used for any conversion type not named above, in seconds.
// /   Set to 0 to give such a type no time limit.
// /   Valid options are whole numbers of seconds, 0 & larger.
// /   Default is 600.
$DefaultPerConversionRuntime = 600;
// /  --Maximum Fallback Runtime--
// /   How many times its type's time limit every attempt at one conversion may take together, where two or more pipelines can
// /   convert the pair. When one pipeline fails the next is tried, & each would add its own commands' time to the wait.
// /   Each pipeline's turn is an even share of what is left, so the last always has a fair try, & each command still stops at
// /   its own type's limit. The type is the type of the first command the conversion runs.
// /   A conversion only one pipeline can convert is not affected, & a type with no time limit has none here either.
// /   Set to 0 to give the attempts no shared limit, so that each command keeps its own.
// /   Valid options are whole numbers, 0 & larger.
// /   Default is 2.
$MaximumFallbackRuntime = 2;
// /  --Enable Resource Awareness--
// /   Allows the application to check a resource budget before starting a conversion.
// /   Requires the coreManager.php component & a running listener.
// /   When disabled, the application behaves exactly as it did before this component existed.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$EnableResourceAwareness = TRUE;
// /  --Require Resource Awareness--
// /   Refuses to run at all when resource awareness is unavailable.
// /   Refuses a conversion the listener does not answer for, rather than running it unbudgeted.
// /   Set this on a server that must never accept work it cannot account for.
// /   Leave this FALSE unless a missing component should take the whole site down.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$RequireResourceAwareness = FALSE;
// /  --Core Manager Subprocess Poll Interval--
// /   How long the Core Manager waits for work before checking on its subordinates.
// /   A shorter interval detects a dead manager faster & wakes the process more often.
// /   Valid options are integers 1 and larger.
// /   Default is 5.
$CoreManagerSubprocessPollInterval = 5;
// /  --Resource Poll Interval--
// /   How often the Resource Manager re-reads system load & memory to adjust the budget.
// /   Valid options are integers 1 and larger.
// /   Default is 10.
$ResourcePollInterval = 10;
// /  --Worker Reap Interval--
// /   How often the Worker Manager scans for workers that have outlived their runtime.
// /   Valid options are integers 1 and larger.
// /   Default is 15.
$WorkerReapInterval = 15;
// /  --Worker Stale Grace Period--
// /   Seconds added to every expected runtime before a worker is considered stale.
// /   A conversion that is merely slow should not be reaped, so keep this generous.
// /   A command that uses all the time --Maximum Per Conversion Runtime-- allows it leaves its worker this
// /   long to say so, clear up after it & go on, before the listener would end the worker too.
// /   Valid options are integers 0 and larger.
// /   Default is 60.
$WorkerStaleGracePeriod = 60;
// /  --Total Resource Budget--
// /   The total budget available for concurrent conversions, in arbitrary cost units.
// /   Set to 0 to derive the budget from the processor count at one hundred units per core.
// /   Valid options are integers 0 and larger.
// /   Default is 0.
$TotalResourceBudget = 0;
// /  --Reserve Resource Percentage--
// /   The share of the total budget never handed to a conversion.
// /   This is what keeps the server answering requests while it is fully loaded.
// /   Valid options are integers 0 through 90.
// /   Default is 20.
$ReserveResourcePercentage = 20;
// /  --Maximum Concurrent Workers--
// /   A hard ceiling on tracked conversions, applied before the budget is consulted.
// /   Set to 0 to let the budget decide alone.
// /   Valid options are integers 0 and larger.
// /   Default is 0.
$MaxConcurrentWorkers = 0;
// /  --Maximum Expected Runtime--
// /   The longest runtime a worker may be given at once, in seconds.
// /   A worker is given its time again before each command it runs, so this bounds one command of an
// /   operation & not the whole of it, however many files or attempts the operation has.
// /   Keep it no smaller than the largest figure in --Maximum Per Conversion Runtime--. A command whose
// /   type may take longer than this runs for this long & --Worker Stale Grace Period--, & is then ended.
// /   So is one whose type has no time limit there. The log names this setting where that ends one.
// /   A request for more than this is given this, & is never refused for its time.
// /   Until v4.5.1 this was 900, & an installation made before then keeps its own until it is changed.
// /   Restart the listener once it is, because a running one goes by what it read as it started.
// /   Valid options are integers greater than 0.
// /   Default is 7200.
$MaxExpectedRuntime = 7200;
// /  --Maximum Runtime Extensions--
// /   How many times one worker may ask for time on top of what it has before it is refused.
// /   The time a worker is given before each command it runs is not an extension & is not counted, so
// /   this shortens nothing --Maximum Per Conversion Runtime-- allows. Nothing here asks for an extension.
// /   Valid options are integers 0 and larger.
// /   Default is 3.
$MaxRuntimeExtensions = 3;
// /  --Default Conversion Cost--
// /   The budget cost charged for a conversion that does not declare its own.
// /   Valid options are integers greater than 0.
// /   Default is 10.
$DefaultConversionCost = 10;
// /  --Default Expected Runtime--
// /   The runtime a worker is given as it begins, & once more as a command it ran ends, in seconds.
// /   It is for what the worker does itself. Each command it runs is given the figure its type has in
// /   --Maximum Per Conversion Runtime--, so this bounds no conversion, & a file that would take longer
// /   than this to copy is given longer. More than --Maximum Expected Runtime-- is treated as that.
// /   Valid options are integers greater than 0.
// /   Default is 120.
$DefaultExpectedRuntime = 120;
// /  --Low Storage Warning--
// /   The free share of a disk at which the listener warns that a data location is filling, in percent.
// /   The listener measures every disk holding a data location each --Resource Poll Interval--, & logs a
// /   warning once when a disk falls to this share free or less, & a line once when it recovers.
// /   Requires a running listener. See --Enable Resource Awareness--.
// /   Set to 0 to warn about nothing but the reserve below.
// /   Valid options are integers 0 through 99.
// /   Default is 10.
$LowStorageWarning = 10;
// /  --Storage Reserve--
// /   The free space the listener keeps on every disk holding a data location, in megabytes.
// /   Once a disk has this much free or less, nothing new is written to it. Uploads, conversions & every
// /   other operation that writes are refused, & the log says why, until more is free.
// /   An upload that would take a disk within the reserve is refused before it is written.
// /   Downloads & deletes still work, because deleting is how space is freed.
// /   Keep it larger than the largest file a conversion here writes, because a conversion that started
// /   before the reserve was reached may still finish.
// /   It keeps a disk from filling to nothing, which would stop the logs & the operating system as well.
// /   Requires a running listener. See --Enable Resource Awareness--.
// /   An application that offers libraries keeps it for every write to one itself, on the disk the
// /   library is on, listener or not.
// /   Set to 0 to refuse nothing.
// /   Valid options are integers 0 and larger.
// /   Default is 1024.
$StorageReserve = 1024;
// /  --Maximum Workflow Steps--
// /   The most steps a workflow may have. A workflow with more is not offered, & --workflow --list says why.
// /   Requires --Enable Workflows--.
// /   Valid options are integers 1 and larger.
// /   Default is 16.
$MaxWorkflowSteps = 16;
// /  --Maximum Workflow Files--
// /   The most files a workflow is started on, & the most any one of its steps runs on.
// /   Requires --Enable Workflows--.
// /   Valid options are integers 1 and larger.
// /   Default is 100.
$MaxWorkflowFiles = 100;
// /  --Maximum Workflow Runtime--
// /   The longest a workflow may run, in minutes. It is checked before each operation, & a workflow past it stops there.
// /   An operation already running is left to finish, because a converter stopped part way leaves a broken file.
// /   A session is not swept while its workflow runs, however long that is, from v4.5.1.
// /   Requires --Enable Workflows--.
// /   Valid options are integers 1 and larger.
// /   Default is 30.
$MaxWorkflowRuntime = 30;
// /  --Maximum Concurrent Workflows--
// /   The most workflows that may run at once on this server, across every session.
// /   A workflow waiting for a resource budget is still running, so it counts.
// /   One more is refused until one ends, & the page says the server is busy.
// /   Requires --Enable Workflows--.
// /   Valid options are integers 1 and larger.
// /   Default is 4.
$MaxConcurrentWorkflows = 4;
// / ------------------------------

// / ------------------------------
// / ---Supported File Format Information---
// /
// /  --Supported Archive Formats--
// /   What an archive may be written as, & what a selection of files may be archived in. It is the Archive family's output list, from v4.2.8.
// /   gz, bz2 & xz are written as a tar compressed that way, because an archive holds folders, & tgz is a gz by its other name.
// /   rar is written by the RAR utility, which is installed apart from 7-Zip, & a server without it refuses rar with error 13013.
$UserArchiveArray = array('zip', 'rar', 'tar', '7z', 'iso', 'gz', 'tgz', 'bz2', 'xz', 'wim');
// /  --Supported Bootable ISO Output Formats--.
$UserBootableIsoArray = array('iso_mbr-boot', 'iso_gpt-boot', 'iso_gpt-boot-x86', 'iso_gpt-boot-x86-64', 'iso_gpt-boot-arm32', 'iso_gpt-boot-arm64');
// /  --Supported Dearchive Formats--
// /   What an archive may be read from. It is the Archive family's input list, from v4.2.8, the list Extract reads from, & the list a file's
// /   archive menu is drawn for. Until v4.2.8 the Archive family read --Supported Archive Formats--, so a gz drew a menu that then failed.
// /   A tar.gz & a tar.bz2 are matched by their last extension, as every file is, so gz & bz2 are what read them.
$UserDearchiveArray = array('zip', 'rar', 'tar', 'bz', 'gz', 'bz2', '7z', 'iso', 'vhd', 'vdi', 'tar.bz2', 'tar.gz', 'cbr', 'cbz', 'tgz', 'tbz', 'txz', 'xz', 'lzma', 'z', 'cpio', 'deb', 'rpm', 'wim', 'arj', 'cab', 'lzh');
// /  --Supported Document Input Formats--
// /   The documents a user may convert FROM, from v4.2.8. Until then one list was both, so a format LibreOffice reads & does not write could
// /   not be offered. docm & dotx are read & never written, & no macro a document carries is run, because LibreOffice converts without them.
// /   wpd, abw & pages are WordPerfect, AbiWord & Apple Pages documents, which LibreOffice reads & cannot write.
$UserDocumentInputArray = array('txt', 'doc', 'docx', 'rtf', 'odt', 'pdf', 'docm', 'dot', 'dotx', 'ott', 'fodt', 'wpd', 'abw', 'pages');
// /  --Supported Document Output Formats--
// /   The documents a user may convert TO, from v4.2.8. ott is an OpenDocument template & fodt an OpenDocument text saved as one XML file.
// /   A pdf becomes txt by the E-Book family, because LibreOffice opens a PDF as a drawing, which has no text to write.
$UserDocumentOutputArray = array('txt', 'doc', 'docx', 'rtf', 'odt', 'pdf', 'ott', 'fodt');
// /  --Supported Spreadsheet Input Formats--
// /   The spreadsheets a user may convert FROM, from v4.2.8. xlsm is read & never written, & no macro it carries is run.
// /   ots is an OpenDocument template & fods an OpenDocument spreadsheet saved as one XML file.
$UserSpreadsheetInputArray = array('csv', 'xls', 'xlsx', 'ods', 'xlsm', 'ots', 'fods');
// /  --Supported Spreadsheet Output Formats--
// /   The spreadsheets a user may convert TO, from v4.2.8.
// /   pdf is written from v4.3.0, as every other kind of document lists it, because the Document family claims a conversion only where
// /   one kind lists both formats from v4.3.0, & a workflow converted a spreadsheet to pdf before it.
$UserSpreadsheetOutputArray = array('csv', 'xls', 'xlsx', 'ods', 'pdf');
// /  --Supported XPS Input Formats--.
$UserXPSInputArray = array('xps', 'oxps');
// /  --Supported XPS Output Formats--.
$UserXPSOutputArray = array('pdf');
// /  --Supported Presentation Input Formats--.
// /   otp is an OpenDocument template & fodp an OpenDocument presentation saved as one XML file, from v4.2.8.
$UserPresentationInputArray = array('pptx', 'ppt', 'potx', 'potm', 'pot', 'ppa', 'odp', 'otp', 'fodp');
// /  --Supported Presentation Output Formats--.
// /   ppa is not written, from v4.2.8. LibreOffice has never written a PowerPoint add-in, & every request for one failed.
$UserPresentationOutputArray = array('pptx', 'ppt', 'potx', 'potm', 'pot', 'odp', 'pdf');
// /  --Supported Image Input Formats--
// /   What a user may upload. Every entry is a format the Image pipeline declares
// /   as an input, so nothing here is offered & then refused.
// /   A layered psd is read as the image its layers flatten to, & a pdf, gif or tiff of several images is read as its first when the
// /   output holds one, from v4.2.8. Until then such a file was written as a file for each image, & the conversion failed.
// /   exr & the camera raw formats cr2, nef, arw & dng are read, from v4.3.0, where ImageMagick is built with OpenEXR & LibRaw, as
// /   Documentation/Build/build-imagemagick-v7.sh builds it.
$UserImageInputArray = array('jpeg', 'jpg', 'png', 'bmp', 'gif', 'webp', 'dds', 'avif', 'heic', 'ico', 'tiff', 'tif', 'jp2', 'jpe', 'dib', 'j2k', 'jxl', 'heif', 'tga', 'pcx', 'pnm', 'pbm', 'pgm', 'ppm', 'xpm', 'xbm', 'hdr', 'dpx', 'cin', 'psd', 'pdf', 'exr', 'cr2', 'nef', 'arw', 'dng');
// /  --Supported Image Output Formats--
// /   What a user may ask for. Every entry is a format the pipeline declares as an
// /   output.
// /   avif is written only where libheif has an AV1 encoder. ImageMagick is told the format it writes, from v4.2.8, so a server without
// /   one refuses avif. Until then it wrote a png under the name asked for.
// /   heic & heif are written, from v4.3.0, where libheif has an HEVC encoder, & exr where ImageMagick is built with OpenEXR. The build
// /   script installs libheif's encoders, which Ubuntu 24.04 packages apart from libheif.
$UserImageOutputArray = array('jpeg', 'jpg', 'png', 'bmp', 'gif', 'webp', 'dds', 'avif', 'heic', 'heif', 'ico', 'tiff', 'tif', 'jp2', 'jpe', 'dib', 'j2k', 'jxl', 'tga', 'pcx', 'pnm', 'pbm', 'pgm', 'ppm', 'xpm', 'hdr', 'exr', 'cin', 'pdf', 'eps');
// /  --Supported Audio Input Formats--.
// /   A video is read for its sound, from v4.2.8, so mp4, mkv, avi, mov, webm & the other video containers here become audio from the Audio menu.
// /   It names only formats an upload can be read as, from v4.3.1. A stream, a hash or a display FFMPEG writes & never reads, a device,
// /   a demuxer ffmpegDemuxers.php refuses & a name FFMPEG does not know were taken out. Documentation/DEVELOPMENT_NOTES.txt names each.
$UserMediaInputArray = array('sox', 'spdif', 'spx', 'tta', 'u16be', 'u16le', 'u24be', 'u24le', 'u32be', 'u32le', 'u8', 'voc', 'wav', 'wv', 'wsaud', 'mulaw', 'mxf', 'mxf_d10', 'mxf_opatom', 'oga', 'ogg', 'opus', 'psp', 'rawvideo', 's16be', 's16le', 's24be', 's24le', 's32be', 's32le', 's8', 'sbc', 'ilbc', 'ircam', 'latm', 'lrc', 'mp2', 'mp3', 'mlp', 'flac', 'g722', 'g723_1', 'g726', 'g726le', 'gsm', 'caf', 'daud', 'dts', 'eac3', 'f32be', 'f32le', 'f64be', 'f64le', 'ac3', 'ac4', 'adts', 'aiff', 'alaw', 'amr', 'aptx', 'aptx_hd', 'argo_asf', 'argo_cvg', 'ast', 'au', 'aa', 'aac', 'aax', 'acm', 'act', 'adp', 'adx', 'aea', 'afc', 'aix', 'alp', 'amrnb', 'amrwb', 'apac', 'apc', 'ape', 'apm', 'binka', 'bit', 'boa', 'bonk', 'brstm', 'dfpwm', 'dsf', 'dss', 'epaf', 'fsb', 'fwse', 'g729', 'hca', 'idf', 'kux', 'kvag', 'laf', 'loas', 'luodat', 'lvf', 'lxf', 'mca', 'mcc', 'mlv', 'mmf', 'mods', 'moflex', 'mpc8', 'msf', 'msnwctcp', 'mtaf', 'musx', 'nc', 'nistsphere', 'nsp', 'paf', 'pam_pipe', 'pbm_pipe', 'pfm_pipe', 'pp_bnk', 'psxstr', 'pva', 'pvf', 'qcp', 'rka', 'rl2', 'rpl', 'rso', 's337m', 'sbg', 'scd', 'sdns', 'sds', 'sdx', 'siff', 'simbiosis_imx', 'sln', 'smk', 'smush', 'sol', 'svag', 'svs', 'tak', 'thp', 'tty', 'ty', 'usm', 'vag', 'vidc', 'vpk', 'vqf', 'w64', 'wady', 'wavarc', 'wsd', 'wsvqa', 'wve', 'xa', 'xbin', 'xbm_pipe', 'xmd', 'xpm_pipe', 'xwma', 'yop', 'wma', 'm4a', 'mp4', 'm4v', 'mkv', 'webm', 'avi', 'mov', 'wmv', 'asf', 'flv', 'mpg', 'mpeg', 'ogv', '3gp', 'vob', 'rm', 'aif', 'mka', 'ra');
// /  --Supported Audio Output Formats--.
$UserMediaOutputArray = array('mp3', 'aac', 'ogg', 'wma', 'mp2', 'flac', 'm4a', 'wav', 'oga', 'opus', 'aiff', 'au', 'ac3', 'mka');
// /  --Supported Video Input Formats--.
// /   It names only formats an upload can be read as, from v4.3.1. A stream, a hash or a display FFMPEG writes & never reads, a device,
// /   a demuxer ffmpegDemuxers.php refuses & a name FFMPEG does not know were taken out. Documentation/DEVELOPMENT_NOTES.txt names each.
$UserVideoInputArray = array('svcd', 'swf', 'truehd', 'vc1', 'vc1test', 'vcd', 'vob', 'vvc', 'webm', 'yuv4mpegpipe', 'mpjpeg', 'mxf', 'mxf_d10', 'mxf_opatom', 'nut', 'obu', 'ogv', 'psp', 'rawvideo', 'rm', 'roq', 'smjpeg', 'hevc', 'image2', 'image2pipe', 'ipod', 'ismv', 'm4v', 'matroska', 'mjpeg', 'mov', 'mp4', 'mpeg', 'mpeg1video', 'mpeg2video', 'mpegts', 'mpegtsraw', 'mpegvideo', 'film_cpk', 'filmstrip', 'gxf', 'h261', 'h263', 'h264', 'avs2', 'avs3', 'cavsvideo', 'cavs', 'dirac', 'dnxhd', 'dv', 'dvd', 'evc', '3g2', '3gp', 'apng', 'argo_asf', 'argo_cvg', 'asf', 'asf_stream', 'avi', 'avif', 'avm2', '3dostr', '4xm', 'adf', 'ads', 'alias_pix', 'anm', 'argo_brp', 'asf_o', 'av1', 'avs', 'bethsoftvid', 'bfi', 'bink', 'bmv', 'brender_pix', 'cdg', 'cdxl', 'cine', 'cri', 'dcstr', 'derf', 'dfa', 'dhav', 'dsicin', 'dtshd', 'dxa', 'ea', 'exr', 'fits', 'flic', 'frm', 'gdv', 'genh', 'gif', 'idcin', 'iff', 'ifv', 'ingenient', 'ipmovie', 'iss', 'iv8', 'ivf', 'ivr', 'j2k', 'jp2', 'jv', 'live_flv', 'lmlm4', 'mtv', 'mv', 'mvi', 'mxg', 'nsv', 'nuv', 'osq', 'pcx_pipe', 'pdv', 'pgm_pipe', 'pgx_pipe', 'phm_pipe', 'pictor_pipe', 'png_pipe', 'ppm_pipe', 'psd_pipe', 'qdraw_pipe', 'qoi_pipe', 'r3d', 'redspark', 'rsd', 'sdr2', 'ser', 'sga', 'sgi_pipe', 'shn', 'sunrast_pipe', 'svg_pipe', 'tiff_pipe', 'tmv', 'v210', 'v210x', 'vbn_pipe', 'vividas', 'vivo', 'vmd', 'wc3movie', 'webm_dash_manifest', 'webp_pipe', 'wtv', 'xmv', 'xvag', 'xwd_pipe', 'mkv', 'wmv', 'flv', 'mpg');
// /  --Supported Video Output Formats--.
// /   ogv is written as Theora & Vorbis, webm as VP9 & Opus, from v4.3.0, & every other format here as H.264.
// /   VP9 is encoded in real time, so a webm takes about as long as an mp4, & a Raspberry Pi can write one.
$UserVideoOutputArray = array('3gp', 'mkv', 'avi', 'mp4', 'mpeg', 'wmv', 'mov', 'm4v', 'ogv', 'webm', 'flv', 'ts', 'mpg');
// /  --Supported Stream Formats--.
$UserStreamArray = array('m3u8', 'ts');
// /   The old array offered ts as an upload & m3u8 as an output, which is each direction
// /   backwards. A stream is fetched as a playlist & written as a media file.
// /  --Supported Drawing Input Formats--
// /   What a user may upload. Every entry is a format the Drawing pipeline declares
// /   as an input, so nothing here is offered & then refused.
$UserDrawingInputArray = array('dxf', 'vdx', 'fig', 'dia', 'wpg');
// /  --Supported Drawing Output Formats--
// /   What a user may ask for. Every entry is a format the pipeline declares as an
// /   output.
// /   Dia writes a diagram as a picture, a page or a drawing for another program as well, from v4.2.8. plt is for a pen plotter, & tex is
// /   a LaTeX picture drawn with PGF.
$UserDrawingOutputArray = array('dxf', 'vdx', 'fig', 'dia', 'wpg', 'shape', 'png', 'svg', 'pdf', 'eps', 'emf', 'plt', 'tex');
// /  --Supported SVG Input Formats--.
// /   Inkscape imports ai, cdr, vsd, emf & wmf drawings, & a pdf's first page, from v4.2.8. eps & ps are not read, because a PostScript file is a program.
$UserSVGInputArray = array('svg', 'plain-svg', 'svgz', 'ai', 'pdf', 'emf', 'wmf', 'cdr', 'vsd');
// /  --Supported SVG Output Formats--.
// /   hpgl is for a pen plotter, & tex is a LaTeX picture drawn with PSTricks.
$UserSVGOutputArray = array('png', 'pdf', 'ps', 'eps', 'emf', 'wmf', 'svg', 'svgz', 'dxf', 'hpgl', 'tex');
// /  --Supported Model Formats--
// /   This array was offered as both the input list & the output list, which the audio,
// /   video & vector converters each split in two. The two below carry those directions.
// /   All three are required. A config missing any of them is refused at startup, & root's
// /   --config --repair adds what is missing.
// /   This one decides only what may be uploaded.
$UserModelArray = array('stl', 'ply', 'off', 'fbx', 'gltf', 'glb', 'obj', 'x3d', 'wrl', '3ds', 'dxf');
// /  --Supported Model Input Formats--
// /   What a user may upload for a model conversion.
// /   Every entry must be a format the Model pipeline declares as an input, or the upload is
// /   offered & then refused by a pipeline that never claimed it.
// /   x, 3mf & dxf are written & not read, from v4.3.2. MeshLab has no reader for any of them, &
// /   HRConvert2's own Assimp no importer. An older config.php keeps them here, & the three should go.
// /   x3d & ctm are written & not read, from v4.3.7, & an older config.php keeps them here & in
// /   --Supported Model Formats-- too. Both should go.
// /   3ds & dae were read by nothing from v4.4.6, when trimesh took MeshLab's place, & an older
// /   config.php keeps them here & in --Supported Model Formats--. dae should go from both,
// /   because the pipeline refuses it with error 9005.
// /   x3d, wrl, 3ds & dxf are read by Blender, through the ModelBlender pipeline, from v4.4.8,
// /   where the 3D Scenes subsystem is installed. An update by -u brings them from v4.5.0, & a
// /   config.php kept by hand gains them only by hand, here & in --Supported Model Formats--.
// /   blend is written & never read, so it is in neither.
// /   A format taken out of this list is neither converted nor drawn by the Preview operation, so
// /   a reader can be turned off here.
$UserModelInputArray = array('stl', 'ply', 'off', 'fbx', 'gltf', 'glb', 'obj', 'x3d', 'wrl', '3ds', 'dxf');
// /  --Supported Model Output Formats--
// /   What a user may ask for. This list is longer than the input list & that is the whole
// /   reason the two are separate.
// /   dxf, wrl & ctm were written by MeshLab until v4.4.6. wrl & ctm are written by nothing now. An
// /   older config.php keeps them here, & the two should go, as the pipeline refuses each with
// /   error 9004. u3d was never offered, because MeshLab wrote it only through a separate
// /   converter, & a format that works most of the time is worse than one never offered.
// /   blend & dxf are written by Blender, through the ModelBlender pipeline, from v4.4.8, where the
// /   3D Scenes subsystem is installed. An update by -u brings blend from v4.5.0, & a config.php
// /   kept by hand gains it only by hand, & keeps dxf.
$UserModelOutputArray = array('stl', 'ply', 'off', '3ds', 'fbx', 'dae', 'gltf', 'glb', 'obj', '3mf', 'x3d', 'x', 'assbin', 'json', 'blend', 'dxf');
// /  --Supported SCAD Input Formats--
// /   What a user may upload. Every entry is a format the Scad pipeline declares
// /   as an input, so nothing here is offered & then refused.
$UserSCADInputArray = array('scad');
// /  --Supported SCAD Output Formats--
// /   What a user may ask for. Every entry is an export format OpenSCAD produces from 3D geometry.
// /   DXF & SVG are deliberately absent. OpenSCAD exports those only from 2D geometry such as square(), circle() or projection(),
// /   a model built from cube() cannot produce them, & HRConvert2 cannot know which a source is.
// /   PNG is deliberately absent because a useful render would require camera & image size arguments.
$UserSCADOutputArray = array('stl', 'off', 'amf', '3mf', 'csg');
// /  --Supported Subtitle Input Formats--.
// /   It names only formats an upload can be read as, from v4.3.1. A stream, a hash or a display FFMPEG writes & never reads, a device,
// /   a demuxer ffmpegDemuxers.php refuses & a name FFMPEG does not know were taken out. Documentation/DEVELOPMENT_NOTES.txt names each.
$UserSubtitleInputArray = array('sub', 'sbv', 'srt', 'sup', 'webvtt', 'wtv', 'oma', 'rso', 'scc', 'jacosub', 'kvag', 'microdvd', 'ffmetadata', 'fits', 'dvbsub', 'dvbtxt', 'gsm', 'ass', 'vobsub', 'mpl2', 'mpsub', 'pjs', 'realtext', 'sami', 'stl', 'subviewer', 'subviewer1', 'tedcaptions', 'txd', 'vtt', 'ssa', 'dvb', 'vplayer', 'smi');
// /  --Supported Subtitle Output Formats--.
// /   ttml is written, from v4.2.8. FFMPEG reads MicroDVD, JACOsub & MPL2 & writes none of them.
$UserSubtitleOutputArray = array('vtt', 'ssa', 'ass', 'srt', 'ttml');
// /  --Supported OCR Formats--
// /   What OCR may read. It writes a pdf, or a format --Supported Document Output Formats-- lists.
$UserPDFWorkArr = array('pdf', 'jpg', 'jpeg', 'png', 'bmp', 'webp', 'gif');
// /  --Supported Ebook Input Formats--
// /   The e-book formats a user may convert FROM.
// /   Several of these overlap with the document & archive formats on purpose. Each menu names its family, from v4.2.8, so a docx to pdf
// /   asked of the E-Book menu is converted by Calibre. A request that names no family, as a workflow's, is converted by the first family
// /   that converts the pair, so an ordinary docx to pdf stays with LibreOffice & a cbz to cbr stays with 7-Zip.
// /   htmlz, a zip holding a book as HTML, is read & written, from v4.2.8.
// /   PDF input is supported but is the weakest conversion Calibre performs. A PDF has no
// /   reflowable structure to recover, so the result is frequently poor. It is offered
// /   because it is occasionally the only option, not because it works well.
$UserEbookInputArray = array('epub', 'mobi', 'azw', 'azw3', 'azw4', 'fb2', 'fbz', 'lit', 'lrf', 'pdb', 'pml', 'rb', 'snb', 'tcr', 'txt', 'txtz', 'rtf', 'odt', 'docx', 'pdf', 'chm', 'cbz', 'cbr', 'cbc', 'prc', 'htmlz');
// /  --Supported Ebook Output Formats--
// /   The e-book formats a user may convert TO.
// /   Calibre writes PDF through Qt WebEngine, which needs more memory than any other output, so
// /   PDF is the first to fail inside a small --Maximum Per Conversion Resources-- ceiling.
// /   Calibre writes PML only zipped, as pmlz, & writes OEB as a folder, which cannot be handed
// /   to a browser, so neither pml nor oeb is offered.
$UserEbookOutputArray = array('epub', 'mobi', 'azw3', 'fb2', 'lit', 'lrf', 'pdb', 'pmlz', 'rb', 'snb', 'tcr', 'txt', 'txtz', 'rtf', 'docx', 'pdf', 'htmlz');
// /  --Supported Data Input Formats--
// /   The structured data formats a user may convert FROM, from v4.2.5. Dasel reads every one.
// /   csv is also a spreadsheet. A request that names no family is converted by the first family that converts the pair, so csv to xlsx
// /   stays with LibreOffice, & only csv to another data format reaches the Data pipeline.
$UserDataInputArray = array('json', 'yaml', 'yml', 'toml', 'xml', 'csv');
// /  --Supported Data Output Formats--
// /   The structured data formats a user may convert TO, from v4.2.5.
// /   TOML is written only from a document that is a table at its top, & CSV only from a list of records with the same plain fields.
// /   Anything else is refused with an error that says why, rather than written wrong.
// /   XML is written by yq, under one root element. A server without yq refuses XML with an error that says so.
$UserDataOutputArray = array('json', 'yaml', 'yml', 'toml', 'xml', 'csv');
// /  --Supported LaTeX Input Formats--
// /   The LaTeX documents a user may typeset, from v4.2.5.
// /   A document is typeset alone, so one that needs another file, an image or a bibliography it was uploaded beside fails, & says so.
$UserLaTeXInputArray = array('tex', 'latex');
// /  --Supported LaTeX Output Formats--
// /   XeLaTeX writes a PDF & nothing else.
$UserLaTeXOutputArray = array('pdf');
// /  --Supported Trace Input Formats--
// /   The images a user may trace into vector outlines, from v4.2.5.
// /   Every one of them is an image as well. A request that names no family is converted by the first family that converts the pair, so
// /   png to jpg stays with ImageMagick, & only an image becoming a vector drawing reaches the Trace pipeline.
// /   Potrace reads bmp & the pnm formats itself, & ImageMagick reduces the rest to a grey bitmap first.
$UserTraceInputArray = array('bmp', 'png', 'jpg', 'jpeg', 'gif', 'tif', 'tiff', 'webp', 'pbm', 'pgm', 'ppm', 'pnm');
// /  --Supported Trace Output Formats--
// /   The vector formats a traced image may be written as, from v4.2.5.
// /   Potrace draws the dark parts of an image as filled outlines. A logo, a signature or a scanned drawing traces well, & a photograph
// /   comes out as black & white shapes.
$UserTraceOutputArray = array('svg', 'dxf', 'pdf', 'eps', 'ps');
// /  --Supported Email Input Formats--
// /   The Outlook messages a user may convert, from v4.2.5.
$UserEmailInputArray = array('msg');
// /  --Supported Email Output Formats--
// /   eml is a standard email every mail program opens, & mbox is a mailbox holding the one message, which every mail program imports.
$UserEmailOutputArray = array('eml', 'mbox');
// /  --Supported Markup Input Formats--
// /   The documents a user may convert with Pandoc, from v4.2.5.
// /   Several are documents, e-books or spreadsheets as well, on purpose. Each menu names its family, from v4.2.8, so a docx to pptx asked
// /   of the Markup menu is converted by Pandoc, which can, & not by LibreOffice, which cannot. A request that names no family is converted
// /   by the first family that converts the pair, so docx to pdf stays with LibreOffice & docx to epub stays with Calibre.
// /   dbk is DocBook, pod Perl's documentation, t2t txt2tags & tsv a table of values separated by tabs, from v4.2.8.
// /   A tex document becoming a pdf is typeset by the LaTeX pipeline, & becoming anything else is converted by this one.
// /   html & htm are not among them. html is a file this application refuses, & ABOUT_DATA_DIRECTORY_PROTECTION.txt says why htm is too.
$UserMarkupInputArray = array('md', 'markdown', 'rst', 'adoc', 'asciidoc', 'jira', 'textile', 'org', 'mediawiki', 'dokuwiki', 'creole', 'muse', 'djot', 'typ', 'tex', 'latex', 'docx', 'odt', 'epub', 'rtf', 'ipynb', 'opml', 'fb2', 'csv', 'pptx', 'xlsx', 'dbk', 'pod', 't2t', 'tsv');
// /  --Supported Markup Output Formats--
// /   The documents Pandoc may write, from v4.2.5. md is written as GitHub Flavored Markdown.
// /   A pdf is typeset by XeLaTeX, which the LaTeX subsystem installs. A server without it refuses a pdf with an error that says so.
// /   A document is converted alone, so an image it names is left out, & a pptx or an ipynb that cannot be written without one fails & names it.
// /   dbk is written as DocBook 5, & t2t as txt2tags, from v4.2.8.
$UserMarkupOutputArray = array('md', 'rst', 'adoc', 'jira', 'textile', 'org', 'mediawiki', 'dokuwiki', 'muse', 'djot', 'typ', 'tex', 'docx', 'odt', 'epub', 'rtf', 'ipynb', 'opml', 'fb2', 'txt', 'pdf', 'pptx', 'texi', 'icml', 'dbk', 't2t');
// /  --Supported Graph Input Formats--
// /   The graphs a user may draw, written in Graphviz's DOT language, from v4.2.6.
// /   gv is the only one, as Graphviz recommends, because dot is a Word template to the document family. A graph saved as dot is renamed gv.
$UserGraphInputArray = array('gv');
// /  --Supported Graph Output Formats--
// /   What a graph may be drawn as, from v4.2.6. svg & pdf stay sharp at any size, png, jpg, gif & webp are pictures, & eps & ps are
// /   PostScript for print.
$UserGraphOutputArray = array('svg', 'png', 'pdf', 'jpg', 'gif', 'webp', 'eps', 'ps');
// / ------------------------------
