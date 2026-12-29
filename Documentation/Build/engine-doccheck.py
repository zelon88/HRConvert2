#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRProprietary Engine, Copyright on 11/5/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / Application Information ...
# / The HRProprietary Engine provides a coherent application environment. It is bundled with
# / an application rather than installed beside one.
# /
# / File Information ...
# / v5.1.8.
# / This file checks the documentation the way engine-check.py checks the code.
# /
# / Run it from the installation root, beside the application's entry point, convertCore.php for HRConvert2.
# / The entry point is read from the contract, Resources/Contract/app-engine-config.php, as the code checkers read it.
# /   python3 Documentation/Build/engine-doccheck.py
# /   python3 Documentation/Build/engine-doccheck.py --list
# /   python3 Documentation/Build/engine-doccheck.py --only entries
# /   python3 Documentation/Build/engine-doccheck.py --quiet
# /   python3 Documentation/Build/engine-doccheck.py --fix
# /
# / It exits zero when every check passes, one when any of them does not & two when it was
# / asked something it could not answer. --quiet prints nothing & leaves the exit code.
# /
# / Without --fix it never writes to a file.
# / --fix makes the repairs that cannot change what a document says, & nothing else. It
# / strips trailing whitespace & leaves exactly one blank line between a closing rule & the
# / next opening rule. Every other finding is a sentence somebody has to rewrite, so it is
# / reported & left alone. Run the tool again afterwards & read what is left.
# / The changelog is the project's record. This tool judges its header & never its entries,
# / & --fix never writes to it.
# /
# / Why this exists.
# / The manual pass at v4.0.0 found a header split in two by sections pasted into it, twice,
# / sections with no rules, a section with no title, entries documented twice with different
# / answers, five entries whose FATAL field said the opposite of the code, a list of contents
# / naming a file that does not exist, & dozens of names of settings & functions that had
# / been renamed or removed. None of it changes what the application does, which is exactly
# / why nothing caught it. HRConvert2's v4.3.0 found twenty messages the code raised that their
# / entries did not document, which the messages check catches from v5.0.0.
# / Each check below says what it CANNOT see as well as what it can.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3 & nothing else.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------

import glob
import os
import re
import sys

RULE = '-' * 160
OLD_RULE = '-' * 83
LABELS = ('COPYRIGHT INFORMATION ...', 'LICENSE INFORMATION ...', 'APPLICATION INFORMATION ...',
          'FILE INFORMATION ...', 'HARDWARE REQUIREMENTS ...', 'DEPENDENCY REQUIREMENTS ...')
OPTIONAL_LABELS = ('ADDITIONAL INFORMATION ...',)
CLOSER = '<3 Open-Source'
FIELDS = ['ERROR MESSAGE', 'FILE', 'FATAL', 'LOGGED', 'ERROR DESCRIPTION']
# / What stands for a part of a message the code fills in, or a placeholder in a documented one. No message holds it.
WILDCARD = '\x00'
# / A published advisory, or a nonconformance report of Purple_Team's, as a document names one.
RECORD_ID = r'\b(?:GHSA(?:-[a-z0-9]{4}){3}|NCR-\d{4})\b'
# / Names a document cites on purpose that no code defines. Each one says why it is cited.
# / A name earns a place here only when the sentence around it already explains it.
HISTORICAL_NAMES = {
    'inspectStreamIP': 'the old name of inspectContentForIPs, cited to explain the rename',
    'inspectStreamDomain': 'the old name of inspectContentForDomains, cited to explain the rename',
    'runPipeline': 'a fixed entry point name, cited to explain why entry points are unique',
    'verifyArchiveVersions': 'a version check the manifest retired, cited as history',
    'setupConfigModel': 'the name the absorption contract proposed, cited beside what it became',
    'encodeURIComponent': 'a JavaScript builtin rather than a function of this project',
    'fixManagedPermissions': 'HRConvert2\'s repair until v4.2.4, cited beside repairInstallation, which it became',
    'showVersionInfo': 'HRConvert2\'s -v until v4.2.4, cited beside showVersionReport, which it became',
    'verifyConfigVersion': 'the list of required settings until v4.2.4, cited beside the templates that replaced it',
    'applicationEnvironmentFindings': 'HRConvert2\'s environment provider until v4.2.4, cited beside $EnginePolicyChecks',
    'askOperator': 'HRConvert2\'s terminal prompt until v4.2.4, cited beside promptOperator, which took it over',
    'runApplicationRepair': 'the Engine\'s call to an application\'s repair until v4.2.4, cited beside repairInstallation'}
# / Names the Engine's documents cite from the reference application, which an application built on the Engine does not define.
# / The Engine's documents explain the Engine by what its reference application does with it, so they name its functions.
# / An application that adopts those documents as they are distributed keeps each of them word for word, & defines none of these.
# / A name earns a place here only when a document the Engine distributes cites it, & never because an application's own document does.
REFERENCE_NAMES = {
    'applicationOperations': 'the reference application\'s operation provider, cited to show what $EngineOperationProvider names',
    'archiveSelection': 'the reference application\'s archiving of a selection, cited as history',
    'buildGUI': 'the reference application\'s interface builder, cited by the coding conventions',
    'buildMeshLabCommand': 'a function of the reference application\'s Model pipeline, cited to explain a decision',
    'convertFiles': 'the reference application\'s conversion dispatcher, cited to show where a pipeline is called from',
    'convertSCAD': 'the entry point of the reference application\'s Scad pipeline, cited as an example of one',
    'convertWithLibreOffice': 'a function of the reference application\'s shared LibreOffice module, cited as an example',
    'deleteFiles': 'the reference application\'s file removal, cited to explain a decision',
    'modelAttemptStatus': 'a function of the reference application\'s Model pipeline, cited to explain a decision',
    'pipelineCoreList': 'the reference application\'s question to a Pipeline Core a page may not load, cited to explain a decision',
    'rectifySCAD': 'a function of the reference application\'s Scad pipeline, cited as an example',
    'renameFiles': 'the reference application\'s renaming, cited to explain a decision',
    'verifyColors': 'the reference application\'s check of a color scheme, cited by its entry in the error catalogue',
    'verifyDocumentConversionEngine': 'a function of the reference application\'s shared LibreOffice module, cited as an example',
    'verifyIsoBootloaders': 'a function of the reference application\'s Archive pipeline, cited to explain a decision',
    'verifyLanguage': 'the reference application\'s check of a language, cited by its entry in the error catalogue',
    'virusScan': 'the reference application\'s scan of an upload, cited to show where a scanner is called from'}
# / Settings the Engine's documents cite from the reference application's half of the configuration, for the same reason.
REFERENCE_LABELS = {
    'Default Language': 'a setting of the reference application\'s interface',
    'Default Stream Inspection Forfeit Action': 'a setting of the reference application\'s Stream pipeline',
    'Maximum Extracted Files': 'a setting of the reference application\'s archive extraction',
    'Maximum Extracted Size': 'a setting of the reference application\'s archive extraction',
    'Maximum Fallback Runtime': 'a setting of the reference application\'s from its v4.4.9, which the register\'s approval of Blender names',
    'SCAD Conversion Timeout': 'a setting of the reference application\'s Scad pipeline',
    'Stream Inspection Files Per Layer': 'a setting of the reference application\'s Stream pipeline',
    'Stream Inspection Layers': 'a setting of the reference application\'s Stream pipeline',
    'Supported Archive Formats': 'a setting of the reference application\'s Archive pipeline',
    'Supported Colors': 'a setting of the reference application\'s interface',
    'Supported Model Formats': 'a setting of the reference application\'s Model pipeline',
    'Use PyMeshLab Python Bindings': 'a setting of the reference application\'s Model pipeline until its v4.4.6, which a note cites',
    'User File Identification': 'a setting of the reference application\'s Identify pipeline',
    'User Virus Scanning': 'a setting of the reference application\'s Scan pipeline',
    'User Virus Scanning ScanCore Memory Limit': 'a setting of the reference application\'s Scan pipeline',
    'Virus Scanning': 'the reference application\'s setting that scans every upload'}
# / Labels a document writes on purpose that no configuration file declares.
EXAMPLE_LABELS = {
    'About The Subject': 'the example section title in ABOUT_DOCUMENTATION.txt',
    'Title': 'the example section title in ABOUT_DOCUMENTATION.md'}


# / -----------------------------------------------------------------------------------
# / Two functions to recognize the two lines the layout is built from.
# / Each accepts one line & returns TRUE when it is a rule or a title respectively.
# / A rule is a line of dashes & nothing else. Its width is judged by whoever calls this.
# / A title is a line between two pairs of dashes. A line of dashes is not a title, so the
# / character after the opening pair must be something else. A title may end in an
# / argument name, which is why the character before the closing pair may be a dash.
def is_rule(line):
    return re.fullmatch(r'-{20,}', line) is not None


def is_title(line):
    return re.fullmatch(r'--[^-\s].*\S--', line) is not None


# / -----------------------------------------------------------------------------------
# / A function to decide whether a title names a section or a subheading.
# / Accepts the title line. Returns TRUE for a section title.
# / A section title is written in title case & a subheading in sentence case, which is the
# / only difference between them a reader can see. A word of four letters or more that
# / begins in lower case marks a subheading. An argument such as --config inside a title is
# / a name rather than a word & is not judged.
def names_a_section(line):
    words = re.findall(r"[A-Za-z][A-Za-z']*", re.sub(r'(?<!\S)--?[a-z][\w-]*', '', line[2:-2]))
    return not any(len(word) >= 4 and word[0].islower() for word in words)


# / -----------------------------------------------------------------------------------
# / A function to find the documents this tool judges.
# / Accepts the installation root. Returns the plain text documents & the markdown ones.
# / The pipeline approval records are generated, & are judged because they ship.
def documents(root):
    text = sorted(glob.glob(os.path.join(root, 'Documentation', '*.txt')))
    text += sorted(f for f in glob.glob(os.path.join(root, 'Resources', 'Pipelines', '*', 'DEPENDENCY_APPROVALS.txt'))
                   if os.path.basename(os.path.dirname(f)) != 'UNAPPROVED')
    markdown = sorted(glob.glob(os.path.join(root, 'Documentation', '*.md')))
    return text, markdown


# / -----------------------------------------------------------------------------------
# / A function to tell the project's records from the documents that describe them.
# / Accepts a path. Returns TRUE for a changelog, the application's CHANGELOG.txt or the
# / Engine's ENGINE_CHANGELOG.txt, which is named so it never lands on the application's.
# / A changelog's entries are never changed, not even for whitespace. A fault in one is
# / part of the record rather than something to repair, so only its header is judged, &
# / --fix never writes to it. A COMMIT header that is factually wrong is the one exception,
# / & that is a correction for a person to make.
# / An application's ENGINE_RECONCILIATION_ file is a record too, from v4.3.1. It says what that
# / application changed in its copy of the Engine, so the names in it are that application's &
# / are history wherever the Engine carries the file.
def is_record(path):
    name = os.path.basename(path)
    return name in ('CHANGELOG.txt', 'ENGINE_CHANGELOG.txt') or (name.startswith('ENGINE_RECONCILIATION_') and name.endswith('.txt'))


# / -----------------------------------------------------------------------------------
# / A function to read a document as a list of lines.
# / Accepts a path. Returns its lines without their line endings.
# / A file that ends in a newline gives an empty last line, & every check expects that.
def read_lines(path):
    return open(path, encoding='utf-8').read().split('\n')


# / -----------------------------------------------------------------------------------
# / A function to find the PHP files whose names & error numbers a document may cite.
# / Accepts the installation root. Returns the application's files & the build tools'.
# / They are returned apart because a build tool defines stubs under the names of real
# / functions. A stub's name is still a name somebody may cite. Its error numbers are not
# / the application's & must never make a FILE field look right.
def php_sources(root):
    application, tools = [], []
    for base, dirs, files in os.walk(root):
        # / Nothing under a version control directory or a data location is source.
        dirs[:] = [d for d in dirs if d not in ('.git', 'DATA', 'Logs', 'node_modules')]
        # / A parked pipeline is passed over by name, from v5.1.7, because nothing in Resources/Pipelines/UNAPPROVED runs.
        if os.path.relpath(base, root) == os.path.join('Resources', 'Pipelines'):
            dirs[:] = [d for d in dirs if d != 'UNAPPROVED']
        for name in files:
            if name.endswith('.php'):
                path = os.path.join(base, name)
                (tools if os.path.join('Documentation', 'Build') in path else application).append(path)
    return sorted(application), sorted(tools)


# / -----------------------------------------------------------------------------------
# / A function to find where a document's header ends.
# / Accepts the document's lines. Returns the index of the closing rule, or None.
# / The closing rule is the first rule as wide as the opening one that sits directly
# / under <3 Open-Source.
def header_end(lines):
    return next((i for i in range(2, len(lines)) if lines[i] == lines[0] and lines[i - 1] == CLOSER), None)


# / -----------------------------------------------------------------------------------
# / THE HEADER CHECK. Every plain text file opens with the standard header & nothing else.
# / The six blocks appear in order between the opening rule & the closing rule, each label
# / after one blank line, & the last line before the closing rule is <3 Open-Source.
# / A rule or a title anywhere inside the header is a section pasted into it. That is the
# / fault this check exists for, & both files it was found in read as finished.
# / The older files drawn with 83 dashes are held to the same blocks & not to the width.
# / It cannot tell whether what a block says is true. It reads that the block is there.
def check_header(paths, report):
    faults = 0
    for path in paths:
        lines = read_lines(path)
        name = os.path.relpath(path)
        if lines[0] not in (RULE, OLD_RULE):
            report('HEADER', name + ':1 does not open with a rule of 160 dashes')
            faults += 1
            continue
        closing = header_end(lines)
        if closing is None:
            report('HEADER', name + ' has no ' + CLOSER + ' line directly above a rule as wide as its first')
            faults += 1
            continue
        header = [line.rstrip() for line in lines[1:closing]]
        for number, line in enumerate(header, start=2):
            if is_rule(line) or is_title(line):
                report('HEADER', name + ':' + str(number) + ' a rule or a title sits inside the header. Move what '
                       + 'follows it below the closing rule, as a section of its own')
                faults += 1
                break
        present = [line for line in header if line in LABELS]
        if present != list(LABELS):
            missing = [label for label in LABELS if label not in present]
            report('HEADER', name + ' header blocks are ' + (('missing ' + ', '.join(missing)) if missing else 'out of order')
                   + '. The order is ' + ', '.join(label.split(' ')[0] for label in LABELS))
            faults += 1
        for number, line in enumerate(header, start=2):
            if line in LABELS[1:] + OPTIONAL_LABELS and lines[number - 2].strip() != '':
                report('HEADER', name + ':' + str(number) + ' ' + line + ' needs one blank line above it')
                faults += 1
        if lines[closing - 2].strip() != '':
            report('HEADER', name + ':' + str(closing) + ' ' + CLOSER + ' needs one blank line above it')
            faults += 1
        if LABELS[3] in header:
            position = header.index(LABELS[3])
            if position + 1 >= len(header) or not re.fullmatch(r'v\d+\.\d+\.\d+(?:u?r)?\.', header[position + 1].strip()):
                report('HEADER', name + ':' + str(position + 3) + ' FILE INFORMATION does not begin with a version line such as v4.0.0.')
                faults += 1
    return faults


# / -----------------------------------------------------------------------------------
# / THE SECTION CHECK. Every section is a rule, a title, a blank line, a body & a rule.
# / The file is read as it is written, one line at a time, either inside a section or
# / between two of them. Between two sections there is exactly one blank line & nothing
# / else. A rule found there opens a section & is followed by a title & a blank line.
# / A rule found inside a section closes it, & the last section is closed too.
# / A title in title case inside a body is a section that lost its rules. One in sentence
# / case is a subheading & belongs there. That is a judgement about case, so a section
# / somebody titled in sentence case is read as a subheading.
# / The older files drawn with 83 dashes use another layout & are skipped here.
# / ERROR_DESCRIPTIONS.txt is a list of entries rather than of sections & has its own check.
# / A changelog is a record, so only its header is judged, whichever rule it is drawn with.
def check_sections(paths, report):
    faults = 0
    for path in paths:
        if is_record(path):
            continue
        lines = read_lines(path)
        name = os.path.relpath(path)
        closing = header_end(lines) if lines[0] == RULE else None
        if closing is None or os.path.basename(path) == 'ERROR_DESCRIPTIONS.txt':
            continue
        inside = False
        stray = False
        blanks = 0
        for index in range(closing + 1, len(lines)):
            line = lines[index]
            where = name + ':' + str(index + 1)
            if is_rule(line):
                if line != RULE:
                    report('SECTION', where + ' a rule of ' + str(len(line)) + ' dashes. Use 160')
                    faults += 1
                stray = False
                if inside:
                    inside = False
                    blanks = 0
                    continue
                if blanks != 1:
                    report('SECTION', where + ' leave exactly one blank line between two sections')
                    faults += 1
                following = lines[index + 1] if index + 1 < len(lines) else ''
                if not is_title(following):
                    report('SECTION', where + ' a section opens here with no title. Give it one')
                    faults += 1
                elif index + 2 < len(lines) and lines[index + 2] != '':
                    report('SECTION', name + ':' + str(index + 2) + ' leave one blank line under a title')
                    faults += 1
                inside = True
                continue
            if inside:
                if is_title(line) and names_a_section(line) and not is_rule(lines[index - 1]):
                    report('SECTION', where + ' ' + line + ' has no opening rule. Close the section above it with '
                           + 'a rule, leave one blank line & open this one with a rule')
                    faults += 1
                continue
            if line.strip() == '':
                blanks += 1
                stray = False
                continue
            if stray:
                # / The rest of a paragraph already reported.
                continue
            if is_title(line):
                report('SECTION', where + ' ' + line + ' has no opening rule. Leave one blank line above it & '
                       + 'open it with a rule')
            else:
                report('SECTION', where + ' text between two sections belongs to neither. Give it a rule & a title, '
                       + 'or move it into the section above')
            faults += 1
            inside = lost_its_rules(lines, index)
            stray = not inside
            blanks = 0
        if inside:
            report('SECTION', name + ' the last section has no closing rule')
            faults += 1
    return faults


# / -----------------------------------------------------------------------------------
# / A function to decide what text found between two sections is.
# / Accepts a document's lines & the index of the text. Returns TRUE when the text is the
# / body of a section that lost its opening rule & title, & FALSE when it is a stray
# / paragraph.
# / The next rule decides. A rule followed by a title opens the next section, so the text
# / before it stood alone. Any other rule closes the section the text belongs to.
# / Reading it this way reports one fault once, rather than again at every line after it.
def lost_its_rules(lines, index):
    following = next((i for i in range(index + 1, len(lines)) if is_rule(lines[i])), None)
    return following is not None and not (following + 1 < len(lines) and is_title(lines[following + 1]))


# / -----------------------------------------------------------------------------------
# / THE WHITESPACE CHECK. No line ends in whitespace & no three blank lines sit together.
# / Neither changes what a document says, which is why --fix repairs the first.
# / Markdown reads two spaces at the end of a line of text as a line break, & that one form
# / is left alone in a markdown file.
# / Three blank lines are judged in the files drawn with 160 dashes, except
# / ERROR_DESCRIPTIONS.txt, whose entries check counts the blank lines between entries.
def check_whitespace(paths, markdown, report):
    faults = 0
    for path in paths + markdown:
        if is_record(path):
            continue
        lines = read_lines(path)
        name = os.path.relpath(path)
        for number, line in enumerate(lines, start=1):
            if line != line.rstrip() and not (path in markdown and is_line_break(line)):
                report('SPACE', name + ':' + str(number) + ' ends in whitespace')
                faults += 1
        if path in markdown or lines[0] != RULE or os.path.basename(path) == 'ERROR_DESCRIPTIONS.txt':
            continue
        run = 0
        for number, line in enumerate(lines, start=1):
            run = run + 1 if line.strip() == '' else 0
            if run == 3:
                report('SPACE', name + ':' + str(number) + ' three blank lines in a row')
                faults += 1
    return faults


# / -----------------------------------------------------------------------------------
# / A function to recognize a markdown line break.
# / Accepts one line. Returns TRUE when it is text followed by exactly two spaces.
def is_line_break(line):
    return line.strip() != '' and line.endswith('  ') and not line.endswith('   ')


# / -----------------------------------------------------------------------------------
# / A function to learn which files raise which error numbers, & whether each is fatal.
# / Accepts the application's PHP files & the installation root. Returns two maps keyed by
# / error number, one of the files that raise it & one of the fatal arguments it is raised with.
# / errorEntry() is read when its number is written as a literal, & so is its fatal argument
# / when that is TRUE or FALSE. quickDie() always halts. A number held in a variable is
# / found where the variable is assigned, which gives its file & nothing about whether it
# / is fatal.
def raised_errors(sources, root):
    files, fatal = {}, {}
    for source in sources:
        text = open(source, encoding='utf-8', errors='replace').read()
        where = os.path.relpath(source, root)
        for found in re.finditer(r'errorEntry\s*\((?:[^;]*?),\s*(\d+)\s*,\s*(TRUE|FALSE|\$\w+)\s*\)', text):
            files.setdefault(int(found.group(1)), set()).add(where)
            if found.group(2) in ('TRUE', 'FALSE'):
                fatal.setdefault(int(found.group(1)), set()).add(found.group(2))
        for found in re.finditer(r'quickDie\s*\((?:[^;]*?),\s*(\d+)\s*\)', text):
            files.setdefault(int(found.group(1)), set()).add(where)
            fatal.setdefault(int(found.group(1)), set()).add('TRUE')
        for found in re.finditer(r'\$[a-zA-Z]*[Ee]rror[A-Za-z]*\s*=\s*(\d{3,6})\s*;', text):
            files.setdefault(int(found.group(1)), set()).add(where)
    return files, fatal


# / -----------------------------------------------------------------------------------
# / THE ENTRIES CHECK. ERROR_DESCRIPTIONS.txt holds one entry per number, in order.
# / The example comes first. Every entry sits between two rules of 160 dashes, two blank
# / lines separate entries, the numbers run in ascending order & no number is documented
# / twice under the same label. Kernel-35000, HRConvert2-35000 & Engine-35000 are three
# / entries on purpose, because one number names a family of guards.
# / Every entry has the five fields of the example, in its order, & FATAL & LOGGED say YES
# / or NO.
# / FILE names a file that raises the number, & FATAL says what the code does, wherever
# / the code writes both as literals & raises the number one way only.
# / A reservation names no number it calls unused that an entry documents, & where it
# / says which of its numbers are raised, that range holds every one documented in its
# / block, from v5.0.0. HRConvert2's v4.3.1 documented 41009 & left its reservation calling it unused.
# / It cannot tell whether a description is still true. Reading that is a person's job.
def check_entries(root, report):
    path = os.path.join(root, 'Documentation', 'ERROR_DESCRIPTIONS.txt')
    if not os.path.exists(path):
        return 0
    lines = read_lines(path)
    name = os.path.relpath(path)
    faults = 0
    raised, fatal = raised_errors(php_sources(root)[0], root)
    if '~~START OF EXAMPLE~~' not in lines:
        report('ENTRIES', name + ' has no ~~START OF EXAMPLE~~, & the header says the example comes first')
        faults += 1
    example = lines.index('~~START OF EXAMPLE~~') if '~~START OF EXAMPLE~~' in lines else 0
    previous = -1
    seen = {}
    for index, line in enumerate(lines):
        if is_rule(line) and line != RULE:
            report('ENTRIES', name + ':' + str(index + 1) + ' a rule of ' + str(len(line)) + ' dashes. Use 160')
            faults += 1
        if line != 'ERROR MESSAGE':
            continue
        end = next((i for i in range(index + 1, len(lines)) if lines[i] == RULE), len(lines))
        fields = [lines[i] for i in range(index, end) if re.fullmatch(r'[A-Z][A-Z ]*[A-Z]', lines[i])]
        if fields != FIELDS:
            report('ENTRIES', name + ':' + str(index + 1) + ' the fields are ' + ', '.join(fields) + '. Use '
                   + ', '.join(FIELDS) + ', in that order')
            faults += 1
        found = re.search(r'(<APPLICATION_NAME>|[A-Za-z0-9]+)-(\d+)[,:]', lines[index + 1])
        if not found:
            # / The example explains each field rather than answering it, & has no number.
            continue
        for field in ('FATAL', 'LOGGED'):
            if field in fields:
                position = lines.index(field, index)
                if lines[position + 1].strip() not in ('YES', 'NO'):
                    report('ENTRIES', name + ':' + str(position + 2) + ' ' + field + ' says ' + repr(lines[position + 1].strip())
                           + '. It says YES or NO')
                    faults += 1
        number = int(found.group(2))
        label = found.group(1) + '-' + str(number)
        if index < example:
            report('ENTRIES', name + ':' + str(index + 1) + ' ' + label + ' sits above the example. Move it into numeric order')
            faults += 1
        key = (found.group(1), number)
        if key in seen:
            report('ENTRIES', name + ':' + str(index + 1) + ' ' + label + ' is documented twice, here & at line '
                   + str(seen[key] + 1) + '. Merge them into one entry')
            faults += 1
        seen[key] = index
        if number < previous:
            report('ENTRIES', name + ':' + str(index + 1) + ' ' + label + ' comes after error ' + str(previous)
                   + '. Move it into numeric order')
            faults += 1
        previous = max(previous, number)
        if lines[index - 1] != RULE:
            report('ENTRIES', name + ':' + str(index + 1) + ' ' + label + ' has no opening rule')
            faults += 1
        else:
            gap = index - 2
            while gap >= 0 and lines[gap] == '':
                gap -= 1
            if gap >= 0 and lines[gap] == RULE and index - 2 - gap != 2:
                report('ENTRIES', name + ':' + str(index) + ' leave exactly two blank lines between entries')
                faults += 1
        if 'FILE' in fields:
            stated = []
            position = lines.index('FILE', index) + 1
            while position < end and lines[position].strip():
                stated.append(lines[position].strip().lstrip('/'))
                position += 1
            actual = raised.get(number, set())
            if actual and not any(source.endswith(file) or file.endswith(source) for source in actual for file in stated):
                report('ENTRIES', name + ':' + str(index + 1) + ' ' + label + ' names ' + ', '.join(stated)
                       + ' & is raised in ' + ', '.join(sorted(actual)))
                faults += 1
        if 'FATAL' in fields and len(fatal.get(number, set())) == 1:
            wanted = 'YES' if 'TRUE' in fatal[number] else 'NO'
            position = lines.index('FATAL', index) + 1
            if lines[position].strip() in ('YES', 'NO') and lines[position].strip() != wanted:
                report('ENTRIES', name + ':' + str(position + 1) + ' ' + label + ' says FATAL ' + lines[position].strip()
                       + ' & the code raises it with ' + ('TRUE' if wanted == 'YES' else 'FALSE') + '. Say ' + wanted)
                faults += 1
    # / A reservation is read as one sentence, so a range written across two lines is still found.
    # / Two phrasings call a range unused, & a block whose raised numbers are not one range says so in words, which is not judged.
    documented = set(number for (prefix, number) in seen)
    for index, line in enumerate(lines):
        if line != 'ERROR NUMBER RESERVATION':
            continue
        end = next((i for i in range(index + 1, len(lines)) if lines[i] == RULE), len(lines))
        sentence = ' '.join(lines[i].strip() for i in range(index + 1, end))
        unused = re.findall(r'(\d+) through (\d+) are currently unused', sentence)
        unused += re.findall(r'(\d+) through (\d+) are reserved for [^,&.]* and are currently unused', sentence)
        for first, last in unused:
            clash = sorted(number for number in documented if int(first) <= number <= int(last))
            if clash:
                report('ENTRIES', name + ':' + str(index + 1) + ' the reservation calls ' + first + ' through ' + last
                       + ' unused, & ' + ', '.join(str(number) for number in clash) + ' is documented. Say which are unused')
                faults += 1
        reserved = re.search(r'(\d+) through (\d+) are reserved', sentence)
        for first, last in re.findall(r'(\d+) through (\d+) are raised', sentence):
            if not reserved:
                continue
            outside = sorted(number for number in documented if int(reserved.group(1)) <= number <= int(reserved.group(2))
                             and not int(first) <= number <= int(last))
            if outside:
                report('ENTRIES', name + ':' + str(index + 1) + ' the reservation says ' + first + ' through ' + last
                       + ' are raised, & ' + ', '.join(str(number) for number in outside) + ' is documented too. Say which are raised')
                faults += 1
    return faults


# / -----------------------------------------------------------------------------------
# / A function to read the arguments of one call, from v5.0.0.
# / Accepts the text of a PHP file & the index of the call's opening parenthesis.
# / Returns the arguments as written, split where the call itself separates them, or None
# / where the call never closes. A comma inside a string, a nested call or an array is not
# / a separator, so an argument is returned whole however it is built.
def call_arguments(text, start):
    arguments, current = [], []
    depth, index, quote = 0, start, None
    while index < len(text):
        character = text[index]
        if quote:
            current.append(character)
            if character == '\\' and index + 1 < len(text):
                current.append(text[index + 1])
                index += 2
                continue
            if character == quote:
                quote = None
        elif character in '\'"':
            quote = character
            current.append(character)
        elif character in '([{':
            depth += 1
            if depth > 1:
                current.append(character)
        elif character in ')]}':
            depth -= 1
            if depth == 0:
                arguments.append(''.join(current).strip())
                return arguments
            current.append(character)
        elif character == ',' and depth == 1:
            arguments.append(''.join(current).strip())
            current = []
        elif depth >= 1:
            current.append(character)
        index += 1
    return None


# / -----------------------------------------------------------------------------------
# / A function to turn the message a call writes into a pattern, from v5.0.0.
# / Accepts the PHP expression a message is built from. Returns the message with WILDCARD
# / in place of each part the code fills in, or None where no part of it is written out.
# / The expression is split where the code joins parts with a full stop, outside every
# / string & bracket. A single quoted string is its text, & so is a double quoted one that
# / names no variable & no escape. Everything else, such as a variable, a call or a choice
# / between two texts, is a wildcard, because it may be any text.
def message_pattern(expression):
    parts, current = [], []
    depth, index, quote = 0, 0, None
    while index < len(expression):
        character = expression[index]
        if quote:
            current.append(character)
            if character == '\\' and index + 1 < len(expression):
                current.append(expression[index + 1])
                index += 2
                continue
            if character == quote:
                quote = None
        elif character in '\'"':
            quote = character
            current.append(character)
        elif character in '([{':
            depth += 1
            current.append(character)
        elif character in ')]}':
            depth -= 1
            current.append(character)
        elif character == '.' and depth == 0:
            parts.append(''.join(current).strip())
            current = []
        else:
            current.append(character)
        index += 1
    parts.append(''.join(current).strip())
    pattern, written = '', False
    for part in parts:
        single = re.fullmatch(r"'((?:[^'\\]|\\.)*)'", part, re.S)
        double = re.fullmatch(r'"([^"\\$]*)"', part)
        if single:
            pattern += single.group(1).replace("\\'", "'").replace('\\\\', '\\')
            written = True
        elif double:
            pattern += double.group(1)
            written = True
        else:
            pattern += WILDCARD
    return squeeze(pattern) if written else None


# / -----------------------------------------------------------------------------------
# / A function to make two patterns comparable, from v5.0.0.
# / Accepts a pattern. Returns it with every run of whitespace one space & every run of
# / wildcards one wildcard, because a message wrapped in a document is read as one line.
def squeeze(pattern):
    return re.sub(WILDCARD + '+', WILDCARD, re.sub(r'\s+', ' ', pattern).strip())


# / -----------------------------------------------------------------------------------
# / A function to decide whether two patterns can describe one line of a log, from v5.0.0.
# / Accepts two patterns. Returns TRUE where some text matches both. A wildcard matches any
# / run of characters, none included, so a placeholder may stand for any part the code
# / fills in, & a part the code fills in may hold any word the document writes out.
# / It walks both patterns at once, as two machines reading the same text would.
def patterns_meet(first, second):
    seen, waiting = set(), [(0, 0)]
    while waiting:
        place = waiting.pop()
        if place in seen:
            continue
        seen.add(place)
        left, right = place
        if left == len(first) and right == len(second):
            return True
        moves = []
        if left < len(first) and first[left] == WILDCARD:
            moves.append((left + 1, right))
            if right < len(second):
                moves.append((left, right + 1))
        if right < len(second) and second[right] == WILDCARD:
            moves.append((left, right + 1))
            if left < len(first):
                moves.append((left + 1, right))
        if left < len(first) and right < len(second) and WILDCARD not in (first[left], second[right]) and first[left] == second[right]:
            moves.append((left + 1, right + 1))
        waiting.extend(move for move in moves if move not in seen)
    return False


# / -----------------------------------------------------------------------------------
# / A function to read the messages ERROR_DESCRIPTIONS.txt documents, from v5.0.0.
# / Accepts the file's lines. Returns each number's messages, as written & as patterns.
# / Each ERROR!!! line in an entry's ERROR MESSAGE field begins a message. It runs on to the
# / next line until it ends in a full stop, an exclamation mark or a question mark, & a
# / line after that is a note about it, such as the wording an older release used.
def documented_messages(lines):
    messages = {}
    index = 0
    while index < len(lines):
        if lines[index] == 'ERROR MESSAGE':
            index += 1
            current = None
            while index < len(lines) and lines[index].strip():
                found = re.match(r'\s+ERROR!!! <TIMESTAMP>, (?:<APPLICATION_NAME>|[A-Za-z0-9]+)-(\d+), <SESSION_IDENTIFIER>: (.*)$', lines[index])
                if found:
                    current = [found.group(2)]
                    messages.setdefault(int(found.group(1)), []).append(current)
                elif current is not None and not re.match(r'\s+(?:ERROR|WARNING)!!!', lines[index]) and not re.search(r'[.!?]$', current[0].rstrip()):
                    current[0] += ' ' + lines[index].strip()
                else:
                    current = None
                index += 1
        index += 1
    return dict((number, [(text[0], squeeze(re.sub(r'<[A-Z][A-Z0-9_]*>', WILDCARD, text[0]))) for text in texts]) for number, texts in messages.items())


# / -----------------------------------------------------------------------------------
# / THE MESSAGES CHECK, from v5.0.0. Each message the code raises is one ERROR_DESCRIPTIONS.txt
# / documents under its number, so an administrator who searches for a line of the log finds it.
# / Every errorEntry() & quickDie() whose number is written as a literal is read, & its message
# / is compared with each one documented under that number. The two agree where some line of a
# / log could be written by the code & read as the documented message, with each <PLACEHOLDER>
# / standing for a part the code fills in. HRConvert2's v4.3.0 found twenty that did not agree.
# / It cannot see a message held whole in a variable, a number held in a variable, or a number
# / no entry documents, which the entries check reports where it is raised & never documented.
# / It cannot tell a placeholder that names the wrong thing, because any text may fill one.
def check_messages(root, report):
    path = os.path.join(root, 'Documentation', 'ERROR_DESCRIPTIONS.txt')
    if not os.path.exists(path):
        return 0
    documented = documented_messages(read_lines(path))
    faults = 0
    for source in php_sources(root)[0]:
        text = open(source, encoding='utf-8', errors='replace').read()
        where = os.path.relpath(source, root)
        for found in re.finditer(r'\b(errorEntry|quickDie)\s*\(', text):
            arguments = call_arguments(text, found.end() - 1)
            if not arguments or len(arguments) != (3 if found.group(1) == 'errorEntry' else 2) or not re.fullmatch(r'\d+', arguments[1]):
                continue
            number = int(arguments[1])
            pattern = message_pattern(arguments[0])
            if pattern is None or number not in documented:
                continue
            if not any(patterns_meet(pattern, written) for message, written in documented[number]):
                report('MESSAGES', where + ':' + str(text[:found.start()].count('\n') + 1) + ' raises ' + str(number) + ' as ' + repr(pattern.replace(WILDCARD, '<...>'))
                       + ' & ERROR_DESCRIPTIONS.txt documents it as ' + ' or '.join(repr(message) for message, written in documented[number])
                       + '. Document the message the code raises, with a <PLACEHOLDER> for each part it fills in')
                faults += 1
    return faults


# / -----------------------------------------------------------------------------------
# / THE NAMES CHECK. Every function & every setting a document names still exists.
# / A function is a camel case name written with () after it. It must be defined in some PHP
# / file or Build tool, or be listed in HISTORICAL_NAMES or REFERENCE_NAMES with the reason it is cited.
# / A setting is a title case label between two pairs of dashes inside a sentence. It must
# / be a label in either half of the configuration template, engineConfig.php or the contract, or a section
# / title of some document, which the documents also write that way.
# / A setting of the reference application's that a document of the Engine's cites is listed in REFERENCE_LABELS.
# / A configuration label that carries a typo is matched as the configuration spells it,
# / because a reader searching config.php types what the document says.
# / The changelog is not read. A stale name in it is history.
# / It cannot see a name written without (), a name with no capital letter in it, which is
# / how PHP's own functions are written, or a setting named in plain words.
def check_names(root, paths, markdown, report):
    defined = set()
    for source in sum(php_sources(root), []):
        text = open(source, encoding='utf-8', errors='replace').read()
        defined |= set(re.findall(r'^\s*function\s+([A-Za-z_]\w*)\s*\(', text, re.M))
    for source in glob.glob(os.path.join(root, 'Documentation', 'Build', '*.py')):
        defined |= set(re.findall(r'^def\s+([A-Za-z_]\w*)', open(source, encoding='utf-8').read(), re.M))
    defined_lower = set(function.lower() for function in defined)
    labels = set()
    for source in ('Resources/Contract/config-template.php', 'Resources/Engine/config-template.php', 'Resources/Engine/engineConfig.php', 'Resources/Contract/app-engine-config.php'):
        full = os.path.join(root, source)
        if os.path.exists(full):
            for found in re.finditer(r'^// /\s+--(.*?[^-])-{2,}\.?\s*$', open(full, encoding='utf-8').read(), re.M):
                labels.add(found.group(1).strip())
    titles = set(line[2:-2] for path in paths for line in read_lines(path) if is_title(line))
    faults = 0
    for path in paths + markdown:
        if is_record(path):
            continue
        name = os.path.relpath(path)
        for number, line in enumerate(read_lines(path), start=1):
            for found in re.finditer(r'\b([a-z][a-z0-9]*[A-Z][A-Za-z0-9]*)\(\)', line):
                function = found.group(1)
                if function in defined or function in HISTORICAL_NAMES or function in REFERENCE_NAMES:
                    continue
                hint = ' The code spells it with other capitals.' if function.lower() in defined_lower else ''
                report('NAMES', name + ':' + str(number) + ' ' + function + '() is not defined anywhere.' + hint
                       + ' Name what the code calls it now')
                faults += 1
            if is_title(line):
                continue
            for found in re.finditer(r"(?<![-\w])--([A-Z][A-Za-z0-9]*(?: [A-Za-z0-9&']+)*)--(?![-\w])", line):
                label = found.group(1)
                if label in labels or label in titles or label in EXAMPLE_LABELS or label in REFERENCE_LABELS:
                    continue
                report('NAMES', name + ':' + str(number) + ' --' + label + '-- is not a configuration label or a '
                       + 'section title. Name the label config.php uses')
                faults += 1
    return faults


# / -----------------------------------------------------------------------------------
# / A function to read a document as paragraphs, from v5.1.7.
# / Accepts the document's lines. Returns the paragraphs, each its text on one line & where each of its lines begins in it.
# / A sentence is wrapped over several lines, so no line on its own says what a sentence does.
def paragraphs(lines):
    found, text, starts = [], '', []
    for number, line in enumerate(lines + [''], start=1):
        if line.strip() == '' or is_rule(line) or is_title(line):
            if text:
                found.append((text, starts))
            text, starts = '', []
            continue
        starts.append((len(text), number))
        text += line.strip() + ' '
    return found


# / -----------------------------------------------------------------------------------
# / A function to find the releases a sentence names, from v5.1.7.
# / Accepts the sentence. Returns them in order, each without a full stop that ends its sentence.
# / A number with another product's name before it, as HRConvert2 v4.4.8, is that product's release & is left out.
def releases_named(sentence):
    return re.findall(r'(?<!\w)(?<!HRConvert2 )(?<!HRCloud3 )(?<!HRProtect )(?<!ScanCore )(v\d+\.\d+(?:\.\d+)?)(?!\.?\w)', sentence)


# / -----------------------------------------------------------------------------------
# / A function to learn from the changelogs which release corrected what a record is about, from v5.1.7.
# / Accepts the installation root. Returns the releases, keyed by the advisory or the nonconformance report they corrected.
# / A record belongs to the release of the entry that names it. An entry may name one an earlier release corrected, as
# / v5.1.1 fixed GHSA-m3wr-pvgw-v8p9 does under v5.1.7, & then the release on that line is the one that did. A line says so where it
# / begins with the release, or calls it the release a protection is of. Any other release a line names says something else of it.
def corrected_by(root):
    entry_releases, line_releases = {}, {}
    for changelog in ('CHANGELOG.txt', 'ENGINE_CHANGELOG.txt'):
        for full in (os.path.join(root, 'Documentation', changelog), os.path.join(root, changelog)):
            release = ''
            for line in (read_lines(full) if os.path.exists(full) else []):
                heading = re.match(r'(v\d+\.\d+(?:\.\d+)?) - ', line)
                if heading:
                    release = heading.group(1)
                corrector = re.search(r"^-(?=v)|\bprotection of (?=v)", line)
                named = releases_named(line[corrector.end():].split(' ')[0].split("'")[0]) if corrector else []
                for record in re.findall(RECORD_ID, line):
                    if named and not heading:
                        line_releases.setdefault(record, set()).update(named)
                    elif release:
                        entry_releases.setdefault(record, set()).add(release)
    return dict(entry_releases, **line_releases)


# / -----------------------------------------------------------------------------------
# / Two functions to say which releases there were, from v5.1.8.
# / The first gives a release's numbers, so two compare as numbers do. The second accepts the installation root & returns every
# / release the changelogs head an entry with, in order, or nothing where the tree carries no ENGINE_CHANGELOG.txt, because without
# / it nothing here says which releases canon had, & a document taken from canon names them.
def release_parts(release):
    return tuple(int(part) for part in release[1:].split('.'))


def releases_there_were(root):
    releases = set()
    if not any(os.path.exists(os.path.join(root, *place, 'ENGINE_CHANGELOG.txt')) for place in ((), ('Documentation',))):
        return []
    for changelog in ('CHANGELOG.txt', 'ENGINE_CHANGELOG.txt'):
        for full in (os.path.join(root, 'Documentation', changelog), os.path.join(root, changelog)):
            for line in (read_lines(full) if os.path.exists(full) else []):
                heading = re.match(r'(v\d+\.\d+\.\d+)(?:u?r)?[. ]', line)
                if heading:
                    releases.add(release_parts(heading.group(1)))
    return sorted(releases)


# / -----------------------------------------------------------------------------------
# / THE MARKS CHECK, from v5.1.7. No mark says what no release did. Purple_Team NCR-0052.
# / A line taken from an application comes with that application's releases, & each becomes the canon release that first did
# / what the line says. Two of an application's releases can fall on one of canon's, & then a sentence can say that
# / something was so from a release until the same one, or that a message read two ways until one release. Neither was ever so.
# / A sentence that names an advisory or a nonconformance report & dates something, as from a release or until one, names the
# / release that corrected it, as the changelogs say. Where the record stands alone after a sentence, that sentence is judged.
# / A mark names a release there was, from v5.1.8, wherever the tree carries ENGINE_CHANGELOG.txt to say which there were. One from
# / before v4.3.1 is of the history canon shares with HRConvert2, which that file does not hold, & one of another product's has its
# / name before it. An approval record's words are the register's, which names the release of the application it was given for. Until
# / v5.1.8 two marks of HRConvert2's read as canon's. Purple_Team NCR-0070.
# / It cannot see a wrong mark that gives no interval & names no record, or a sentence that was true of the application &
# / never of this. Only reading each line beside what was there before it finds those.
def check_marks(root, paths, markdown, report):
    corrected = corrected_by(root)
    released = releases_there_were(root)
    faults = 0
    for path in paths + markdown:
        if is_record(path):
            continue
        name = os.path.relpath(path)
        for text, starts in paragraphs(read_lines(path)):
            def line_of(position):
                return str([number for offset, number in starts if offset <= position][-1])
            for found in re.finditer(r'\b(?:from|since|until|before|as of) (v\d+\.\d+\.\d+)(?![\w-]|\.\w)', text, re.I):
                if released and not name.endswith('DEPENDENCY_APPROVALS.txt') and (4, 3, 1) <= release_parts(found.group(1)) <= released[-1] and release_parts(found.group(1)) not in released:
                    report('MARKS', name + ':' + line_of(found.start()) + ' dates something by ' + found.group(1)
                           + ', & no entry of a changelog here is that release. Name the product whose release it is, or the release that did it here')
                    faults += 1
            for found in re.finditer(r'\b[Ff]rom (v\d+\.\d+(?:\.\d+)?)(?: [^,;&.]*?)? until (v\d+\.\d+(?:\.\d+)?|then)\b', text):
                before = releases_named(text[:found.start()])
                until = found.group(2) if found.group(2) != 'then' else (before[-1] if before else '')
                if until == found.group(1):
                    report('MARKS', name + ':' + line_of(found.start(1)) + ' says something was so from ' + until + ' until ' + until
                           + '. Say what was so before that release & what is so from it')
                    faults += 1
            read_until = set()
            for found in re.finditer(r'\bUntil (v\d+\.\d+(?:\.\d+)?) this read\b', text):
                if found.group(1) in read_until:
                    report('MARKS', name + ':' + line_of(found.start()) + ' gives a second text this read until ' + found.group(1)
                           + '. Keep the one that release replaced')
                    faults += 1
                read_until.add(found.group(1))
            previous = ''
            position = 0
            for sentence in re.split(r'(?<=[.!?]) +(?=[A-Z(<&-])', text):
                records = re.findall(RECORD_ID, sentence)
                alone = re.sub(RECORD_ID + r'|Purple_Team|[\s&,.()]', '', sentence) == ''
                named = re.findall(r'\b(?:from|since|until|in) (v\d+\.\d+(?:\.\d+)?)\b', previous if alone else sentence, re.I)
                for record in dict.fromkeys(records):
                    if named and record in corrected and not corrected[record] & set(named):
                        report('MARKS', name + ':' + line_of(text.find(sentence, position)) + ' names ' + record + ' beside ' + ' & '.join(dict.fromkeys(named))
                               + ', & the changelog has ' + ' & '.join(sorted(corrected[record])) + ' correct it')
                        faults += 1
                position = text.find(sentence, position)
                previous = sentence
    return faults


# / -----------------------------------------------------------------------------------
# / A function to leave exactly one blank line between two sections.
# / Accepts a document's lines & the index of its header's closing rule. Returns the lines.
# / It reads the file the way the section check does, so a rule is an opening rule only
# / where the section check would call it one. Text between two sections is left where it
# / is with the blank lines around it, because moving it is a decision about what it says.
def collapse_gaps(lines, closing):
    repaired = lines[:closing + 1]
    inside = False
    blanks = 0
    for index in range(closing + 1, len(lines)):
        line = lines[index]
        if is_rule(line) and inside:
            repaired.append(line)
            inside = False
            blanks = 0
        elif is_rule(line):
            repaired.extend(['', line])
            inside = True
            blanks = 0
        elif inside:
            repaired.append(line)
        elif line.strip() == '':
            blanks += 1
        else:
            repaired.extend([''] * blanks + [line])
            inside = lost_its_rules(lines, index)
            blanks = 0
    return repaired + [''] * blanks


# / -----------------------------------------------------------------------------------
# / A function to make the repairs that cannot change what a document says.
# / Accepts the documents. Returns the number of files it rewrote.
# / Trailing whitespace goes, except a markdown line break, & a file drawn with 160 dashes
# / gets exactly one blank line between two sections. ERROR_DESCRIPTIONS.txt keeps two
# / between entries. A file's last line is left ending however it ended. The changelog is
# / never written.
def repair(paths, markdown):
    rewritten = 0
    for path in paths + markdown:
        if is_record(path):
            continue
        original = open(path, encoding='utf-8').read()
        ends_with_newline = original.endswith('\n')
        lines = original.split('\n')
        if ends_with_newline:
            lines = lines[:-1]
        lines = [line if (path in markdown and is_line_break(line)) else line.rstrip() for line in lines]
        closing = header_end(lines) if lines and lines[0] == RULE and path not in markdown else None
        if closing is not None and os.path.basename(path) != 'ERROR_DESCRIPTIONS.txt':
            lines = collapse_gaps(lines, closing)
        text = '\n'.join(lines) + ('\n' if ends_with_newline else '')
        if text != original:
            open(path, 'w', encoding='utf-8').write(text)
            rewritten += 1
    return rewritten


# / -----------------------------------------------------------------------------------
# / The main logic. Every check runs & the total decides the exit code.
def main():
    quiet = '--quiet' in sys.argv
    root = os.getcwd()
    # / The entry point the contract names, read as text as the code checkers read it, & app.php where it names none.
    contract = os.path.join(root, 'Resources', 'Contract', 'app-engine-config.php')
    declared = re.search(r"^\$EngineEntryPoint\s*=\s*'([^']+)'\s*;", open(contract, encoding='utf-8', errors='replace').read() if os.path.exists(contract) else '', re.M)
    entry_point = os.path.basename(declared.group(1).strip()) if declared else 'app.php'
    if not os.path.exists(os.path.join(root, entry_point)):
        print('Run this from the installation root, beside ' + entry_point + ', the entry point Resources/Contract/app-engine-config.php names.')
        return 2
    paths, markdown = documents(root)
    findings = []

    def report(kind, message):
        findings.append(kind)
        if not quiet:
            print('  ' + kind.ljust(9) + message)

    checks = (
        ('header', 'every plain text file opens with the standard header', lambda: check_header(paths, report)),
        ('sections', 'every section is a rule, a title, a body & a rule', lambda: check_sections(paths, report)),
        ('whitespace', 'no trailing whitespace & no three blank lines together', lambda: check_whitespace(paths, markdown, report)),
        ('entries', 'ERROR_DESCRIPTIONS.txt holds one true entry per number, in order', lambda: check_entries(root, report)),
        ('messages', 'every message the code raises is one documented under its number', lambda: check_messages(root, report)),
        ('names', 'every function & setting a document names still exists', lambda: check_names(root, paths, markdown, report)),
        ('marks', 'no mark says what no release did', lambda: check_marks(root, paths, markdown, report)))
    if '--list' in sys.argv:
        print('Checks, in the order they run.')
        for name, description, runner in checks:
            print('  ' + name.ljust(12) + description)
        print()
        print('Run one with --only <name>. Repair whitespace & the gaps between sections with --fix.')
        return 0
    if '--fix' in sys.argv:
        print('Rewrote ' + str(repair(paths, markdown)) + ' file(s). Run again without --fix to see what is left.')
        return 0
    wanted = ''
    if '--only' in sys.argv:
        position = sys.argv.index('--only')
        wanted = sys.argv[position + 1] if position + 1 < len(sys.argv) else ''
        if wanted not in [name for name, description, runner in checks]:
            print('There is no check called ' + repr(wanted) + '. Run --list to see them.')
            return 2
    if not quiet:
        print('Checking ' + str(len(paths)) + ' plain text & ' + str(len(markdown)) + ' markdown documents under ' + root + '.')
        print()
    total = 0
    for name, description, runner in checks:
        if wanted == '' or name == wanted:
            total += runner()
    if not quiet:
        print()
        if total == 0:
            print('Every check passed.')
        else:
            for kind in sorted(set(findings)):
                print('  ' + str(findings.count(kind)).rjust(4) + '  ' + kind)
            print()
            print(str(total) + ' finding(s).')
    return 0 if total == 0 else 1


if __name__ == '__main__':
    sys.exit(main())
