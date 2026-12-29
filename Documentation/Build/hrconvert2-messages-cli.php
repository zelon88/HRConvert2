<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 12/21/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / The HRProprietary Engine provides a coherent application environment. It is bundled with
// / an application rather than installed beside one.
// /
// / File Information ...
// / v5.1.8.
// / hrconvert2-messages-cli.php is the name engine-messages-cli.php had until v5.1.7, kept so a command written with it still runs.
// / It runs engine-messages-cli.php with the same arguments, & exits as it does. It is taken away once every application runs the new name.
// / Purple_Team ASP-0005 gave the Engine's shared tools names of the Engine's own.
// / It is a PHP build tool, so it is gated three ways, as the tool it runs is. See --About Where They Live-- in Documentation/ABOUT_QUALITY_CONTROL.txt.
// / -----------------------------------------------------------------------------------

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

// / A request carries a method, a host, a gateway, a server name or a remote address, & a tool run from a terminal carries none of them.
foreach (array('REQUEST_METHOD', 'HTTP_HOST', 'GATEWAY_INTERFACE', 'SERVER_NAME', 'REMOTE_ADDR') as $requestVariable) if (getenv($requestVariable) !== FALSE or isset($_SERVER[$requestVariable])) die();

// / Root is dropped where it was given, the group before the user, because this only reads. SUDO_UID names whoever ran sudo.
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
  $landingGroup = (getenv('SUDO_GID') !== FALSE && ctype_digit((string)getenv('SUDO_GID'))) ? (int)getenv('SUDO_GID') : 65534;
  $landingUser = (getenv('SUDO_UID') !== FALSE && ctype_digit((string)getenv('SUDO_UID'))) ? (int)getenv('SUDO_UID') : 65534;
  if (!posix_setgid($landingGroup) or !posix_setuid($landingUser)) { fwrite(STDERR, "Root could not be dropped, & nothing was read.\n"); exit(2); }
  print('Running as user '.posix_geteuid().' & group '.posix_getegid().", because root is not needed to read.\n"); }

// / The tool is found from the folder this is run in, the root of the application, as every build tool finds what it reads.
$messagesTool = 'Documentation/Build/engine-messages-cli.php';
if (!is_file($messagesTool)) { fwrite(STDERR, 'Run this from the root of an application, beside Resources & '.$messagesTool.".\n"); exit(2); }
passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg($messagesTool).' '.implode(' ', array_map('escapeshellarg', array_slice($argv, 1))), $commandStatus);
exit((int)$commandStatus);
