<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. What the suites that ask every pipeline for something share: a stand-in for each tool, the files a session holds, one request for each
// kind of thing a tool is run for, & the settings an installation is given. It is no suite, checks nothing & runs nothing by itself.
//
// test_tool_folders-cli.php runs each stand-in in the sandbox the Engine builds, & test_no_sandbox-cli.php asks for the same where none can be built. A suite requires this file
// once it has called requireContainment(), from the root of the application under test. See Documentation/Build/Tests/README.txt.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

// Its functions put programs in /usr/local & write an installation's configuration, so it is read only where a suite is, inside contained-install.sh.
if (!function_exists('requireContainment')) { fwrite(STDERR, 'This is no suite. A suite requires it after Documentation/Build/Tests/testlib-cli.php. Nothing was run.'.PHP_EOL); exit(64); }
requireContainment();


// The tools a pipeline runs, as the application finds each by its name. ScanCore is the application's own, & is no program on the path.
function standInTools() {
  return array('ffmpeg', 'ffprobe', 'soffice', 'xpstopdf', 'pdftotext', 'pdfinfo', 'pdfunite', 'pdfseparate', 'magick', 'gs', 'inkscape', 'resvg', 'dia', 'potrace', 'openscad', 'assimp', 'python3.14', 'blender', 'tesseract', 'mkisofs',
    'isohybrid', 'file', 'mat2', 'ebook-convert', 'dasel', 'yq', 'xelatex', 'pandoc', 'perl', 'msgconvert', 'dot', '7z', 'zip', 'rar', 'tar', 'clamscan'); }

// The program that stands in each tool's place. It is handed two pieces of PHP: what is TRUE where it is asked for its version rather than its work, & what it does where it is asked
// for its work. It has its own name in $tool & what it was handed in $given. Asked for its version it answers with a version of every tool a manifest names.
function standInProgram($versionIsAsked, $itsWork) {
  $versionAnswer = <<<'ANSWER'
  if ($given === array('listext')) print("*.obj;*.fbx;*.gltf;*.glb;*.vrm\n");
  else foreach (array('10.05', '3.11.0', 'pandoc 3.10', '7-Zip 26.02', 'Zip 3.0', 'RAR 7.0', 'tar (GNU tar) 1.35', 'ffmpeg version 7.1', 'ffprobe version 7.1', 'LibreOffice 24.8', 'pdftotext version 24.02', 'pdfinfo version 24.02',
    'pdfunite version 24.02', 'pdfseparate version 24.02', 'Version: ImageMagick 7.1.2', 'Inkscape 1.3', 'Dia version 0.97', 'potrace 1.16', 'OpenSCAD version 2021.01', 'Version 6.0.6', 'Python 3.14.0', 'pip 24.0', 'trimesh 5.2.4', 'Blender 4.0.2', 'numpy 1.26',
    'python 3.12.3', 'tesseract 5.3', 'mkisofs 2.01', 'file-5.45', 'mat2 0.13', 'calibre 9.13', 'yq (https://github.com/mikefarah/yq/) version v4.50.1', 'TeX Live 2023', 'graphviz version 2.43', 'Email::Outlook::Message 0.921', 'ClamAV 1.0', 'ScanCore v2.0') as $line) print($line."\n");
ANSWER;
  return '#!'.PHP_BINARY."\n<?php\n\$tool = basename(\$argv[0]);\n\$given = array_slice(\$argv, 1);\nif (".$versionIsAsked.") {\n".$versionAnswer."\n  exit(0); }\n".$itsWork; }

// What each stand-in writes, for $itsWork above to begin with. It leaves $writes, each file its command tells it to write & what that is to hold, & $prints, what it is to print.
function standInWrites() {
  return <<<'WRITES'
// Where its command tells it to write, & what it writes there. A tool told nothing writes nothing.
$after = function ($flag) use ($given) { $at = array_search($flag, $given, TRUE); return ($at === FALSE) ? '' : (string)$given[$at + 1]; };
$last = (string)end($given);
$count = count($given);
$writes = array();
$prints = '';
$made = 'MADE BY '.$tool;
if (in_array($tool, array('pandoc', 'dot', 'potrace', 'openscad', 'mkisofs', 'curl'), TRUE)) $writes[$after('-o')] = $made;
else if ($tool === 'soffice') $writes['./'.pathinfo($last, PATHINFO_FILENAME).'.'.explode(':', $after('--convert-to'))[0]] = $made;
else if ($tool === 'tesseract') $writes[$given[1].'.txt'] = $made;
else if ($tool === 'magick') {
  if ($given[0] === 'identify') $prints = "PNG|1|1|sRGB|8\n";
  else $writes[preg_replace('/^[A-Za-z0-9-]+:(?=\/)/', '', $last)] = $made;
  foreach ($given as $argument) if (preg_match('/^(pages[0-9a-f]{16}) %n/', $argument, $marker) === 1) $prints = $marker[1]." 2\n"; }
else if ($tool === 'assimp' or $tool === 'blender' or $tool === 'python3.14') {
  $target = ($tool === 'assimp') ? $given[2] : (($tool === 'blender') ? $given[array_search('--', $given, TRUE) + 2] : $last);
  $writes[$target] = $made;
  if (substr($target, -5) === '.gltf') {
    $writes[$target] = json_encode(array('asset' => array('version' => '2.0', 'generator' => $made), 'buffers' => array(array('uri' => basename($target, '.gltf').'.bin', 'byteLength' => 4))));
    $writes[substr($target, 0, -5).'.bin'] = $made; } }
else if ($tool === 'msgconvert') $writes[$after('--outfile').$after('--mbox')] = $made;
else if ($tool === 'inkscape') foreach ($given as $argument) { if (strpos($argument, '--export-filename=') === 0) $writes[substr($argument, 18)] = $made; }
else if ($tool === 'dia') {
  $writes[$last] = $made;
  // A shape names the icon that is drawn beside it.
  if (substr($last, -6) === '.shape') {
    $writes[$last] = '<shape><name>'.$made.'</name><icon>'.basename($last, '.shape').'.png</icon></shape>';
    $writes[substr($last, 0, -6).'.png'] = $made; } }
else if ($tool === 'mat2') $writes[preg_replace('/(\.[^.\/]+)$/', '.cleaned$1', $last)] = $made;
else if ($tool === 'xelatex') {
  $pass = is_file('document.aux') ? 2 : 1;
  $writes = array('document.pdf' => $made.', pass '.$pass, 'document.aux' => 'aux', 'document.toc' => 'toc', 'document.log' => 'This is a stand-in.'); }
else if ($tool === 'pdfseparate') $writes = array(str_replace('%d', '1', $last) => $made.' 1', str_replace('%d', '2', $last) => $made.' 2');
else if ($tool === 'isohybrid') $writes[$last] = (string)@file_get_contents($last).', '.$made;
else if ($tool === 'pdfinfo') $prints = "Pages:           2\n";
else if ($tool === 'file') {
  // What it says a file is decides which tool Identify asks for the details, so it goes by the name.
  $kinds = array('png' => 'image/png', 'mp4' => 'video/mp4', 'pdf' => 'application/pdf', 'zip' => 'application/zip');
  $kind = pathinfo($last, PATHINFO_EXTENSION);
  $prints = in_array('--mime', $given, TRUE) ? (isset($kinds[$kind]) ? $kinds[$kind] : 'application/octet-stream')."; charset=binary\n" : (in_array('--extension', $given, TRUE) ? "???\n" : "data\n"); }
else if ($tool === 'ffprobe') $prints = "{}\n";
else if ($tool === 'dasel') $prints = (strpos(implode(' ', $given), 'typeOf') !== FALSE) ? "\"map\"\n" : $made."\n";
else if ($tool === 'yq') $prints = $made."\n";
else if ($tool === '7z' && $given[0] === 'l') {
  $isStream = (preg_match('/\.t?gz$/', $last) === 1);
  $prints = "Path = ".$last."\nType = ".($isStream ? 'gzip' : ((substr($last, -4) === '.zip') ? 'zip' : 'tar'))."\n\n----------\n".($isStream ? "Path = inside.tar\nSize = 9\nEncrypted = -\n\n" : "Path = inside.txt\nFolder = -\nSize = 9\nEncrypted = -\n\nPath = below\nFolder = +\nSize = 0\n\nPath = below/deeper.txt\nFolder = -\nSize = 9\nEncrypted = -\n\n"); }
else if ($tool === '7z' && $given[0] === 'x' && in_array('-so', $given, TRUE)) $prints = $made;
else if ($tool === '7z' && $given[0] === 'x') foreach ($given as $argument) { if (strpos($argument, '-o') === 0) {
  $into = rtrim(substr($argument, 2), '.');
  @mkdir($into.'below', 0755);
  $writes = array($into.'inside.txt' => $made, $into.'below/deeper.txt' => $made); } }
else if ($tool === '7z' or $tool === 'zip' or $tool === 'rar' or $tool === 'tar') {
  $target = ($tool === 'tar') ? $given[1] : $given[$count - 2];
  $writes[$target] = (is_file($target) ? file_get_contents($target).', ' : $made.' of ').basename($last); }
else if ($tool === 'clamscan') $prints = $last.": OK\n";
else if ($tool === 'ScanCore.php') $writes = array($after('-lf') => "12:00:00 Classified: ".$given[0]."\n");
else if (!in_array($tool, array('clamscan'), TRUE)) $writes[$last] = $made;
unset($writes['']);
WRITES; }


// Runs a command of the machine's as root, & stops the suite where it fails.
function mustRun($commandParts) { list ($status, $said) = runCommand($commandParts); if ($status !== 0) testStop(implode(' ', $commandParts).' failed. '.$said); return $said; }

// Puts a program in the place of every tool, in /usr/local, in memory, for the application whose name in lowercase is given. What else is there is shown beside them,
// so a PHP installed there goes on running. It must be inside contained-install.sh, where nothing outside sees it.
function putStandInsInPlace($slug, $program) {
  global $scratch;
  $kept = $scratch.'/usr-local';
  mustRun(array('mkdir', $kept));
  mustRun(array('mount', '--rbind', '/usr/local', $kept));
  mustRun(array('mount', '-t', 'tmpfs', '-o', 'mode=0755', 'tmpfs', '/usr/local'));
  if (testMountOf('/usr/local')['Type'] !== 'tmpfs') testStop('/usr/local is not the memory made for the run, so no stand-in was put there.');
  foreach (array_diff(scandir($kept), array('.', '..', 'bin', 'sbin', 'libexec')) as $name) if (is_dir($kept.'/'.$name) && !is_link($kept.'/'.$name)) {
    mustRun(array('mkdir', '/usr/local/'.$name));
    mustRun(array('mount', '--rbind', $kept.'/'.$name, '/usr/local/'.$name)); }
  mustRun(array('mkdir', '-p', '/usr/local/bin', '/usr/local/sbin', '/usr/local/libexec/'.$slug.'/builds/assimp/bin', '/usr/local/libexec/'.$slug.'/builds/calibre/bin'));
  if (strpos(PHP_BINARY, '/usr/local/bin/') === 0) mustRun(array('cp', $kept.'/bin/'.basename(PHP_BINARY), PHP_BINARY));
  foreach (standInTools() as $toolName) if (file_put_contents('/usr/local/bin/'.$toolName, $program) !== strlen($program) or !chmod('/usr/local/bin/'.$toolName, 0755)) testStop('No stand-in could be put in the place of '.$toolName.'.');
  // The two tools whose own build is the only one used.
  mustRun(array('cp', '-p', '/usr/local/bin/assimp', '/usr/local/libexec/'.$slug.'/builds/assimp/bin/assimp'));
  mustRun(array('cp', '-p', '/usr/local/bin/ebook-convert', '/usr/local/libexec/'.$slug.'/builds/calibre/bin/ebook-convert'));
  return TRUE; }

// Names what is in a folder, & finds a plain file by its name in it or anywhere below it.
function namesIn($folder) { clearstatcache(); return is_dir($folder) ? array_values(array_diff(scandir($folder), array('.', '..'))) : array(); }
function inFolder($folder, $fileName) {
  clearstatcache();
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $found) if ($found->getFilename() === $fileName && is_file($found->getPathname()) && !is_link($found->getPathname())) return $found->getPathname();
  return ''; }

// Gives a config.php the settings named, each the value as PHP writes it.
function giveSettings($configPath, $settings) {
  mustBeInstallFolder($configPath);
  $configText = (string)file_get_contents($configPath);
  foreach ($settings as $settingName => $settingValue) {
    $configText = preg_replace('/^\$'.$settingName.' = [^;]*;/m', '$'.$settingName.' = '.$settingValue.';', $configText, -1, $changed);
    if ($changed !== 1) testStop($configPath.' could not be given $'.$settingName.' once.'); }
  if (file_put_contents($configPath, $configText) !== strlen($configText)) testStop($configPath.' could not be written.');
  // What serves the pages looks again at a file it has read only every two seconds.
  if (isset($GLOBALS['served'])) sleep(3); }

// Names files as a page names the ones a user selected.
function selected($fieldName, $fileNames) {
  $fields = array();
  foreach (array_values($fileNames) as $index => $fileName) $fields[$fieldName.'['.$index.']'] = $fileName;
  return $fields; }


// The files a session is given, each what a gate or a pipeline looks for before a tool is run, & no more.
function toolUploads() {
  $picture = (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNoAAAAggCBd81ytgAAAABJRU5ErkJggg==');
  $model = "v 0 0 0\nv 1 0 0\nv 0 1 0\nv 0 0 1\nf 1 2 3\nf 1 2 4\nf 1 3 4\nf 2 3 4\n";
  $solid = "solid s\n".str_repeat("facet normal 0 0 1\nouter loop\nvertex 0 0 0\nvertex 1 0 0\nvertex 0 1 0\nendloop\nendfacet\n", 4)."endsolid s\n";
  return array('kept.txt' => 'THE USER KEEPS THIS', 'sound.wav' => 'sound', 'film.mp4' => 'film', 'words.srt' => "1\n00:00:00,000 --> 00:00:01,000\nwords\n", 'stream.ts' => str_repeat("\x47".str_repeat("\0", 187), 6), 'letter.txt' => 'letter', 'letter.xps' => 'letter',
    'sheet.csv' => 'a,b', 'drawing.dia' => 'drawing', 'book.epub' => 'book', 'mail.msg' => 'mail', 'graph.gv' => 'graph { a -- b }', 'notes.md' => '# notes', 'paper.tex' => '\\documentclass{article}\\begin{document}\\tableofcontents\\end{document}', 'picture.png' => $picture, 'more.ts' => str_repeat("\x47".str_repeat("\0", 187), 7),
    'picture.bmp' => 'BM', 'vector.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>', 'data.json' => '{"a": 1}', 'shape.obj' => $model, 'shape.stl' => $solid, 'scene.x3d' => '<X3D/>', 'part.scad' => 'cube(1);', 'pages.pdf' => "%PDF-1.4\n", 'more.pdf' => "%PDF-1.4\n",
    'box.zip' => 'box', 'box.tgz' => 'box'); }

// What a page sends to have a file the session holds converted, as made, & to have files read by OCR.
function conversionOf($file, $extension, $family, $more = array()) { return array_merge(array('convertSelected' => $file, 'extension' => $extension, 'userconvertfilename' => 'made', 'conversionFamily' => $family), $more); }
function ocrOf($files, $extension, $method) { return array_merge(selected('pdfworkSelected', $files), array('pdfextension' => $extension, 'userpdfconvertfilename' => 'made', 'method' => $method)); }

// One request for each kind of thing a pipeline runs a tool for. Each names its pipeline, what it is, the form a page sends & what must be in the session afterwards, a name & what
// it holds, or a pattern of it. The fifth, where there is one, is what test_tool_folders-cli.php tells the first runs.
function toolRequests() {
  return array(
    array('Audio', 'a wav as an mp3', conversionOf('sound.wav', 'mp3', 'Audio'), array('made.mp3' => 'MADE BY ffmpeg')),
    array('Video', 'an mp4 as an mkv', conversionOf('film.mp4', 'mkv', 'Video'), array('made.mkv' => 'MADE BY ffmpeg')),
    array('Subtitle', 'an srt as a vtt', conversionOf('words.srt', 'vtt', 'Subtitle'), array('made.vtt' => 'MADE BY ffmpeg')),
    array('Stream', 'a ts as an mp4', conversionOf('stream.ts', 'mp4', 'Stream'), array('made.mp4' => 'MADE BY ffmpeg')),
    array('Document', 'a txt as a pdf', conversionOf('letter.txt', 'pdf', 'Document'), array('made.pdf' => 'MADE BY soffice')),
    array('Document', 'an xps as a pdf', conversionOf('letter.xps', 'pdf', 'Document'), array('made.pdf' => 'MADE BY xpstopdf')),
    array('Drawing', 'a dia as an svg', conversionOf('drawing.dia', 'svg', 'Drawing'), array('made.svg' => 'MADE BY dia')),
    array('Drawing', 'a dia as a shape & its icon', conversionOf('drawing.dia', 'shape', 'Drawing'), array('made.shape' => '/<icon>made\.png<\/icon>/', 'made.png' => 'MADE BY dia')),
    array('Drawing', 'a dia as a shape whose icon would have the name of a picture of the user\'s', conversionOf('drawing.dia', 'shape', 'Drawing', array('userconvertfilename' => 'picture')), array('picture.shape' => '/<icon>picture_1\.png<\/icon>/', 'picture_1.png' => 'MADE BY dia')),
    array('Ebook', 'an epub as a mobi', conversionOf('book.epub', 'mobi', 'Ebook'), array('made.mobi' => 'MADE BY ebook-convert')),
    array('Email', 'a msg as an eml', conversionOf('mail.msg', 'eml', 'Email'), array('made.eml' => 'MADE BY msgconvert')),
    array('Graph', 'a gv as an svg', conversionOf('graph.gv', 'svg', 'Graph'), array('made.svg' => 'MADE BY dot')),
    array('Markup', 'an md as an rst', conversionOf('notes.md', 'rst', 'Markup'), array('made.rst' => 'MADE BY pandoc')),
    array('LaTeX', 'a tex that needs two passes as a pdf', conversionOf('paper.tex', 'pdf', 'LaTeX'), array('made.pdf' => 'MADE BY xelatex, pass 2')),
    array('Image', 'a png as a jpg', conversionOf('picture.png', 'jpg', 'Image'), array('made.jpg' => 'MADE BY magick')),
    array('Image', 'a pdf as a gif of its pages', conversionOf('pages.pdf', 'gif', 'Image'), array('made.gif' => 'MADE BY magick')),
    array('SVG', 'an svg as a png, which Resvg fails & Inkscape makes', conversionOf('vector.svg', 'png', 'SVG'), array('made.png' => 'MADE BY inkscape'), array('fail')),
    array('Trace', 'a png as an svg', conversionOf('picture.png', 'svg', 'Trace'), array('made.svg' => 'MADE BY potrace')),
    array('Trace', 'a bmp as an svg', conversionOf('picture.bmp', 'svg', 'Trace'), array('made.svg' => 'MADE BY potrace')),
    array('Data', 'a json as a yaml', conversionOf('data.json', 'yaml', 'Data'), array('made.yaml' => "MADE BY dasel\n")),
    array('Data', 'a json as a toml', conversionOf('data.json', 'toml', 'Data'), array('made.toml' => "MADE BY dasel\n")),
    array('Data', 'a json as an xml', conversionOf('data.json', 'xml', 'Data'), array('made.xml' => "MADE BY yq\n")),
    array('Model', 'an obj as a glb', conversionOf('shape.obj', 'glb', 'Model'), array('made.glb' => 'MADE BY assimp')),
    array('Model', 'an obj as a gltf & its buffer', conversionOf('shape.obj', 'gltf', 'Model'), array('made.gltf' => '/"generator":"MADE BY assimp".*"uri":"made\.bin"/', 'made.bin' => 'MADE BY assimp')),
    array('Model', 'an stl as a ply', conversionOf('shape.stl', 'ply', 'Model'), array('made.ply' => 'MADE BY python3.14')),
    array('Model', 'an stl as an obj, by two tools', conversionOf('shape.stl', 'obj', 'Model'), array('made.obj' => 'MADE BY assimp')),
    array('Model', 'an obj as an stl, by two tools', conversionOf('shape.obj', 'stl', 'Model'), array('made.stl' => 'MADE BY python3.14')),
    array('ModelBlender', 'an x3d as a blend', conversionOf('scene.x3d', 'blend', 'Model'), array('made.blend' => 'MADE BY blender')),
    array('Scad', 'a scad as an stl', conversionOf('part.scad', 'stl', 'Scad'), array('made.stl' => 'MADE BY openscad')),
    array('Archive', 'a zip as a 7z', conversionOf('box.zip', '7z', 'Archive'), array('made.7z' => 'MADE BY 7z of box')),
    array('Archive', 'a compressed tar as a tar', conversionOf('box.tgz', 'tar', 'Archive'), array('made.tar' => 'MADE BY tar of .')),
    array('Archive', 'a zip as an iso', conversionOf('box.zip', 'iso', 'Archive'), array('made.iso' => 'MADE BY mkisofs')),
    array('Archive', 'a zip as a rar', conversionOf('box.zip', 'rar', 'Archive'), array('made.rar' => 'MADE BY rar of box')),
    array('Archive', 'a zip as an iso that starts a computer, by two tools', conversionOf('box.zip', 'iso_gpt-boot', 'Archive'), array('made.iso' => 'MADE BY mkisofs, MADE BY isohybrid')),
    array('Archiver', 'two files in one zip', array_merge(selected('filesToArchive', array('letter.txt', 'notes.md')), array('archextension' => 'zip', 'userfilename' => 'made')), array('made.zip' => 'MADE BY zip of letter.txt, notes.md')),
    array('Archiver', 'two files in one 7z', array_merge(selected('filesToArchive', array('letter.txt', 'notes.md')), array('archextension' => '7z', 'userfilename' => 'made')), array('made.7z' => 'MADE BY 7z of letter.txt, notes.md')),
    array('Archiver', 'a file in an iso', array_merge(selected('filesToArchive', array('letter.txt')), array('archextension' => 'iso', 'userfilename' => 'made')), array('made.iso' => 'MADE BY mkisofs')),
    array('Extractor', 'a zip', selected('filesToExtract', array('box.zip')), array('inside.txt' => 'MADE BY 7z', 'deeper.txt' => 'MADE BY 7z')),
    array('Extractor', 'a compressed tar', selected('filesToExtract', array('box.tgz')), array('inside.txt' => 'MADE BY 7z', 'deeper.txt' => 'MADE BY 7z')),
    array('OCR', 'a pdf that holds its text', ocrOf(array('pages.pdf'), 'txt', '1'), array('made.txt' => 'MADE BY pdftotext')),
    array('OCR', 'a scan of two pages', ocrOf(array('pages.pdf'), 'txt', '2'), array('made.txt' => '/^MADE BY tesseract\s*MADE BY tesseract\s*$/')),
    array('OCR', 'a picture', ocrOf(array('picture.png'), 'txt', ''), array('made.txt' => 'MADE BY tesseract')),
    array('OCR', 'a picture as a document', ocrOf(array('picture.png'), 'docx', ''), array('made.docx' => 'MADE BY soffice')),
    array('OCR', 'a document as a pdf', ocrOf(array('letter.txt'), 'pdf', ''), array('made.pdf' => 'MADE BY soffice')),
    array('PDF', 'two merged', array_merge(selected('filesToMerge', array('pages.pdf', 'more.pdf')), array('userfilename' => 'made')), array('made.pdf' => 'MADE BY pdfunite')),
    array('PDF', 'one split', selected('filesToSplit', array('pages.pdf')), array('pages-1.pdf' => 'MADE BY pdfseparate 1', 'pages-2.pdf' => 'MADE BY pdfseparate 2')),
    array('Metadata', 'a png', selected('filesToStrip', array('picture.png')), array('picture_1.png' => 'MADE BY mat2')),
    array('Metadata', 'an mp4', selected('filesToStrip', array('film.mp4')), array('film_1.mp4' => 'MADE BY ffmpeg')),
    array('Preview', 'an obj', array_merge(selected('filesToPreview', array('shape.obj')), array('extension' => 'jpg', 'method' => 'workbench')), array('shape.jpg' => 'MADE BY blender')),
    array('Preview', 'an obj Workbench draws nothing of, so Cycles does', array_merge(selected('filesToPreview', array('shape.obj')), array('extension' => 'jpg', 'method' => 'workbench')), array('shape.jpg' => 'MADE BY blender'), array('fail')),
    array('Identify', 'a png, an mp4, a pdf & a zip', selected('filesToIdentify', array('picture.png', 'film.mp4', 'pages.pdf', 'box.zip')), array()),
    array('ClamAV', 'a scan', array_merge(selected('filesToScan', array('letter.txt')), array('scantype' => 'clamav')), array()),
    array('ScanCore', 'a scan', array_merge(selected('filesToScan', array('letter.txt')), array('scantype' => 'scancore')), array())); }

// Names every pipeline of a tree that runs a tool, so one that is added is asked for something before it ships.
function pipelinesThatRunTools($treePath) {
  $runTools = array();
  foreach (glob($treePath.'/Resources/Pipelines/*/pipeline.php') as $pipelinePath) if (preg_match('/^(?!\s*\/\/).*(sandboxCommand\(|--bind |runArchiveListing\(|extractArchiveContained\()/m', (string)file_get_contents($pipelinePath)) === 1) $runTools[] = basename(dirname($pipelinePath));
  return $runTools; }
?>
