<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 12/31/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / This application is designed to provide a web-interface for converting file formats
// / on a server for users of any web browser without authentication.
// /
// / File Information ...
// / v4.5.1.
// / This file reads every language pack of this tree & holds each to what a pack may be: text, & nothing that runs. Purple_Team NCR-0099.
// /
// / A PACK IS A PHP FILE THE APPLICATION LOADS, & a translation often comes from somebody else. So a pack is read here as text, & is never loaded.
// / In double quotes a string can run code, & so can a name that is called, whatever it is called by. So a pack may hold text in single quotes, the few
// / statements each pack begins with & the few variables the application gives it, & nothing else at all. What is not on the lists below fails.
// /
// / Part 1  What reads a pack is asked about made up ones first, each of which could run something, & must refuse every one. Then each pack of the tree holds
// /         nothing but that, each string is text, & no text holds markup but the links a pack has.
// / Part 2  Each pack has every string the English one has & no other, each once, & keeps what the page fills in, such as {count}.
// / Part 3  The German packs, in both interfaces, say what issue 191 of the public repository corrected, which zwoemti reported, word for word.
// / Part 4  Run where --before names the root of an earlier tree. Every string the German packs had there is still here, & nothing else of them was changed but
// /         what Part 3 names, the version they say & the strings that are new.
// /
// / Run it from the root of the tree to be read, beside its convertCore.php. A tree from before v4.5.1 fails Part 3.
// /   php Documentation/Build/hrconvert2-test-languages-cli.php [--before=TREE]
// /
// / It exits zero when every check passed, one when any did not & two when it could not start. It writes no file & runs nothing of any tree.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A build tool may only run from the command line, & never on behalf of a web request.
// / Documentation/Build sits inside the web root, so a php file here is EXECUTED by the web server rather than served as text.
if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
// / PHP_SAPI says which interface php was built to speak & not who started it, so the environment is asked as well.
if (isset($_SERVER['REQUEST_METHOD']) or isset($_SERVER['HTTP_HOST']) or isset($_SERVER['GATEWAY_INTERFACE'])
  or isset($_SERVER['SERVER_SOFTWARE']) or isset($_SERVER['REMOTE_ADDR']) or getenv('APACHE_RUN_USER') !== FALSE) {
  if (!headers_sent()) http_response_code(404);
  die(); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Root is dropped if it was given, the group before the user, because this test has no use for it.
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
  $targetUid = (int)(getenv('SUDO_UID') !== FALSE ? getenv('SUDO_UID') : 65534);
  $targetGid = (int)(getenv('SUDO_GID') !== FALSE ? getenv('SUDO_GID') : 65534);
  posix_setgid($targetGid > 0 ? $targetGid : 65534);
  posix_setuid($targetUid > 0 ? $targetUid : 65534);
  print('This test does not need root & dropped to uid '.posix_geteuid().'.'.PHP_EOL); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / What is asked for, & how a check is counted.
$earlierTree = '';
foreach (array_slice($argv, 1) as $argument) {
  if (strpos($argument, '--before=') === 0) $earlierTree = rtrim(substr($argument, 9), '/');
  else { fwrite(STDERR, 'php Documentation/Build/hrconvert2-test-languages-cli.php [--before=TREE], from the root of an HRConvert2 tree.'.PHP_EOL); exit(2); } }
if (!is_file('convertCore.php') or !is_dir('UI/Default/Languages')) { fwrite(STDERR, 'Run this from the root of an HRConvert2 tree.'.PHP_EOL); exit(2); }
if ($earlierTree !== '' && !is_dir($earlierTree.'/UI/Default/Languages')) { fwrite(STDERR, $earlierTree.' is not the root of an HRConvert2 tree this account can read.'.PHP_EOL); exit(2); }
$checks = $failures = 0;
function check($label, $passed, $detail = '') { global $checks, $failures; $checks++; if ($passed !== TRUE) { $failures++; print('FAIL  '.$label.($detail === '' ? '' : '  ['.substr($detail, 0, 1200).']').PHP_EOL); } }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / What a pack may hold. The variables are the ones a pack sets for the page & the ones the application gives it, & a string may be joined with the last seven alone.
$givenVariables = array('$ApplicationName', '$SupportedFormatCount', '$FileCount', '$FCPlural1', '$FCPlural2', '$TOSURL', '$PPURL');
$packVariables = array_merge($givenVariables, array('$LanguageStringsLoaded', '$LanguageVersion', '$GUIDirection', '$GUIAlignment', '$SelectArrowSide', '$CoreError', '$CoreLoaded', '$Font', '$ShowFinePrint', '$ApplicationTitle'));
$packWords = array('TRUE', 'FALSE', 'ltrim', 'is_numeric');
$packTokens = array(T_VARIABLE, T_STRING, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_IF, T_ISSET, T_EXIT, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_IS_EQUAL, T_IS_GREATER_OR_EQUAL, T_IS_SMALLER_OR_EQUAL, T_LOGICAL_OR, T_BOOLEAN_AND);
$packSigns = array('=', ';', '(', ')', ',', '?', ':', '!', '{', '}', '.', '%', '<', '>');
// / A string the page shows has one of these names.
$stringName = '/^\$Gui(Header|Selector|1|2|Functions|Footer|Auth)Text[0-9]+$/';
// / The links a text may hold, once what the application gives is put as {$Name}. The third is what nine languages have in the place of the first two.
$links = array('<a href=\'https://github.com/zelon88/HRConvert2\'>', '<a href=\'https://github.com/zelon88\'>', '<a href=\'https://github.com\'>', '<a href=\'{$TOSURL}\' target=\'_blank\' rel=\'noopener noreferrer\'>', '<a href=\'{$PPURL}\' target=\'_blank\' rel=\'noopener noreferrer\'>', '</a>');
// / A function to read a pack as text. Accepts what the file holds. Returns its strings by their names, its other statements & what it may not hold, each with its
// / line, in that order. A string's value has what the application gives it as {$Name}, in the place where it is joined in.
function readPack($packText) {
  global $givenVariables, $packVariables, $packWords, $packTokens, $packSigns, $stringName;
  $strings = $others = $refused = $statement = array();
  $lineNow = 1;
  if (strncmp($packText, "<?php\n", 6) !== 0 or preg_match('//u', $packText) !== 1) $refused[] = 'line 1: it does not begin as a PHP file of UTF-8 text without a mark before it';
  $tokens = array_values(array_filter(token_get_all($packText), function ($token) { return !is_array($token) or !in_array($token[0], array(T_OPEN_TAG, T_WHITESPACE, T_COMMENT), TRUE); }));
  foreach ($tokens as $index => $token) {
    $text = is_array($token) ? $token[1] : $token;
    if (is_array($token)) $lineNow = $token[2];
    $next = isset($tokens[$index + 1]) ? (is_array($tokens[$index + 1]) ? $tokens[$index + 1][1] : $tokens[$index + 1]) : '';
    $isAllowed = is_array($token) ? in_array($token[0], $packTokens, TRUE) : in_array($token, $packSigns, TRUE);
    if (is_array($token) && $token[0] === T_VARIABLE) $isAllowed = (in_array($text, $packVariables, TRUE) or preg_match($stringName, $text) === 1);
    if (is_array($token) && $token[0] === T_STRING) $isAllowed = in_array($text, $packWords, TRUE);
    if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) $isAllowed = ($text[0] === '\'');
    // / Whatever a bracket opens after is called, & a variable, a string & another bracket can each name what that is.
    if ($next === '(' && ($text === ')' or $text === '}' or (is_array($token) && (in_array($token[0], array(T_VARIABLE, T_CONSTANT_ENCAPSED_STRING), TRUE) or in_array($text, array('TRUE', 'FALSE'), TRUE))))) $isAllowed = FALSE;
    if (!$isAllowed) $refused[] = 'line '.$lineNow.': '.substr($text, 0, 60).(($next === '(') ? '(' : '');
    if (!in_array($text, array(';', '{', '}'), TRUE) or is_array($token)) { $statement[] = $token; continue; }
    // / A statement has ended. One that gives a string its text is that & nothing else.
    if (count($statement) > 2 && is_array($statement[0]) && preg_match($stringName, $statement[0][1]) === 1 && $statement[1] === '=') {
      $value = '';
      foreach (array_slice($statement, 2) as $part => $piece) {
        if ($part % 2 === 1 && $piece === '.') continue;
        if ($part % 2 === 0 && is_array($piece) && $piece[0] === T_CONSTANT_ENCAPSED_STRING && $piece[1][0] === '\'') $value .= str_replace(array('\\\'', '\\\\'), array('\'', '\\'), substr($piece[1], 1, -1));
        else if ($part % 2 === 0 && is_array($piece) && in_array($piece[1], $givenVariables, TRUE)) $value .= '{'.$piece[1].'}';
        else $refused[] = 'line '.$lineNow.': '.$statement[0][1].' is given more than text'; }
      if (isset($strings[$statement[0][1]])) $refused[] = 'line '.$lineNow.': '.$statement[0][1].' is given a text twice';
      $strings[$statement[0][1]] = $value; }
    else if ($statement !== array()) $others[] = implode(' ', array_map(function ($piece) { return is_array($piece) ? $piece[1] : $piece; }, $statement));
    $statement = array(); }
  if ($statement !== array()) $refused[] = 'line '.$lineNow.': its last statement does not end';
  return array($strings, $others, $refused); }
// / Names what the page fills in of a text, in the order of their names.
function filledIn($text) { preg_match_all('/\{[a-z]+\}/', $text, $found); sort($found[0]); return $found[0]; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Parts 1 & 2. Made up packs, & then every pack of every interface. Each made up one but the first could run something, or hides that a string is not what it seems.
$plainPack = "<?php\n// / A pack.\n\$LanguageVersion = 'v1.0.0';\n\$LanguageVersion = ltrim(\$LanguageVersion, 'vV');\nif (!isset(\$CoreLoaded)) die(\$CoreError);\nif (\$FileCount >= 2) \$FCPlural1 = 's';\n\$Gui1Text1 = 'It\\'s '.\$ApplicationName.', a \\\\ & text.';\n";
$hidden = array('a string in double quotes' => '$Gui2Text6 = "Share";', 'a variable in double quotes' => '$Gui2Text6 = "Share {$FileCount}";', 'a call in double quotes' => '$Gui2Text6 = "Share {${phpversion()}}";', 'a call joined to a text' => '$Gui2Text6 = \'Share\'.phpversion();', 'a text that is called' => '$Gui2Text6 = \'phpversion\'();',
  'a variable that is called' => '$Gui2Text6 = $FileCount();', 'what a bracket gives, called' => '$Gui2Text6 = (\'phpversion\')();', 'a command' => '$Gui2Text6 = `date`;', 'a text over several lines' => "\$Gui2Text6 = <<<WORDS\nShare\nWORDS;", 'a constant' => '$Gui2Text6 = \'Share\'.PHP_VERSION;', 'a variable it is not given' => '$Gui2Text6 = \'Share\'.$GLOBALS[\'x\'];',
  'one of its own variables' => '$Gui2Text6 = \'Share\'.$Font;', 'a variable named by another' => '$$FileCount = \'Share\';', 'another file' => 'include \'x\';', 'code in a text' => 'eval(\'x\');', 'a function' => 'function share() { return \'Share\'; }', 'an object' => '$Gui2Text6 = new Share;', 'something printed' => 'print(\'Share\');',
  'a choice' => '$Gui2Text6 = ($FileCount === 1) ? \'Share\' : \'Shares\';', 'a string given twice' => '$Gui1Text1 = \'Share\';', 'text outside the code' => '?>Share', 'a statement that does not end' => '$Gui2Text6 = \'Share\'');
$wasRefused = array_map(function ($line) use ($plainPack) { return readPack($plainPack.$line."\n")[2] !== array(); }, $hidden);
check('1.1 each of '.count($hidden).' ways a pack could run something is refused, & a plain one is not', readPack($plainPack) === array(array('$Gui1Text1' => 'It\'s {$ApplicationName}, a \\ & text.'), readPack($plainPack)[1], array()) && !in_array(FALSE, $wasRefused, TRUE), 'Not refused: '.implode(', ', array_keys($wasRefused, FALSE, TRUE)).'. Of a plain one: '.json_encode(readPack($plainPack)));
$packPaths = (array)glob('UI/*/Languages/*/languageStrings.php');
$packs = $notText = $withMarkup = $lacking = $notFilled = array();
foreach ($packPaths as $packPath) {
  $packText = @file_get_contents($packPath);
  if (!is_string($packText)) { fwrite(STDERR, $packPath.' could not be read by this account, so no pack was judged.'.PHP_EOL); exit(2); }
  $packs[$packPath] = readPack($packText);
  foreach ($packs[$packPath][2] as $fault) $notText[] = $packPath.' '.$fault;
  foreach ($packs[$packPath][0] as $name => $text) if (strpbrk(str_replace($links, '', $text), '<>`') !== FALSE) $withMarkup[] = $packPath.' '.$name; }
foreach ($packs as $packPath => list ($strings)) {
  $english = $packs[dirname(dirname($packPath)).'/en/languageStrings.php'][0] ?? array();
  foreach (array_keys(array_diff_key($english, $strings)) as $name) $lacking[] = $packPath.' has no '.$name;
  foreach (array_keys(array_diff_key($strings, $english)) as $name) $lacking[] = $packPath.' has '.$name.', & English has none';
  if (count($english) === 0) $lacking[] = $packPath.' has no English pack beside it';
  foreach (array_intersect_key($strings, $english) as $name => $text) if (filledIn($text) !== filledIn($english[$name])) $notFilled[] = $packPath.' '.$name; }
check('1.2 every pack holds text in single quotes & what each pack begins with, & nothing that could run', count($packs) > 0 && $notText === array(), count($notText).' of it: '.implode(' | ', array_slice($notText, 0, 8)));
check('1.3 no text holds markup but the links a pack has', $withMarkup === array(), implode(' | ', array_slice($withMarkup, 0, 12)));
check('2.1 every pack has each string the English one has, & no other', $lacking === array(), count($lacking).' not: '.implode(' | ', array_slice($lacking, 0, 8)));
check('2.2 & each keeps what the page fills in', $notFilled === array(), implode(' | ', array_slice($notFilled, 0, 12)));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 3. The words of issue 191, each by the string it is. What the application gives the first page's sentence is put as {$Name}.
$correctedWords = array(
  'GuiHeaderText1' => 'Dateien hier ablegen oder klicken, um sie hochzuladen.', 'Gui1Text3' => 'Mehr Infos ...', 'Gui1Text4' => 'Weniger Infos ...',
  'Gui1Text6' => 'Derzeit unterstützt {$ApplicationName} {$SupportedFormatCount} verschiedene Dateiformate, einschließlich Dokumente, Tabellenkalkulationen, Bilder, Medien, 3D-Modelle, CAD-Zeichnungen, Vektordateien, Archive, Disk-Images und mehr.',
  'Gui1Text7' => 'Unterstützte Formate anzeigen ...', 'Gui1Text8' => 'Unterstützte Formate ausblenden ...', 'Gui1Text11' => 'Die Bitrate ist einstellbar.', 'Gui1Text25' => 'Texterkennung (OCR)',
  'Gui1Text26' => 'Die Texterkennung (OCR) unterstützt die folgenden Eingabeformate ...', 'Gui1Text27' => 'Die Texterkennung (OCR) unterstützt die folgenden Ausgabeformate ...', 'Gui1Text29' => 'Weiter ...',
  'Gui1Text36' => 'Neu anfangen', 'Gui2Text6' => 'Teilen', 'Gui2Text7' => 'Optionen zum Teilen schließen', 'Gui2Text8' => 'Virenscan', 'Gui2Text9' => 'Virenscan-Optionen schließen', 'Gui2Text10' => 'Archivieren',
  'Gui2Text12' => 'Texterkennung (OCR)', 'Gui2Text13' => 'Optionen der Texterkennung schließen', 'Gui2Text15' => 'Konvertierungsoptionen schließen', 'Gui2Text16' => 'Diese Datei archivieren',
  'Gui2Text17' => 'Dateinamen angeben: ', 'Gui2Text23' => 'Diese Datei teilen', 'Gui2Text24' => 'Link-Status: ', 'Gui2Text25' => 'Noch nicht vorhanden', 'Gui2Text26' => 'Erstellt',
  'Gui2Text32' => 'Link erstellen und in die Zwischenablage kopieren', 'Gui2Text33' => 'Link erstellen', 'Gui2Text34' => 'Diese Datei auf Viren prüfen', 'Gui2Text35' => 'Datei mit ScanCore scannen',
  'Gui2Text36' => 'Datei mit ClamAV scannen', 'Gui2Text37' => 'Datei mit ScanCore & ClamAV scannen', 'Gui2Text38' => 'Text in dieser Datei erkennen (OCR)', 'Gui2Text41' => 'Erweitert',
  'Gui2Text42' => 'Dieses Archiv konvertieren', 'Gui2Text43' => 'Dieses Dokument konvertieren', 'Gui2Text44' => 'Diese Tabelle konvertieren', 'Gui2Text45' => 'Diese Audiodatei konvertieren',
  'Gui2Text46' => 'Dieses Video konvertieren', 'Gui2Text47' => 'Diesen Stream konvertieren', 'Gui2Text48' => 'Dieses Modell konvertieren', 'Gui2Text49' => 'Diese technische Zeichnung oder Vektordatei konvertieren',
  'Gui2Text50' => 'Dieses Bild konvertieren', 'Gui2Text51' => 'Datei archivieren', 'Gui2Text52' => 'In Dokument umwandeln', 'Gui2Text53' => 'Dateien archivieren', 'Gui2Text54' => 'Dokument konvertieren',
  'Gui2Text55' => 'Tabelle konvertieren', 'Gui2Text56' => 'Präsentation konvertieren', 'Gui2Text57' => 'Audio konvertieren', 'Gui2Text58' => 'Video konvertieren', 'Gui2Text59' => 'Stream konvertieren',
  'Gui2Text60' => 'Modell konvertieren', 'Gui2Text61' => 'Zeichnung konvertieren', 'Gui2Text62' => 'Bild konvertieren', 'Gui2Text64' => 'Breite und Höhe: ', 'Gui2Text68' => 'Löschoptionen schließen',
  'Gui2Text69' => 'Diese Datei löschen', 'Gui2Text70' => 'Löschen bestätigen', 'Gui2Text73' => 'Dateilink in die Zwischenablage kopiert!', 'Gui2Text74' => 'Vorgang fehlgeschlagen!',
  'Gui2Text75' => 'Diese Untertitel konvertieren', 'Gui2Text76' => 'Untertitel konvertieren', 'Gui2Text77' => 'Diese Präsentation konvertieren', 'Gui2Text78' => 'XPS-Datei konvertieren',
  'Gui2Text79' => 'Dieses OpenSCAD-Modell rendern', 'Gui2Text80' => 'Modell rendern', 'Gui2Text87' => 'Identifizierungsoptionen schließen', 'Gui2Text88' => 'Diese Datei identifizieren',
  'Gui2Text94' => 'Endung passt zum Inhalt: ', 'Gui2Text104' => 'Sortieren nach: ', 'Gui2Text110' => 'Alle auswählen', 'Gui2Text111' => 'Keine auswählen', 'Gui2Text112' => 'Nach Typ auswählen',
  'Gui2Text131' => 'Nach Name auswählen: ', 'Gui2Text163' => 'Pipeline auswählen...', 'Gui2Text164' => 'Dateien auswählen...', 'Gui2Text193' => 'Entpackoptionen schließen', 'Gui2Text194' => 'Dieses Archiv entpacken',
  'Gui2Text196' => 'Dateien entpacken', 'Gui2Text199' => 'Löschen und ausführen', 'Gui2Text202' => 'Umbenennungsoptionen schließen', 'Gui2Text203' => 'Diese Datei umbenennen',
  'Gui2Text205' => 'Verwenden Sie {name} für den bisherigen Namen, {n} für die Position unter den ausgewählten Dateien und {date} für das heutige Datum. Die Dateiendung bleibt erhalten.', 'Gui2Text206' => 'Metadaten entfernen',
  'Gui2Text207' => 'Metadatenoptionen schließen', 'Gui2Text208' => 'Metadaten aus dieser Datei entfernen', 'Gui2Text210' => 'PDFs zusammenführen', 'Gui2Text211' => 'PDF aufteilen',
  'Gui2Text212' => 'Zusammenführen oder aufteilen', 'Gui2Text213' => 'Optionen zum Zusammenführen und Aufteilen schließen', 'Gui2Text214' => 'Die ausgewählten PDFs zu einer zusammenführen',
  'Gui2Text217' => 'Aus jeder Seite eine PDF erstellen', 'Gui2Text241' => 'Diese Datendatei konvertieren', 'Gui2Text242' => 'Datendatei konvertieren', 'Gui2Text243' => 'Dieses LaTeX-Dokument konvertieren',
  'Gui2Text244' => 'Dieses Bild als Vektorzeichnung nachzeichnen', 'Gui2Text245' => 'Bild nachzeichnen', 'Gui2Text246' => 'Diese E-Mail konvertieren', 'Gui2Text247' => 'E-Mail konvertieren',
  'Gui2Text248' => 'Dieses Markup-Dokument konvertieren', 'Gui2Text253' => 'Diesen Graphen konvertieren', 'Gui2Text254' => 'Graph konvertieren', 'Gui2Text257' => 'Vorschauoptionen schließen',
  'Gui2Text258' => 'Ein Bild dieses Modells zeichnen');
$germanPacks = array('UI/Default/Languages/de/languageStrings.php', 'UI/Original/Languages/de/languageStrings.php');
$notCorrected = array();
foreach ($germanPacks as $packPath) foreach ($correctedWords as $name => $text) if (($packs[$packPath][0]['$'.$name] ?? NULL) !== $text) $notCorrected[] = $packPath.' '.$name.' says '.json_encode($packs[$packPath][0]['$'.$name] ?? NULL, JSON_UNESCAPED_UNICODE);
check('3.1 each of the '.count($correctedWords).' German strings issue 191 corrected reads as it gives it, in both interfaces', $notCorrected === array(), count($notCorrected).' do not: '.implode(' | ', array_slice($notCorrected, 0, 8)));
check('3.2 & both interfaces\' German packs are alike', is_file($germanPacks[0]) && file_get_contents($germanPacks[0]) === @file_get_contents($germanPacks[1]));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 4. Against an earlier tree, which is read as this one is.
if ($earlierTree !== '') foreach ($germanPacks as $packPath) {
  list ($stringsBefore, $othersBefore) = readPack((string)@file_get_contents($earlierTree.'/'.$packPath));
  list ($strings, $others) = $packs[$packPath];
  $gone = array_keys(array_diff_key($stringsBefore, $strings));
  $changed = array_keys(array_filter($stringsBefore, function ($text, $name) use ($strings) { return isset($strings[$name]) && $strings[$name] !== $text; }, ARRAY_FILTER_USE_BOTH));
  $wanted = array_map(function ($name) { return '$'.$name; }, array_keys($correctedWords));
  check('4.1 every string '.$packPath.' had is still there', count($stringsBefore) > 0 && $gone === array(), count($stringsBefore).' before, & gone: '.implode(', ', $gone));
  check('4.2 & the text of those issue 191 corrected is all that changed of them', array_diff($changed, $wanted) === array() && array_diff($wanted, $changed) === array(), 'Changed besides: '.implode(', ', array_diff($changed, $wanted)).'. Not changed: '.implode(', ', array_diff($wanted, $changed)));
  check('4.3 & the rest of the pack is as it was, but for its version', preg_replace('/^\$LanguageVersion = \'.*$/', '$LanguageVersion', $others) === preg_replace('/^\$LanguageVersion = \'.*$/', '$LanguageVersion', $othersBefore), implode(' | ', array_diff($others, $othersBefore)).' & before: '.implode(' | ', array_diff($othersBefore, $others))); }
print('hrconvert2-test-languages: '.count($packs).' language packs read, as text. '.$checks.' checks, '.($checks - $failures).' passed, '.$failures.' failed.'.PHP_EOL);
exit($failures === 0 ? 0 : 1);
// / -----------------------------------------------------------------------------------
