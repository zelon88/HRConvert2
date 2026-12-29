#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / COPYRIGHT INFORMATION ...
# / HRProprietary Engine, Copyright on 10/30/2026 by Justin Grimes, www.github.com/zelon88
# /
# / LICENSE INFORMATION ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / FILE INFORMATION ...
# / v5.1.8.
# / This file writes the two documents that ship beside every pipeline. The dependency
# / approval record, & the README that introduces the pipeline & lists what it depends on.
# /
# / A pipeline is detachable, so the record of what its dependencies are & whether they have
# / been audited travels with it rather than living in one central file somebody has to be
# / told about. Each pipeline folder gets a DEPENDENCY_APPROVALS.txt. Dependencies that
# / belong to the application rather than to any one pipeline get the record in Documentation.
# /
# / THE MANIFEST IS THE ONLY SOURCE OF FACTS.
# / Every factual field in a record is read from the dependency manifest, so a record cannot
# / drift from it. Re-run this after changing the manifest. It has two halves from v4.2.4, the
# / Engine's, Resources/Engine/depends.php, & the application's, Resources/Contract/depends.php,
# / & both are read, the Engine's first, as the Engine reads them. Each record names its half.
# / Programs, the other programs an entry says the application runs, is a fact from v4.3.4, because which programs
# / run is what an audit approves as much as which package brings them.
# /
# / THIS TOOL NEVER ANSWERS AN AUDIT QUESTION.
# / It writes the questions & leaves them unanswered. An answer is a judgement a person makes
# / & records here. A refresh keeps every answer that is already written.
# /
# / A record is a document like every other one in this project, so it opens with the same
# / file header & is laid out in the same sections, one per dependency.
# / An approval may carry notes or conditions, such as the configuration it was approved
# / under. That field may run over several lines. A line indented to the value column with no
# / label of its own continues the field above it, & a refresh keeps every line of it.
# /
# / THE ENGINE READS EVERY RECORD TOO, FROM v5.1.0.
# / Its Dependency Core reads Status & Expires on, & judges each approval current, lapsed, unaudited or invalid, for -v,
# / --setup --check-depends, a pipeline that runs on a lapsed approval & --Require Current Dependency Approvals--.
# / approval_state() below is that judgement, & --check reports from it. --states prints it for every section of every record named,
# / so the Engine's reading can be held to this one. Two readers written in two languages that agree are probably both right.
# /
# / Usage.
# /   python3 engine-approvals.py              Write any record that does not exist yet.
# /   python3 engine-approvals.py --refresh    Rewrite the facts & keep the answers.
# /   python3 engine-approvals.py --check      Report gaps & expiries. Exit 1 on a finding.
# /   python3 engine-approvals.py --readme     Rewrite every pipeline README.md.
# /   --refresh & --readme leave a record or a README as it is where it names a dependency this tree's manifest does not hold, & say so.
# /   python3 engine-approvals.py --states [RECORD ...]
# /                                                Print the state of every approval in each record named, or in every record
# /                                                this tree should hold, as the Engine judges it, one JSON list a line.
# /   python3 engine-approvals.py --help       Print this.
# /   It takes one of these at a time, from v5.1.8. An argument it does not know prints the usage, writes nothing & exits 2.
# /
# / A README holds no judgement & nothing a person writes, so it is rewritten every time
# / rather than merged. An approval record is the opposite & is merged.
# / -----------------------------------------------------------------------------------

import os
import re
import sys
import json
import datetime

# / The version every record is written with. It moves only when what this writes into a record does, so a release that changes
# / how a record is read or checked & not how one is written leaves every record as it was.
TOOL_VERSION = 'v5.1.8'
# / The rule every document in Documentation is drawn with.
RULE = '-' * 160
UNANSWERED = 'NOT YET ANSWERED'
UNAUDITED = 'NOT YET AUDITED'
# / The date the approval records first shipped. It is fixed rather than today's date, so a
# / refresh that changes no fact changes no line of a record either.
COPYRIGHT_DATE = '10/30/2026'
# / Every label is padded to this width, so every value starts in the same column.
# / The longest label is question 1f, at forty four characters. The value column sat at
# / forty four until v4.0.0, so that one label ran straight into its value, & an answer
# / written beside it had no gap a refresh could read & was lost on the next refresh.
LABEL_WIDTH = 46
# / A continuation line of a field is indented to the value column.
VALUE_INDENT = ' ' * (4 + LABEL_WIDTH)

# / -----------------------------------------------------------------------------------
# / The audit questions, copied from ABOUT_DEPENDENCIES.txt so the record asks exactly what
# / the procedure asks. The code in front of each one is what the spreadsheet column is
# / called, so a cell & a line in this record are the same question.
# / -----------------------------------------------------------------------------------
QUESTIONS = (
    ('1a', 'Security design is amenable to ours'),
    ('1b', 'Recent CVEs, issues or exploits'),
    ('1c', 'Development activity & breakage risk'),
    ('1d', 'What it needs to function'),
    ('1e', 'Can it be sandboxed or isolated'),
    ('1f', 'Security options & hardened configuration'),
    ('1g', 'Could another dependency do this better'),
    ('1h', 'Origin & supply chain risk'),
    ('1i', 'Dependency traps for existing installs'),
    ('2a', 'System package versus a source build'),
    ('2b', 'Build flags, libraries & features'),
    ('2c', 'Minimum version & version edge cases'),
    ('2d', 'Licensing implications of the build'),
    ('3a', 'Distribution method'),
    ('3b', 'Download source used'),
    ('3c', 'How an installer obtains this version'),
    ('3d', 'Inspection of any bundled binary or code'),
    ('3e', 'Sanity check of the build system'),
    ('3f', 'Build script provided'))

RECORD_FIELDS = (
    ('Status', UNAUDITED),
    ('Approved on', UNAUDITED),
    ('Expires on', UNAUDITED),
    ('Audited by', UNAUDITED),
    ('Audit outcome', UNAUDITED),
    ('Notes or Conditions', UNAUDITED))

# / The labels a person writes answers against. Anything else in a record is a manifest fact
# / & is rewritten from the manifest, so it is never read back as an answer.
ANSWER_LABELS = set([label for label, default in RECORD_FIELDS] + [code + ' ' + question for code, question in QUESTIONS])
# / Longest first, so a label is never mistaken for a shorter one it begins with.
LABELS_LONGEST_FIRST = sorted(ANSWER_LABELS, key=len, reverse=True)
# / The formats a date may be written in. M/D/YYYY is how the changelog writes a date, so a
# / record may use it too. A date written with slashes is always read month first.
DATE_FORMATS = ('%Y-%m-%d', '%m/%d/%Y')
# / An audited dependency fills in Approved on, Expires on & Audited by, & each of them & Status holds a single line, from v5.1.0
# / as approval_state() & check_approval() say. Audit outcome & Notes or Conditions may be left empty or run across several lines.
# / An expiry that begins with this is exempt from the calendar. An owned dependency uses it.
NO_EXPIRY = 'NOT APPLICABLE'
# / The statuses that approve a dependency, from v5.1.0. Any other status a person writes approves nothing, & --check says so.
APPROVING_STATUSES = ('ADOPTED', 'OWNED')
# / The section every record opens with, which says what the record covers & is no dependency's.
ABOUT_SECTION = 'About This Record'
# / The month the renewal window opens in, from v5.1.8. An approval given from then on counts for the whole of the year ahead.
RENEWAL_MONTH = 11

# / What --help prints, & what an argument this does not know is answered with, from v5.1.8.
USAGE = '''Usage: python3 Documentation/Build/engine-approvals.py [OPTION]
  Writes any dependency approval record that does not exist yet, where no option is given.
  --refresh              Rewrite the facts in every record & keep the answers.
  --check                Report gaps & expiries, & write nothing. Exits 1 on a finding.
  --readme               Rewrite every pipeline README.md.
  --states [RECORD ...]  Print the state of every approval, as the Engine judges it, & write nothing.
  --help                 Print this & write nothing.'''
MODES = ('--refresh', '--check', '--readme', '--states')

# / A subsystem that belongs to the application rather than to any single pipeline. These are
# / recorded once in Documentation rather than repeated in every pipeline folder.
# / Encryption is the Engine's, from v5.1.0, whose Encryption Core needs PHP's sodium extension whatever pipeline runs.
APPLICATION_SUBSYSTEMS = ('Core', 'Updates', 'Resource Awareness', 'Sandbox', 'Encryption')

# / Bubblewrap is the exception to the rule above. It is a Sandbox dependency, & every
# / pipeline that isolates a command genuinely cannot run without it, so it is recorded with
# / each of those pipelines as well as with the application.
SANDBOX_DEPENDENCY = 'Bubblewrap'


# / -----------------------------------------------------------------------------------
# / A function to read every dependency record out of the manifest, both halves of it.
# / Accepts the tree root. Returns a dictionary keyed by dependency name.
# / The manifest is PHP, & it is read as text rather than executed, for the same reason the
# / core reads a component version as text. A manifest broken enough to need reading is a
# / manifest nobody should execute to find out.
# / The Engine's half is read first, & a name the application's half repeats is the Engine's,
# / as verifyDependsManifest() decides. Each record keeps the half it came from as File.
# / A half that is not there is read as one declaring nothing.
# / -----------------------------------------------------------------------------------
def read_manifest(root):
    entries = {}
    for half in (os.path.join('Resources', 'Engine', 'depends.php'), os.path.join('Resources', 'Contract', 'depends.php')):
        path = os.path.join(root, half)
        if not os.path.exists(path):
            continue
        for name, record in read_manifest_half(path).items():
            if name in entries:
                continue
            record['File'] = half.replace(os.sep, '/')
            entries[name] = record
    return entries


# / -----------------------------------------------------------------------------------
# / A function to read every dependency record out of one half of the manifest.
# / Accepts the path of the half. Returns a dictionary keyed by dependency name, in the order written.
# / -----------------------------------------------------------------------------------
def read_manifest_half(path):
    text = open(path, encoding='utf-8', errors='replace').read()
    starts = [match.start() for match in re.finditer(r"array\('Name'\s*=>", text)]
    entries = {}
    for index, start in enumerate(starts):
        finish = starts[index + 1] if index + 1 < len(starts) else len(text)
        block = text[start:finish]
        record = {}
        for field in ('Name', 'Binary', 'Type', 'Package', 'MinimumVersion', 'VersionCommand',
                      'Subsystem', 'License', 'Source', 'Purpose'):
            found = re.search(r"'" + field + r"'\s*=>\s*'((?:[^'\\]|\\.)*)'", block)
            record[field] = found.group(1).replace("\\'", "'") if found else ''
        record['Programs'] = read_programs(block)
        required = re.search(r"'Required'\s*=>\s*(TRUE|FALSE)", block)
        record['Required'] = 'YES' if (required and required.group(1) == 'TRUE') else 'NO'
        requires = re.search(r"'Requires'\s*=>\s*array\(([^)]*)\)", block)
        record['Requires'] = ', '.join(re.findall(r"'([^']+)'", requires.group(1))) if requires else ''
        entries[record['Name']] = record
    return entries


# / -----------------------------------------------------------------------------------
# / A function to read the Programs an entry declares, from v4.3.4.
# / Accepts the text of one entry. Returns them as text, comma separated, with names any one of which will do
# / joined by or, or an empty string where the entry declares none.
# / An item is a name or an array of names, so the array is read by its brackets rather than to the first one that closes.
# / -----------------------------------------------------------------------------------
def read_programs(block):
    found = re.search(r"'Programs'\s*=>\s*array\(", block)
    if not found:
        return ''
    depth = 1
    position = found.end()
    while position < len(block) and depth > 0:
        if block[position] == '(':
            depth += 1
        elif block[position] == ')':
            depth -= 1
        position += 1
    inner = block[found.end():position - 1]
    items = []
    for group, name in re.findall(r"array\(([^)]*)\)|'([^']+)'", inner):
        members = re.findall(r"'([^']+)'", group) if group else [name]
        if members:
            items.append(' or '.join(members))
    return ', '.join(items)


# / -----------------------------------------------------------------------------------
# / A function to work out which dependencies a pipeline actually uses.
# / Accepts the pipeline folder & the manifest. Returns the dependency names, sorted.
# / Three sources are combined, because no single one is complete.
# / The code is the ground truth for a tool the pipeline asks for by name.
# / A pipeline that isolates a command depends on Bubblewrap whether it names it or not.
# / The subsystem catches a dependency the pipeline reaches through a shared module or an
# / interpreter rather than through verifiedToolPath, such as trimesh in the Model pipeline.
# / -----------------------------------------------------------------------------------
def dependencies_for_pipeline(folder, manifest, subsystem, declared):
    found = set()
    # / A pipeline that names its own dependencies is believed before anything is inferred.
    for name in declared:
        if name in manifest:
            found.add(name)
    for walked, directories, names in os.walk(folder):
        for name in names:
            if not name.endswith('.php'):
                continue
            text = open(os.path.join(walked, name), encoding='utf-8', errors='replace').read()
            for called in re.findall(r"verifiedToolPath\('([^']+)'\)", text):
                if called in manifest:
                    found.add(called)
            if 'sandboxCommand(' in text and SANDBOX_DEPENDENCY in manifest:
                found.add(SANDBOX_DEPENDENCY)
    if subsystem and subsystem not in APPLICATION_SUBSYSTEMS:
        for name, record in manifest.items():
            if record['Subsystem'] == subsystem:
                found.add(name)
    return sorted(found)


# / -----------------------------------------------------------------------------------
# / A function to read what a pipeline declares about itself.
# / Accepts the path to a pipelineConfig.php. Returns the declarations as a dictionary.
# / The file is read as text rather than executed, for the same reason every other component
# / is. A configuration broken enough to need reading is one nobody should execute to find out.
# / -----------------------------------------------------------------------------------
def read_pipeline_config(path):
    text = open(path, encoding='utf-8', errors='replace').read()
    facts = {}
    for field in ('PipelineVersion', 'PipelineKind', 'PipelineFamily', 'PipelineDisplayName',
                  'PipelineEntryPoint', 'PipelineSubsystem'):
        found = re.search(r'\$' + field + r"\s*=\s*'([^']*)'", text)
        facts[field] = found.group(1) if found else ''
    for field in ('Input', 'Output'):
        block = re.search(r"'" + field + r"'\s*=>\s*array\((.*?)\)", text, re.S)
        facts[field] = re.findall(r"'([^']+)'", block.group(1)) if block else []
    usage = re.search(r"\$PipelineUsage\s*=\s*array\(([^)]*)\)", text)
    facts['Usage'] = re.findall(r"'([^']+)'", usage.group(1)) if usage else []
    # / What the pipeline cannot run without, from v4.2.1. An entry is a name, or an array of names any one of which will do.
    # / A group is read whole, so the names inside an array are never read again as entries of their own.
    required = re.search(r"\$PipelineRequiredDependencies\s*=\s*array\((.*?)\);", text, re.S)
    facts['Required'] = []
    if required:
        for group, name in re.findall(r"array\(([^)]*)\)|'([^']+)'", required.group(1)):
            members = re.findall(r"'([^']+)'", group) if group else [name]
            if members:
                facts['Required'].append(members)
    return facts


# / -----------------------------------------------------------------------------------
# / A function to describe a pipeline in one sentence, from what it declares.
# / Accepts the declarations. Returns the sentence.
# / Nothing here is invented. A pipeline that declares formats is described by its formats,
# / & one that declares none is described by its kind, because that is all there is to say.
# / An operation is described by what makes it one, which is that it takes a selection.
# / -----------------------------------------------------------------------------------
def describe_pipeline(facts):
    kind = facts['PipelineKind']
    name = facts['PipelineDisplayName'] or facts['PipelineFamily']
    if kind == 'conversion' and facts['Input'] and facts['Output']:
        return ('The ' + name + ' pipeline converts files. It accepts ' + str(len(facts['Input']))
                + ' input format(s) & produces ' + str(len(facts['Output'])) + ' output format(s).')
    if kind == 'scanner':
        return 'The ' + name + ' pipeline examines a file rather than converting it. It reports what it finds & converts nothing.'
    if kind == 'file':
        return 'The ' + name + ' pipeline performs operations that do not depend on what is inside a file.'
    if kind == 'operation':
        return 'The ' + name + ' pipeline is an operation. It takes a selection of files at once & decides what to do with each one.'
    # / The article follows the kind's first letter, because a kind is any word a declaration gives.
    kind = kind or 'pipeline'
    return 'The ' + name + ' pipeline is ' + ('an ' if kind[0].lower() in 'aeiou' else 'a ') + kind + ' pipeline.'


# / -----------------------------------------------------------------------------------
# / A function to render a pipeline README.
# / Accepts the folder name, the declarations, the dependency names & the manifest.
# / Returns the file as text.
# / -----------------------------------------------------------------------------------
def render_readme(folder, facts, names, manifest):
    title = facts['PipelineDisplayName'] or folder
    lines = ['# The ' + title + ' pipeline',
             '',
             describe_pipeline(facts),
             '',
             'This file is written by `Documentation/Build/engine-approvals.py --readme`.',
             'It is rewritten from the pipeline\'s own declarations & from the dependency manifest,',
             'so it cannot drift from either. Do not edit it by hand.',
             '',
             '## What it declares',
             '']
    for label, value in (('Version', facts['PipelineVersion']), ('Kind', facts['PipelineKind']),
                         ('Family', facts['PipelineFamily']), ('Entry point', facts['PipelineEntryPoint']),
                         ('Subsystem', facts['PipelineSubsystem']),
                         ('Available to', ', '.join(facts['Usage']) or 'every surface')):
        lines.append('- **' + label + '** ' + (value or '-'))
    # / A pipeline is offered only where what it cannot run without is installed, so the README says what that is.
    if facts['Required']:
        needed = [' or '.join(group) for group in facts['Required']]
        lines.append('- **Offered where** ' + (', '.join(needed[:-1]) + ' & ' if len(needed) > 1 else '') + needed[-1]
                     + (' is' if len(needed) == 1 else ' are') + ' installed')
    if facts['Input'] or facts['Output']:
        lines.append('')
        lines.append('## Formats')
        lines.append('')
        if facts['Input']:
            lines.append('**Accepts** ' + ', '.join(facts['Input']))
            lines.append('')
        if facts['Output']:
            lines.append('**Produces** ' + ', '.join(facts['Output']))
    lines.append('')
    lines.append('## Dependencies')
    lines.append('')
    if not names:
        lines.append('This pipeline uses no dependency outside the application itself.')
    else:
        for name in names:
            record = manifest[name]
            needed = 'required' if record['Required'] == 'YES' else 'optional'
            minimum = (', ' + record['MinimumVersion'] + ' or newer') if record['MinimumVersion'] else ''
            lines.append('- **' + name + '** (' + needed + minimum + ', ' + (record['License'] or 'license not stated') + '). '
                         + (record['Purpose'] or 'No purpose is recorded in the manifest.'))
    lines.append('')
    lines.append('## Approval')
    lines.append('')
    lines.append('`DEPENDENCY_APPROVALS.txt` beside this file is the official record for every')
    lines.append('dependency listed above. It holds the approval status, the approval & expiry dates,')
    lines.append('& the audit answers. That record is authoritative & this README is a summary of it.')
    lines.append('')
    lines.append('The procedure behind it is `Documentation/ABOUT_DEPENDENCIES.txt`.')
    lines.append('')
    return '\n'.join(lines)


# / -----------------------------------------------------------------------------------
# / A function to read the answers out of a record that already exists.
# / Accepts a path. Returns a dictionary of dependency name to field label to answer.
# / Only an answer that has been written is returned. A placeholder is not an answer & is
# / left out, so a refresh that finds nothing answered writes a fresh scaffold.
# / A manifest fact is not an answer either & is never returned. Until v4.0.0 every fact
# / line was read back as one, which did no harm only because nothing asked for it.
# / A line indented to the value column with no label continues the answer above it, so a
# / note written over several lines survives a refresh whole.
# / -----------------------------------------------------------------------------------
def read_existing_answers(path):
    answers = {}
    if not os.path.exists(path):
        return answers
    current = None
    continuing = None
    for line in open(path, encoding='utf-8', errors='replace').read().split('\n'):
        stripped = line.strip()
        # / A rule line is made only of dashes. It looks exactly like a heading & is not one.
        # / Reading it as a heading filed every answer under it & lost them on the next refresh.
        if stripped and set(stripped) == set('-'):
            continuing = None
            continue
        heading = re.match(r'^--(.+)--$', stripped)
        if heading:
            current = heading.group(1).strip()
            continuing = None
            continue
        if current is None:
            continue
        # / A continuation is told apart by its indentation alone, because the text of a
        # / note may contain anything, two spaces in a row included. It is indented deeper
        # / than any label, which is written four spaces in. A record written before v4.0.0
        # / put its values two columns further left, so the depth is not one exact column.
        indent = len(line) - len(line.lstrip(' '))
        if continuing is not None and stripped and indent >= 20:
            answers[current][continuing] += '\n' + stripped
            continue
        continuing = None
        if indent < 2 or not stripped:
            continue
        # / A label is found by its name rather than by the gap after it. A label that
        # / filled its column ran straight into its value, & an answer written there had no
        # / gap to read & was lost on every refresh. The case of a label is not judged.
        label = next((known for known in LABELS_LONGEST_FIRST if stripped.lower().startswith(known.lower())), None)
        if label is None:
            continue
        value = stripped[len(label):].strip()
        if value in ('', UNANSWERED, UNAUDITED):
            continue
        answers.setdefault(current, {})[label] = value
        continuing = label
    return answers


# / -----------------------------------------------------------------------------------
# / A function to read the sections a record holds, from v5.1.0.
# / Accepts a path. Returns whether it is a record, & the name of each section but About This Record, once each, in the order written.
# / A section is a heading, as read_existing_answers() finds one, whether or not anything is written beneath it. A file that holds
# / no About This Record is not a record, because this tool writes that section first in every one, & the Engine reads it as one
# / that approves nothing.
# / -----------------------------------------------------------------------------------
def read_sections(path):
    names = []
    found_about = False
    if not os.path.exists(path):
        return False, names
    for line in open(path, encoding='utf-8', errors='replace').read().split('\n'):
        stripped = line.strip()
        if stripped and set(stripped) == set('-'):
            continue
        heading = re.match(r'^--(.+)--$', stripped)
        if not heading:
            continue
        name = heading.group(1).strip()
        if name == ABOUT_SECTION:
            found_about = True
        elif name not in names:
            names.append(name)
    return found_about, names


# / -----------------------------------------------------------------------------------
# / A function to render one labelled field, over as many lines as its value holds.
# / Accepts the label & the value. Returns the lines.
# / -----------------------------------------------------------------------------------
def render_field(label, value):
    parts = str(value).split('\n')
    lines = ['    ' + label.ljust(LABEL_WIDTH) + parts[0]]
    for part in parts[1:]:
        lines.append(VALUE_INDENT + part)
    return lines


# / -----------------------------------------------------------------------------------
# / A function to render one dependency as a section of the record.
# / Accepts the manifest record & any answers already written. Returns the lines.
# / -----------------------------------------------------------------------------------
def render_dependency(record, answers):
    lines = ['', RULE, '--' + record['Name'] + '--', '', '  Approval record']
    for label, default in RECORD_FIELDS:
        lines.extend(render_field(label, answers.get(label, default)))
    lines.append('')
    lines.append('  Manifest facts, read from ' + record.get('File', 'Resources/Contract/depends.php'))
    for label, key in (('Binary', 'Binary'), ('Programs', 'Programs'), ('Install type', 'Type'), ('Package', 'Package'),
                       ('Minimum version', 'MinimumVersion'), ('Required', 'Required'),
                       ('Subsystem', 'Subsystem'), ('License', 'License'),
                       ('Depends on', 'Requires'), ('Source', 'Source'), ('Purpose', 'Purpose')):
        lines.extend(render_field(label, record.get(key) or '-'))
    lines.append('')
    lines.append('  Audit answers. Every one is a judgement a person records here.')
    for code, question in QUESTIONS:
        lines.extend(render_field(code + ' ' + question, answers.get(code + ' ' + question, UNANSWERED)))
    lines.append(RULE)
    return lines


# / -----------------------------------------------------------------------------------
# / A function to render the file header every document in this project carries.
# / Accepts what the record is for, such as the Archive pipeline. Returns the lines.
# / -----------------------------------------------------------------------------------
def render_header(subject):
    return [RULE,
            'COPYRIGHT INFORMATION ...',
            'HRProprietary Engine, Copyright on ' + COPYRIGHT_DATE + ' by Justin Grimes, www.github.com/zelon88',
            '',
            'LICENSE INFORMATION ...',
            'This project is protected by the GNU GPLv3 Open-Source license.',
            'https://www.gnu.org/licenses/gpl-3.0.html',
            '',
            'APPLICATION INFORMATION ...',
            'The HRProprietary Engine provides a coherent application environment. It is bundled with an application rather than installed beside one.',
            '',
            'FILE INFORMATION ...',
            TOOL_VERSION + '.',
            'This plain text file is the dependency approval record for ' + subject + '.',
            'It is written by Documentation/Build/engine-approvals.py. Every factual field is read from the dependency manifest & is rewritten by that tool. Every audit answer & every note is written by a person & is kept across a refresh.',
            'The procedure these questions come from is in Documentation/ABOUT_DEPENDENCIES.txt.',
            '',
            'HARDWARE REQUIREMENTS ...',
            'See the application\'s README, where its requirements are kept & checked.',
            '',
            'DEPENDENCY REQUIREMENTS ...',
            'The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine\'s half & the application\'s, & nothing else. Run  php convertCore.php -v  to see what this installation has.',
            '',
            '<3 Open-Source',
            RULE]


# / -----------------------------------------------------------------------------------
# / A function to render a whole record file.
# / Accepts the subject, the explanation, the dependency names, the manifest & the answers.
# / Returns the file as text.
# / The record opens with the standard header & a section saying what it covers, then holds
# / one section per dependency.
# / -----------------------------------------------------------------------------------
def render_file(subject, explanation, names, manifest, answers):
    lines = render_header(subject) + ['', RULE, '--About This Record--', '']
    # / A record with nothing in it says so instead of introducing a list that is empty.
    if names:
        lines.extend(explanation.split('\n'))
    else:
        lines.append('This pipeline uses no dependency outside the application itself.')
        lines.append('There is nothing here to audit. The dependencies the application needs to run at')
        lines.append('all are recorded in Documentation/DEPENDENCY_APPROVALS.txt.')
    lines.append(RULE)
    for name in names:
        lines.extend(render_dependency(manifest[name], answers.get(name, {})))
    return '\n'.join(lines) + '\n'


# / -----------------------------------------------------------------------------------
# / A function to work out every record this tree should hold.
# / Accepts the tree root. Returns a list of path, title, explanation & dependency names.
# / -----------------------------------------------------------------------------------
def plan_records(root):
    manifest = read_manifest(root)
    planned = []
    application = sorted(name for name, record in manifest.items()
                         if record['Subsystem'] in APPLICATION_SUBSYSTEMS)
    planned.append((os.path.join(root, 'Documentation', 'DEPENDENCY_APPROVALS.txt'),
                    'the application itself',
                    'These dependencies belong to the application rather than to any one pipeline. Removing\n'
                    'one does not disable a conversion type. It stops the application running at all, or\n'
                    'it removes a capability every pipeline relies on, such as the sandbox. Each section names\n'
                    'the half of the dependency manifest it is read from.',
                    application, manifest))
    pipelines = os.path.join(root, 'Resources', 'Pipelines')
    for folder in sorted(os.listdir(pipelines)):
        full = os.path.join(pipelines, folder)
        config = os.path.join(full, 'pipelineConfig.php')
        # / A parked pipeline is passed over by name, from v5.1.7, because nothing in Resources/Pipelines/UNAPPROVED runs.
        if folder == 'UNAPPROVED' or not os.path.isdir(full) or not os.path.exists(config):
            continue
        text = open(config, encoding='utf-8', errors='replace').read()
        subsystem = re.search(r"\$PipelineSubsystem\s*=\s*'([^']*)'", text)
        display = re.search(r"\$PipelineDisplayName\s*=\s*'([^']*)'", text)
        declaration = re.search(r"\$PipelineDependencies\s*=\s*array\(([^)]*)\)", text)
        declared = re.findall(r"'([^']+)'", declaration.group(1)) if declaration else []
        names = dependencies_for_pipeline(full, manifest, subsystem.group(1) if subsystem else '', declared)
        planned.append((os.path.join(full, 'DEPENDENCY_APPROVALS.txt'),
                        'the ' + (display.group(1) if display else folder) + ' pipeline',
                        'These are the dependencies this pipeline uses. The list is worked out from the\n'
                        'tools the pipeline asks for by name, from whether it isolates a command, & from the\n'
                        'subsystem it declares. A pipeline is detachable, so this record travels with it.',
                        names, manifest))
    return planned


# / -----------------------------------------------------------------------------------
# / A function to read a date written in any accepted format.
# / Accepts the date as written. Returns the date, or None when no accepted format reads it.
# / A date is written in the digits 0 to 9, from v5.1.0. strptime() reads a digit of any script, & the Engine reads those ten
# / alone, so a date in another script's digits is one neither reads.
# / -----------------------------------------------------------------------------------
def read_date(written):
    if not written.isascii():
        return None
    for form in DATE_FORMATS:
        try:
            return datetime.datetime.strptime(written, form).date()
        except ValueError:
            continue
    return None


# / -----------------------------------------------------------------------------------
# / A function to give the day an approval is judged on, from v5.1.8.
# / Accepts nothing. Returns today's date in UTC, wherever this runs, which is the date the Engine's approvalsToday() gives.
# / Until v5.1.8 this asked the host for its local date & the Engine asked PHP for its own, so the two lapsed an approval hours apart.
# / -----------------------------------------------------------------------------------
def approvals_today():
    return datetime.datetime.now(datetime.timezone.utc).date()


# / -----------------------------------------------------------------------------------
# / A function to give the last day an approval may expire on, from v5.1.8.
# / Accepts the date the approval was given. Returns the date.
# / Every approval expires on a 1 January, so every dependency comes up for audit together. One given from November on is given in
# / the season the year ahead is audited in, so it may run to 1 January of the year after next. One given earlier may run to the next.
# / -----------------------------------------------------------------------------------
def latest_expiry(approved):
    year = approved.year + (2 if approved.month >= RENEWAL_MONTH else 1)
    return datetime.date(year, 1, 1) if year <= datetime.MAXYEAR else datetime.date.max


# / -----------------------------------------------------------------------------------
# / A function to judge one approval, from v5.1.0.
# / Accepts its answers & today's date. Returns its state, the word --check reports it with & the reason, in that order.
# / The state is one of four, & the Engine's approvalState() gives exactly the same one.
# /   current     ADOPTED or OWNED, in any case, & an expiry of today or later, or one that begins NOT APPLICABLE on an OWNED
# /               dependency. An approval holds through the day it expires on.
# /   lapsed      Its expiry is a date before today.
# /   unaudited   It has no status.
# /   invalid     Anything else, a status that approves nothing, an expiry missing, unreadable or NOT APPLICABLE on a dependency
# /               that is not OWNED, or either field written over more than one line.
# / The first that applies is the one returned, so an approval wrong two ways is reported for the first & then for the second.
# / -----------------------------------------------------------------------------------
def approval_state(written, today):
    status = written.get('Status', '')
    expires = written.get('Expires on', '')
    if not status:
        return 'unaudited', 'UNAUDITED', 'has no declared status'
    if '\n' in status:
        return 'invalid', 'MALFORMED', 'writes Status on more than one line. Check for a deleted label.'
    if status.upper() not in APPROVING_STATUSES:
        return 'invalid', 'INVALID', 'has the status ' + status + ', which approves nothing. A status is ADOPTED or OWNED.'
    if not expires:
        return 'invalid', 'INCOMPLETE', 'has a status but no Expires on'
    if '\n' in expires:
        return 'invalid', 'MALFORMED', 'writes Expires on on more than one line. Check for a deleted label.'
    if expires.upper().startswith(NO_EXPIRY):
        if status.upper() != 'OWNED':
            return 'invalid', 'OFFPOLICY', 'is ' + status + ' & says it never expires. Only an OWNED dependency is exempt from the calendar.'
        return 'current', '', ''
    when = read_date(expires)
    if when is None:
        return 'invalid', 'UNREADABLE', 'expires on "' + expires + '", which is neither YYYY-MM-DD nor M/D/YYYY'
    if when < today:
        return 'lapsed', 'EXPIRED', 'expired on ' + expires
    return 'current', '', ''


# / -----------------------------------------------------------------------------------
# / A function to check the approval fields of one audited dependency.
# / Accepts the record as shown, the dependency name, its answers & today's date.
# / Returns the number of findings. A single line field that runs onto a second line usually
# / means the label below it was deleted, so that value was read as a continuation.
# / -----------------------------------------------------------------------------------
def check_approval(shown, name, written, today):
    findings = 0
    # / Status & Expires on decide whether the approval is current, as the Engine reads it, so approval_state() judges both, from v5.1.0.
    state, finding, reason = approval_state(written, today)
    if state != 'current':
        print('  ' + finding.ljust(9) + ' ' + shown + ' :: ' + name + ' ' + reason)
        findings += 1
    # / The rest is the record's bookkeeping, which the Engine does not read.
    for field in ('Approved on', 'Audited by'):
        if '\n' in written.get(field, ''):
            print('  MALFORMED ' + shown + ' :: ' + name + ' writes ' + field + ' on more than one line. Check for a deleted label.')
            findings += 1
        elif field not in written:
            print('  INCOMPLETE ' + shown + ' :: ' + name + ' has a status but no ' + field)
            findings += 1
    value = written.get('Approved on', '')
    if value and '\n' not in value and read_date(value) is None:
        print('  UNREADABLE ' + shown + ' :: ' + name + ' approved on "' + value + '", which is neither YYYY-MM-DD nor M/D/YYYY')
        findings += 1
    # / An approval expires on a 1 January, no later than latest_expiry() says. An earlier one is a choice whoever gave it may make, as a
    # / final approval does, from v5.1.8. An expiry on any other day, or one that is over by the day it was given, is outside the policy.
    approved = read_date(written.get('Approved on', ''))
    expires = read_date(written.get('Expires on', ''))
    if approved is not None and expires is not None:
        latest = latest_expiry(approved)
        if (expires.month, expires.day) != (1, 1) or expires > latest or expires <= approved:
            print('  OFFPOLICY ' + shown + ' :: ' + name + ' expires on ' + written['Expires on'] + '. An approval given on ' + written['Approved on']
                  + ' expires on a 1 January after that, & no later than ' + latest.strftime('%m/%d/%Y') + '.')
            findings += 1
    return findings


# / -----------------------------------------------------------------------------------
# / A function to count the approvals --check could judge, from v5.1.8.
# / Accepts the planned records. Returns how many it judged & how many the records hold, in that order.
# / --check judges the dependencies this tree's manifest declares. A record may hold more, where the tree carries a pipeline it does not
# / accept, as the kit's Starter does, & those are judged nowhere here. So the two counts are said, & a part is never taken for the whole.
# / -----------------------------------------------------------------------------------
def count_judged(planned):
    judged = 0
    held = 0
    for path, title, explanation, names, manifest in planned:
        is_record, sections = read_sections(path)
        held += len(sections)
        judged += len([section for section in sections if section in names])
    return judged, held


# / -----------------------------------------------------------------------------------
# / A function to report what is missing or out of date without writing anything.
# / Accepts the planned records. Returns the number of findings.
# / An expiry that has passed is a finding. So is a date that cannot be read, since a date
# / nobody can parse cannot be checked against the calendar, & so is a required field left empty.
# / -----------------------------------------------------------------------------------
def check_records(planned):
    findings = 0
    today = approvals_today()
    for path, title, explanation, names, manifest in planned:
        shown = os.path.relpath(path)
        if not os.path.exists(path):
            print('  MISSING   ' + shown + ' has never been written')
            findings += 1
            continue
        answers = read_existing_answers(path)
        for name in names:
            written = answers.get(name, {})
            if 'Status' not in written:
                print('  UNAUDITED ' + shown + ' :: ' + name + ' has no declared status')
                findings += 1
                continue
            findings += check_approval(shown, name, written, today)
    return findings


# / -----------------------------------------------------------------------------------
# / A function to read what this was asked to do, from v5.1.8.
# / Accepts the arguments as they were given. Returns the option, the records named for --states & what is wrong, in that order.
# / The option is empty where none was given, which writes the records that are missing. That is why anything not understood is refused
# / before a file is looked at. Until v5.1.8 each option was looked for by name, & --help, which was not one, wrote records.
# / -----------------------------------------------------------------------------------
def read_arguments(arguments):
    if any(argument in ('-h', '--help') for argument in arguments):
        return '--help', [], ''
    if not arguments:
        return '', [], ''
    option = arguments[0]
    rest = arguments[1:]
    if option not in MODES:
        return '', [], 'does not know ' + option
    if option == '--states':
        unknown = [argument for argument in rest if argument.startswith('-')]
        return option, rest, ('does not know ' + unknown[0] + ' beside --states' if unknown else '')
    return option, [], ('takes nothing after ' + option + ', & was given ' + rest[0] if rest else '')


def main():
    option, named, problem = read_arguments(sys.argv[1:])
    if problem:
        print(os.path.basename(__file__) + ' ' + problem + '. Nothing was written.\n\n' + USAGE, file=sys.stderr)
        return 2
    if option == '--help':
        print(USAGE)
        return 0
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
    planned = plan_records(root)
    if option == '--states':
        # / The records named, or every record this tree should hold, & a line for each section of each, as a JSON list of the record,
        # / the dependency, the state & the expiry as written, because a value may hold anything, a tab or a second line included.
        # / A record that is not one is printed once, with no dependency & the state unread.
        today = approvals_today()
        for path in (named or [record[0] for record in planned]):
            is_record, names = read_sections(path)
            if not is_record:
                print(json.dumps([path, '', 'unread', '']))
                continue
            answers = read_existing_answers(path)
            for name in names:
                written = answers.get(name, {})
                print(json.dumps([path, name, approval_state(written, today)[0], written.get('Expires on', '')]))
        return 0
    if option == '--check':
        print('Checking ' + str(len(planned)) + ' dependency approval record(s) under ' + root + '.')
        print()
        findings = check_records(planned)
        judged, held = count_judged(planned)
        print()
        print('Judged ' + str(judged) + ' of the ' + str(held) + ' approval(s) these records hold, on ' + approvals_today().isoformat() + ' in UTC.')
        if judged < held:
            print('This tree\'s manifest declares no more of them, so ' + str(held - judged) + ' were not looked at. Check those from a tree whose manifest does.')
        if findings:
            print(str(findings) + ' finding(s). A finding is work to do, not a broken tree.')
        elif judged < held:
            print('No finding in what was judged.')
        else:
            print('No finding. Every record exists & nothing has expired.')
        return 1 if findings else 0
    if option == '--readme':
        manifest = read_manifest(root)
        pipelines = os.path.join(root, 'Resources', 'Pipelines')
        written = 0
        for folder in sorted(os.listdir(pipelines)):
            full = os.path.join(pipelines, folder)
            config = os.path.join(full, 'pipelineConfig.php')
            if folder == 'UNAPPROVED' or not os.path.isdir(full) or not os.path.exists(config):
                continue
            facts = read_pipeline_config(config)
            declaration = re.search(r"\$PipelineDependencies\s*=\s*array\(([^)]*)\)",
                                    open(config, encoding='utf-8', errors='replace').read())
            declared = re.findall(r"'([^']+)'", declaration.group(1)) if declaration else []
            # / A pipeline that declares a dependency this tree's manifest does not hold cannot be described here, from v5.1.0.
            # / Its README is left as it is, because one written here would leave that dependency out.
            undeclared = [name for name in declared if name not in manifest]
            if undeclared and os.path.exists(os.path.join(full, 'README.md')):
                print('Left ' + os.path.relpath(os.path.join(full, 'README.md'), root) + ' as it is, because this tree\'s manifest does not hold '
                      + ', '.join(undeclared) + '.')
                continue
            names = dependencies_for_pipeline(full, manifest, facts['PipelineSubsystem'], declared)
            open(os.path.join(full, 'README.md'), 'w', encoding='utf-8', newline='').write(
                render_readme(folder, facts, names, manifest))
            written += 1
        print('Wrote ' + str(written) + ' pipeline README(s).')
        return 0
    refresh = option == '--refresh'
    written = 0
    kept = 0
    for path, title, explanation, names, manifest in planned:
        if os.path.exists(path) and not refresh:
            kept += 1
            continue
        # / A record that names a dependency this tree's manifest does not hold is left as it is, from v5.1.0. That section's
        # / facts cannot be written here, & a record written here would drop it & the approval it holds. A tree that carries
        # / pipelines it does not accept, as the kit's Starter does, holds such records, & HRCloud3 lost 27 records' sections
        # / to a refresh that way. A record is refreshed where the manifest declares everything it names.
        if refresh and os.path.exists(path):
            is_record, recorded = read_sections(path)
            missing = [name for name in recorded if name not in manifest]
            if missing:
                print('Left ' + os.path.relpath(path, root) + ' as it is, because this tree\'s manifest does not hold ' + ', '.join(missing) + '.')
                kept += 1
                continue
        answers = read_existing_answers(path) if refresh else {}
        open(path, 'w', encoding='utf-8', newline='').write(render_file(title, explanation, names, manifest, answers))
        written += 1
    print('Wrote ' + str(written) + ' record(s). Left ' + str(kept) + ' existing record(s) alone.')
    if kept and not refresh:
        print('Pass --refresh to rewrite the facts in an existing record. Answers are kept.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
