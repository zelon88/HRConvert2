#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / COPYRIGHT INFORMATION ...
# / HRProprietary Engine, Copyright on 12/23/2026 by Justin Grimes, www.github.com/zelon88
# /
# / LICENSE INFORMATION ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / FILE INFORMATION ...
# / v5.1.8.
# / This file says whether a change to the code reached a changelog, before it is committed or released, from v5.1.8. Convention 11 has every
# / code change in one, & nothing held anybody to it. Purple_Team ASP-0010.
# /
# / Usage, from the root of a tree git keeps.
# /   python3 Documentation/Build/engine-changelog.py                    What was changed since the last commit, whether it is staged or not.
# /   python3 Documentation/Build/engine-changelog.py --staged           What the next commit would hold, & nothing else.
# /   python3 Documentation/Build/engine-changelog.py --since=REVISION   What was changed since a tag or a commit, for a release.
# /   python3 Documentation/Build/engine-changelog.py --help             Print this.
# /   A folder named beside any of those is checked instead of this one. An argument it does not know prints the usage & exits 2.
# /
# / IT FAILS WHERE A CODE FILE CHANGED & NEITHER CHANGELOG.txt NOR ENGINE_CHANGELOG.txt GAINED A LINE.
# / Every file is a code file but a document, a picture, the license & what only git reads, so a policy a converter reads is one, & so is a kind
# / of file this has never seen. A list kept as .txt is a document to it.
# / It asks git which files the change touches & how many lines each gained, & reads none of them, so it can say that a changelog was written
# / in, & never whether what was written says what changed. A reader decides that.
# /
# / A repository has git run it before every commit where its .git/hooks/pre-commit is a program that holds
# /   #!/bin/sh
# /   exec python3 Documentation/Build/engine-changelog.py --staged
# /
# / It exits 0 where the change is in a changelog or touches no code, 1 where it is in none, & 2 where git could not be asked, which is no pass.
# / -----------------------------------------------------------------------------------

import os
import subprocess
import sys

CHANGELOGS = ('CHANGELOG.txt', 'ENGINE_CHANGELOG.txt')
DOCUMENT_ENDINGS = ('.txt', '.md', '.pdf', '.xlsx', '.png', '.gif', '.jpg', '.jpeg', '.webp', '.svg', '.ico', '.psd')
DOCUMENT_NAMES = ('LICENSE', '.gitignore', '.gitattributes')


# / -----------------------------------------------------------------------------------
# / A function to print how this file is used, which is its header from Usage to the next blank line, so the two never differ.
def print_usage():
    printing = False
    for line in open(os.path.abspath(__file__), encoding='utf-8').read().splitlines():
        if line.startswith('# / Usage'):
            printing = True
        if printing and line.strip() == '# /':
            break
        if printing:
            print(line[4:])


# / -----------------------------------------------------------------------------------
# / A function to stop where nothing could be judged, with the reason & status 2, so it is never taken for a pass.
def stop(reason):
    print('NOT CHECKED. ' + reason)
    sys.exit(2)


# / -----------------------------------------------------------------------------------
# / A function to ask git something of the tree. Accepts the tree & what to ask. Returns whether git answered & what it said, in that order.
# / Nothing the repository's own configuration names is run to answer it.
def ask_git(tree, arguments):
    try:
        asked = subprocess.run(['git', '-C', tree, '-c', 'core.fsmonitor=false'] + arguments, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    except OSError as error:
        stop('git could not be run here. ' + str(error))
    return asked.returncode == 0, (asked.stdout if asked.returncode == 0 else asked.stderr).decode('utf-8', 'surrogateescape')


# / -----------------------------------------------------------------------------------
# / A function to list what changed. Accepts the tree, the revision to compare with & whether only what is staged counts.
# / Returns each file the change touches with whether it gained a line. A file that is new & not staged yet counts, unless only what is staged does.
def changed_files(tree, revision, only_staged):
    was_answered, said = ask_git(tree, ['diff', '--numstat', '-z', '--no-renames', '--no-ext-diff', '--no-textconv', '--relative'] + (['--cached'] if only_staged else []) + [revision, '--'])
    if not was_answered:
        stop('git could not compare this tree with ' + revision + '. ' + said.strip())
    changed = {}
    for record in said.split('\0'):
        if record != '':
            gained, _, path = record.split('\t', 2)
            changed[path] = gained not in ('0', '-')
    if not only_staged:
        was_answered, said = ask_git(tree, ['ls-files', '--others', '--exclude-standard', '-z'])
        if not was_answered:
            stop('git could not list the new files. ' + said.strip())
        changed.update((path, True) for path in said.split('\0') if path != '')
    return changed


# / -----------------------------------------------------------------------------------
# / A function to say whether a file is code, by its name alone.
def is_code(path):
    name = os.path.basename(path)
    return name not in DOCUMENT_NAMES and not name.lower().endswith(DOCUMENT_ENDINGS)


# / -----------------------------------------------------------------------------------
# / The main logic.
def main():
    tree, revision, only_staged = '.', '', False
    for argument in sys.argv[1:]:
        if argument in ('--help', '-h'):
            print_usage()
            return 0
        if argument == '--staged':
            only_staged = True
        elif argument.startswith('--since=') and argument[8:] != '' and not argument[8:].startswith('-'):
            revision = argument[8:]
        elif not argument.startswith('-') and os.path.isdir(argument) and tree == '.':
            tree = argument
        else:
            print('Unrecognized argument: ' + argument)
            print_usage()
            return 2
    if only_staged and revision != '':
        print('--staged is what the next commit would hold, so it is asked alone.')
        return 2
    is_kept, said = ask_git(tree, ['rev-parse', '--is-inside-work-tree'])
    if not is_kept:
        stop('git keeps no tree here. ' + said.strip())
    compared = 'since ' + revision if revision != '' else ('in what is staged' if only_staged else 'since the last commit')
    if revision == '':
        # / A repository with no commit yet is compared with the tree that holds nothing.
        revision = 'HEAD'
        if not ask_git(tree, ['rev-parse', '--verify', '--quiet', 'HEAD^{commit}'])[0]:
            revision = ask_git(tree, ['hash-object', '-t', 'tree', '/dev/null'])[1].strip()
    changed = changed_files(tree, revision, only_staged)
    code = sorted(path for path in changed if is_code(path))
    logged = sorted(path for path in changed if os.path.basename(path) in CHANGELOGS and changed[path])
    if not code:
        print('No code file changed ' + compared + ', so there is nothing a changelog must say.')
        return 0
    counted = str(len(code)) + (' code file' if len(code) == 1 else ' code files') + ' changed ' + compared
    if logged:
        print(counted + ', & ' + ' & '.join(logged) + ' gained a line. Read it, because this cannot say that it names each change.')
        return 0
    print('FAIL  ' + counted + ', & neither CHANGELOG.txt nor ENGINE_CHANGELOG.txt gained a line.')
    for path in code[:20]:
        print('  ' + path.encode('utf-8', 'surrogateescape').decode('utf-8', 'replace'))
    if len(code) > 20:
        print('  & ' + str(len(code) - 20) + ' more.')
    return 1


sys.exit(main())
