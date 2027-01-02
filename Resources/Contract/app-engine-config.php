<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 9/8/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v4.5.1.
// / This application's Engine settings, loaded after engineConfig.php, so anything it sets wins.
// / A package ships a configuration with working defaults, & the thing being configured drops a file beside it that overrides what it needs, as Apache & PHP do.
// / engineConfig.php belongs to the Engine & is replaced wholesale when a newer Engine arrives, while this file belongs to the application & survives that.
// / So an Engine upgrade is a directory copy.
// / Set only what differs, because a setting repeated here at the Engine's value silently stops tracking the Engine's default when that default changes.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-35000, An engine configuration cannot be loaded directly!');
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / What this application is called.
// / The Engine uses the name in log entries & error numbers, & the slug wherever a name has
// / to survive a filesystem or a socket path.
$EngineApplicationName = 'HRConvert2';

// / HRConvert2 is started through convertCore.php.
$EngineEntryPoint = 'convertCore.php';
$EngineApplicationSlug = 'hrconvert2';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The providers. Every one names a function this application defines, & the Engine calls what it is given without knowing anything else about it.
// / This is the whole of how the Engine learns about an application, through these names.
// / The Engine asks the operator on the terminal & repairs the installation itself, so this application names no prompt & no repair of its own.
// / Its environment is the Engine's to report, with the policies below, so it names no environment provider either.
// /
// / An Engine with none of them still runs & does less, which is the correct degradation
// / rather than a failure. See ABOUT_ENGINE_CONTRACT.txt.

// /   Returns the configuration model for this application's own half of config.php. What a config file cannot say about itself.
$EngineConfigModelProvider = 'applicationConfigModel';

// /   Returns what only this application knows for the report -v prints, its dependencies, subsystems, interfaces & conversion types.
$EngineReportProvider = 'applicationVersionReport';

// /   Returns what only this application knows for the help -h prints, its description, its sections & its address.
$EngineHelpProvider = 'applicationHelpInfo';

// /   Returns the sandbox profiles this application's tools run under. The Engine asks for them as it starts, assembles
// /   a sandbox from each & knows nothing about any tool named in them.
$EngineSandboxProvider = 'getSandboxProfiles';

// /   The errors that say one of those tools was refused for want of a sandbox, by the name of its profile, from HRConvert2 v4.5.1. They are the ones its
// /   pipelines hand answerSandboxRefusal(). -v prints them where none can be built, & hrconvert2-test-refusals-cli.php holds each to the code.
// /   They are no part of a profile, because a dependency is approved under its profile & no tool runs otherwise for them.
$EngineSandboxRefusals = array(
  'libreoffice' => array(2004),
  'gxps' => array(2005),
  'imagemagick' => array(8002, 37004, 46002),
  'assimp' => array(9003),
  'trimesh' => array(9003),
  'blender' => array(9103, 9205),
  'dia' => array(10001),
  'ffmpeg' => array(11002, 12002, 21000, 22001, 37004, 41006),
  'archive' => array(13006, 37004, 39001),
  'tesseract' => array(15012),
  'inkscape' => array(25002),
  'resvg' => array(25002),
  'openscad' => array(27007),
  'calibre' => array(30002),
  'poppler' => array(37004, 42005),
  'mat2' => array(41006),
  'dasel' => array(44002),
  'yq' => array(44002),
  'xelatex' => array(45002),
  'potrace' => array(46002),
  'msgconvert' => array(47002),
  'pandoc' => array(48002),
  'graphviz' => array(49002),
  'clamav' => array(507),
  'scancore' => array(508),
  'generic' => array(39, 21001, 37004));

// /   The profiles whose pipeline builds a sandbox of its own & refuses by itself where none can be built, whatever --Require Sandbox-- &
// /   --Require Sandbox On Docker-- say, from HRConvert2 v4.5.1. The Scad pipeline always has, because an include names other files.
// /   -v & the environment check name each beside the profiles that set RequireSandbox.
$EngineOwnSandboxes = array('openscad');

// /   The policies this application keeps on the host, beside the Engine's own sandbox profile, & the function that checks each.
// /   A check accepts whether it may repair & returns a validity boolean & a status word, as verifySandboxPolicy() does.
// /   -fp & the Environment Manager repair each, & -v, the listener & the Environment Manager report each on a line labelled Finding.
// /   ImageMagick is the policy every conversion that runs ImageMagick carries, & OpenSCAD AppArmor is what confines OpenSCAD on this host.
$EnginePolicyChecks = array(
  'ImageMagick' => array('Check' => 'verifyImageMagickPolicy', 'Finding' => 'ImageMagick policy'),
  'OpenSCAD AppArmor' => array('Check' => 'verifyOpenScadPolicy', 'Finding' => 'OpenSCAD AppArmor'));

// /   Moves a manager that has run for a while on to the logfile it should be writing now.
$EngineLogProvider = 'refreshLogFile';

// /   Returns the operations a workflow may run & the kinds of file a step may name.
// /   Each is the code a button runs, so a workflow does nothing a user could not do by hand.
$EngineOperationProvider = 'applicationOperations';

// /   The defaults this application gives the Engine's settings, where the Engine's own would not do.
// /   A setting's name, documentation & default are the Engine's, in Resources/Engine/config-template.php, & a default here
// /   replaces only the value, in a config.php written from the templates & in what a reset writes.
// /   Each value is written as config.php writes it, so a string carries its quotes.
// /   HRConvert2 names itself & its folders, & says where its updates come from.
$EngineSettingDefaults = array(
  'InstLoc' => "'/var/www/html/HRProprietary/HRConvert2'",
  'ConvertLoc' => "'/DATA/HRConvert2'",
  'ApplicationName' => "'HRConvert2'",
  'ApplicationTitle' => "'Convert Anything!'",
  'UpdateSourceRepository' => "'zelon88/HRConvert2'");

// /   Handles arguments beginning --app. This application has none yet, & the first
// /   will be conversion from the command line.
$EngineApplicationArgumentHandler = '';

// /   The folder inside the installation holding the workflows this release ships.
$EngineShippedWorkflows = 'Resources/Workflows';

// /   This application offers the Engine's accounts. An installation has them only once its
// /   administrator sets --Enable Authentication-- to TRUE in config.php.
$EngineEnableAuthentication = TRUE;

// /   The folders every session holds for this application's own tools.
// /   The Engine makes each with the session, never sweeps one at the root of a data location, & gives each a global of the
// /   same name holding its path. This application needs none from v4.4.9, because every operation that needs a folder is given one of its own
// /   by the workFolder.php shared module. Until then ScadTemp was here, which is where OpenSCAD wrote as it rendered a model.
$EngineSessionFolders = array();
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The pipelines this application accepts & the exact version each must report.
// / This is an allowlist. A folder under Resources/Pipelines that is not named here is never
// / read, never required & never enumerated, however it got there.
// / Every family this application converts is listed, & convertCore.php converts nothing on
// / its own. A family removed from this list becomes unavailable rather than falling back.
// / Comment one out only to test that.
// / Accepting a pipeline, or moving one to a new version, is one line here, & no Engine version moves for it.
// / The order is the order pipelines are enumerated & listed in.
$EngineAcceptedPipelines = array(
  'Stream' => 'v5.1.8',
  'Scad' => 'v5.2.1',
  'OCR' => 'v5.1.8',
  'Document' => 'v5.1.8',
  'Subtitle' => 'v5.1.8',
  'SVG' => 'v5.1.8',
  'Drawing' => 'v5.1.8',
  'Image' => 'v5.1.8',
  'Model' => 'v5.1.8',
  // / A second implementation of the Model family, from v4.4.8. Blender converts what nothing else does, & keeps animation between glb,
  // / gltf & fbx, & is asked before the Model pipeline for each pair it declares, but 22 it is asked after it for, from v4.4.9.
  'ModelBlender' => 'v5.1.8',
  'Video' => 'v5.1.8',
  'Ebook' => 'v5.1.8',
  'Audio' => 'v5.1.8',
  'Archive' => 'v5.1.8',
  // / Five conversion families, from v4.2.5. Data converts between structured data formats, LaTeX typesets a LaTeX document,
  // / Trace traces an image into vector outlines, Email converts an Outlook message & Markup converts between markup & document formats.
  'Data' => 'v5.1.7',
  'LaTeX' => 'v5.1.7',
  'Trace' => 'v5.1.8',
  'Email' => 'v5.1.7',
  'Markup' => 'v5.1.7',
  // / A sixth from v4.2.6. Graph draws a graph written in Graphviz's DOT language as a picture.
  'Graph' => 'v5.1.8',
  // / The second operation pipeline. It reads every file & changes none.
  'Identify' => 'v5.1.8',
  // / The third & fourth, from v4.1.6. The Archiver puts a selection of files into archives, & Scan scans the files a user asks it to.
  // / Each was code in convertCore.php until then.
  'Archiver' => 'v5.1.8',
  'Scan' => 'v5.1.8',
  // / The fifth, from v4.1.7. The Extractor puts every file an archive holds into the session beside it.
  'Extractor' => 'v5.1.8',
  // / The sixth & seventh, from v4.1.8. The Metadata pipeline makes a copy of a file without its metadata, & the PDF pipeline merges PDFs & splits them into pages.
  'Metadata' => 'v5.1.8',
  'PDF' => 'v5.1.8',
  // / The eighth, from v4.4.8. Preview draws a picture of each model with Blender, beside it.
  'Preview' => 'v5.1.8',
  // / Scanner pipelines. They declare no formats & are chosen by name.
  'ClamAV' => 'v4.3.1',
  // / The first pipeline of kind file. Operations that do not care what is in a file.
  'Files' => 'v5.1.7',
  'ScanCore' => 'v5.1.8');

// / The shared modules a pipeline may load & the exact version each must report.
// / libreOffice.php serves the Document & OCR pipelines alike, so neither of them owns it.
// / archiveExtraction.php serves the Archive & Extractor pipelines alike, from v4.1.7, for the same reason.
// / workFolder.php gives a conversion a folder of its own, & serves the Data, LaTeX & Trace pipelines alike, from v4.2.5, & the Model & ModelBlender
// / pipelines. From v4.4.9 it serves the Archive, Extractor, Identify, Metadata, OCR, PDF, Preview & Scad pipelines as well, & ScanCore from v4.5.1.
// / ffmpegDemuxers.php names the demuxers FFMPEG & FFprobe may read with, & serves the Video, Audio, Subtitle, Stream & Identify pipelines alike, from v4.3.0, & the Metadata pipeline from v4.3.1.
// / imageMagickDecoders.php names the decoder ImageMagick reads an image with, & serves the Image & OCR pipelines alike, from v4.3.0.
// / blender.php builds the command Blender runs & reads a scene, & serves the ModelBlender & Preview pipelines alike, from v4.4.8.
$EngineAcceptedSharedModules = array(
  'libreOffice.php' => 'v5.1.7',
  'archiveExtraction.php' => 'v5.1.7',
  'workFolder.php' => 'v5.1.7',
  'ffmpegDemuxers.php' => 'v5.1.7',
  'imageMagickDecoders.php' => 'v5.1.8',
  'blender.php' => 'v5.1.7');

// / The gate programs a pipeline may name & the exact version each must report, from v4.3.9.
// / A gate program judges what a file of one format holds before the pipeline that will read it opens it, & the Gate Core runs it.
// / Each is a file in Resources/Pipelines/Gates. A pipeline names the program for each of its inputs in its own $PipelineGates, & a
// / program not named here is never read, so the pipeline's input is refused rather than handed over unjudged.
// / The Model pipeline names all seven. The ModelBlender & Preview pipelines name five of them, from v4.4.8, 3ds.php among them. See
// / Documentation/ABOUT_THE_GATE.txt.
$EngineAcceptedGates = array(
  'obj.php' => 'v5.1.6',
  'gltf.php' => 'v5.1.6',
  'stl.php' => 'v5.1.6',
  'ply.php' => 'v5.1.6',
  'off.php' => 'v5.1.6',
  '3ds.php' => 'v5.1.6',
  'dae.php' => 'v5.1.6');

// / Where each of this application's own pins reads its version from.
// / php convertCore.php --build --pins --write writes every pin from the files named here,
// / so none of this application's pins is moved by hand. The kernel's & the Engine's are,
// / because the build runs inside both & cannot rewrite what loads it. A pattern may match
// / several files, such as one for each interface, & they must all declare the same
// / version. Paths are relative to the installation. The Engine knows where its own
// / components live, so they are not listed.
// / $RequiredSecretVersion has no entry, because no shipped file declares it. It is the
// / format of a file this application writes, & it is moved by hand when that format changes.
$EnginePinSources = array(
  'ConfigVersion' => 'Resources/Contract/config-template.php',
  'DependsVersion' => 'Resources/Contract/depends.php',
  'GuiVersion' => 'UI/*/uiVersionInfo.php',
  'LanguageVersion' => 'UI/*/Languages/*/languageStrings.php');

// / Every location this application keeps on disk, by the setting that holds it, & its role.
// / The role says what a location IS. The Engine decides what that means for its owner & its
// / mode, & this contract cannot ask for a mode, so a location can never be made writable by
// / the account root is protecting itself from. -fp & the Environment Manager apply them.
// /   code       The installation. root's, 0755 & 0644, read by the web server account.
// /   data-root  The data location itself. root's & 0755, & never walked.
// /   secret     The folder secrets are kept in. root's, the web server account's group &
// /              0750, & never walked.
// /   web        A folder the web server account writes. 0700 & never walked by root.
// /   served     A web folder the web server hands to browsers. The Engine writes the Apache
// /              rules that make every file in it an inert download, & proves they are in force.
// /              It must be inside HostedLocation & below it, or the Engine refuses it.
// /   root-only  root alone. 0700 & 0600.
// /   library    A folder root writes & the web server account reads, which no release replaces. 0755 & 0644.
// /   shared     A folder other software shares. Checked & never walked.
// / A location inside another keeps its own role, so DATA stays the web server account's
// / inside an installation that is root's. See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
// / The data location is owned by root, & a folder for each kind of file hangs off it with its own role.
// / Sessions & the web server account's cache are that account's, & root's log folder & the previous installation are root's.
// / The data location itself is never walked & only its own owner & mode are corrected, which is what the data-root role means.
// / HomeLoc is not listed, because the cache folder is the web server account's home.
// / WorkflowLoc is Workflows, where an administrator installs workflows with --workflow --install, & an update leaves them.
// / SecretLoc is Secrets, where this application keeps its install secret.
// / AccountLoc is Accounts, where the Engine keeps each account, sign in & code, & UserLoc is Users, where each signed in user's files are kept.
// / Both are the web server account's, because a request is what signs a user in & what writes their files, & neither is ever swept.
// / WorkflowStageLoc is Staged, from v4.2.2, where an administrator signed in to a page stages a workflow for root to install with --workflow --install-staged.
// / It is the web server account's, because a request is what stages one, & root only ever reads it.
// / Root writes it & the web server account's group reads it, & no other account can list the folder.
// / EventLoc is Events, from v4.3.1, where the Event Core keeps the record of what was done & found. It is root's alone, because
// / an event may name files from anywhere on this server, & -fp makes it whether or not this application keeps an event.
// / The data location is named by $DataRootLoc here, not $ConvertLoc. $ConvertLoc is narrowed to
// / the session area a request uses, so it is not the root on the command line where this is
// / applied. $DataRootLoc always holds the configured root. SessionLoc is the session area below
// / it, which is what $ConvertLoc narrows to.
$EngineManagedLocations = array(
  'ProprietaryLoc' => 'shared',
  'InstLoc' => 'code',
  'ConvertTemp' => 'served',
  'DataRootLoc' => 'data-root',
  'SecretLoc' => 'secret',
  'SessionLoc' => 'web',
  'CacheLoc' => 'web',
  'LogDir' => 'web',
  'ManagerSocketDir' => 'web',
  'WorkflowLoc' => 'library',
  'AccountLoc' => 'web',
  'UserLoc' => 'web',
  'WorkflowStageLoc' => 'web',
  'EngineDir' => 'root-only',
  'BackupLoc' => 'root-only',
  'EventLoc' => 'root-only');

// / The entries at the top of a release that make up the application, & nothing else.
// / -fp run from a tree that is not installed copies exactly these into the application folder
// / in the data location, & the hosted location loses only what is a copy of one of them.
// / Whatever else shares the folder a release was unpacked into is never taken along & never
// / removed. DATA is not one of them, because the web server serves it where it is.
// / .dockerignore is one from HRConvert2 v4.5.1, so a container's web root does not keep the one its image was built with.
// / See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
$EngineApplicationLayout = array('convertCore.php', 'index.html', 'README.md', 'LICENSE', '.dockerignore', 'Documentation', 'Resources', 'UI');

// / Paths inside an installation that no release of this application ships, by their path below it.
// / -fp takes each one away as root, without following anything in it, once it has given the rest of the installation to root.
// / So an installation an earlier release left one in is one root may run again.
// / Each must stay inside the installation, & one that names . or .. is refused.
// / Documentation/Build/ffmpeg-build is FFmpeg's whole build tree, links & files with more than one name included, which root refuses an installation for.
// / Resources/ScanCore is where ScanCore was until v4.3.8, when it moved into the ScanCore pipeline's folder.
// / See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
$EngineRetiredPaths = array('Documentation/Build/ffmpeg-build', 'Resources/ScanCore');

// / The folders of the application whose static files a browser fetches, & the types those are.
// / The hosted location holds a copy of each beside the loader, written by -fp as root. Nothing
// / of any other type is copied, so the loader is the only PHP left in the web root.
$EngineHostedAssetFolders = array('UI');
$EngineHostedAssetTypes = array('css', 'js', 'gif', 'png', 'jpg', 'jpeg', 'svg', 'ico', 'webp', 'woff', 'woff2', 'ttf', 'otf', 'html');

// / Apache configurations a dependency's package turns on as it installs, which this application
// / never uses. javascript-common arrives with the packages Calibre recommends & publishes
// / /usr/share/javascript as /javascript on every site the host serves. A dependency install that
// / turns one on turns it off again, & one an administrator turned on is left as it is.
$EngineUnwantedApacheConfs = array('javascript-common');

// / The settings in config.php that each shared name reads, & the values this application works
// / out from them as it starts. Operators keep the names they have always used, & the shared
// / layers ask for a value by a name that says nothing about this application.
// / HostedLocation is the folder the web server serves this application from, ServerURL is the
// / address of that folder, & DocumentRoot is the web server's document root. An application
// / that maps no hosted location serves nothing.
// / LiftNamespaceRestriction says whether -fp may lift the kernel's AppArmor restriction on unprivileged namespaces where this application's own profile cannot carry a sandbox.
// / An application that maps nothing permits it.
// / RequireResourceAwareness says whether a conversion the listener gives no answer for is
// / refused. An application that maps nothing lets it run.
// / StorageWarningPercentage is the free share of a disk, in percent, at which the listener warns
// / that a data location is filling, & StorageReserveMegabytes is the free space it keeps on every
// / disk holding one. An application that maps nothing is warned at 10% & keeps 1024 megabytes.
// / EnableWorkflows & the four workflow limits are the Workflow Core's, & an application that maps none has no workflows.
// / EnableWorkflowBuilder & EnableWorkflowImportExport are the Workflow Core's too, & an application that maps neither has no builder & no import or export.
// / SessionFolder is the folder a session's files are in, SessionContext is the name a worker is handed to continue it,
// / & WorkflowLibrary is the installed library.
// / EnableAuthentication & every setting after it are the Authentication Core's & the Email Core's. An application that maps
// / none has no accounts, & every visitor is anonymous. AccountLocation & UserLocation are where accounts & users' files are kept.
// / ApplicationTitle & ServerName are what an email calls this server, & ServerName is --Server URL-- as an administrator typed it.
// / AllowedExtensions is every extension an enabled subsystem reads or writes, which the Engine judges a fetched file by, as an upload is
// / judged. An application that maps nothing has a fetched file judged by its scanner & its pipelines alone.
// / DangerousFiles is every name & extension no file of a user's may have, from v4.5.0, & ModelInputFormats every model format config.php
// / lets a user hand over, which the Preview pipeline draws no other than. The functions that read them were this application's own until then.
$EngineSettingNames = array(
  'AllowedExtensions' => 'Allowed',
  'DangerousFiles' => 'DangerousFiles',
  'ModelInputFormats' => 'ModelInputArray',
  'FormatDetectionType' => 'SupportedFormatDetectionType',
  'WarnOnCapabilityMismatch' => 'WarnOnCapabilityMismatch',
  'DefaultScanner' => 'DefaultVirusScanner',
  'HostedLocation' => 'HostedLoc',
  'ServerURL' => 'FullURL',
  'DocumentRoot' => 'ServerRootDir',
  'MaintainProtectionFile' => 'MaintainHTAccess',
  'LiftNamespaceRestriction' => 'AllowUnprivilegedNamespaces',
  'RequireResourceAwareness' => 'RequireResourceAwareness',
  'StorageWarningPercentage' => 'LowStorageWarning',
  'StorageReserveMegabytes' => 'StorageReserve',
  'EnableWorkflows' => 'EnableWorkflows',
  'EnableWorkflowBuilder' => 'EnableWorkflowBuilder',
  'EnableWorkflowImportExport' => 'EnableWorkflowImportExport',
  'MaxWorkflowSteps' => 'MaxWorkflowSteps',
  'MaxWorkflowFiles' => 'MaxWorkflowFiles',
  'MaxWorkflowRuntime' => 'MaxWorkflowRuntime',
  'MaxConcurrentWorkflows' => 'MaxConcurrentWorkflows',
  'SessionFolder' => 'ConvertDir',
  'SessionContext' => 'SesHash3',
  'WorkflowLibrary' => 'WorkflowLoc',
  'WorkflowStaging' => 'WorkflowStageLoc',
  'EnableAuthentication' => 'EnableAuthentication',
  'AllowAnonymousVisitors' => 'AllowAnonymousVisitors',
  'AllowRegistration' => 'AllowRegistration',
  'RequireEmailConfirmation' => 'RequireEmailConfirmation',
  'UserStorageQuota' => 'UserStorageQuota',
  'SignInKeyLifetime' => 'SignInKeyLifetime',
  'SignInExchangeInterval' => 'SignInExchangeInterval',
  'SignInUploadPassWindow' => 'SignInUploadPassWindow',
  'SignInMaximumLifetime' => 'SignInMaximumLifetime',
  'MinimumPasswordLength' => 'MinimumPasswordLength',
  'SignInAttemptLimit' => 'SignInAttemptLimit',
  'SignInAttemptWindow' => 'SignInAttemptWindow',
  'UnconfirmedAccountLifetime' => 'UnconfirmedAccountLifetime',
  'RecoveryCodeLifetime' => 'RecoveryCodeLifetime',
  'EmailSender' => 'EmailSender',
  'EmailConfirmationSubject' => 'EmailConfirmationSubject',
  'EmailConfirmationBody' => 'EmailConfirmationBody',
  'EmailRecoverySubject' => 'EmailRecoverySubject',
  'EmailRecoveryBody' => 'EmailRecoveryBody',
  'AccountLocation' => 'AccountLoc',
  'UserLocation' => 'UserLoc',
  'ApplicationTitle' => 'ApplicationTitle',
  'ServerName' => 'URL',
  // / The scanner pipelines read these by name from v4.3.1. Each makes a folder of its own in the temporary folder for every scan, ScanCore from v4.5.1, & takes it away after.
  'ScannerScratchFolder' => 'ConvertTempDir',
  'ScanCoreMemoryLimit' => 'ScanCoreMemoryLimit',
  'ScanCoreChunkSize' => 'ScanCoreChunkSize',
  'ScanCoreVerbose' => 'ScanCoreVerbose',
  'ScanCoreDebug' => 'ScanCoreDebug');
// / -----------------------------------------------------------------------------------
?>
