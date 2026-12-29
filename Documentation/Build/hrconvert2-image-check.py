#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 12/23/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / Application Information ...
# / This application is designed to provide a web-interface for converting file formats
# / on a server for users of any web browser without authentication.
# /
# / File Information ...
# / v4.5.0.
# / This file judges what -v says of a Docker image, so an image that lacks a tool it is meant to have is never published.
# / The smoke test in .github/workflows/docker-build.yml runs it on each architecture's image, Purple_Team NCR-0071.
# /
# / Usage, from a checkout of the release the image was built from:
# /   docker exec CONTAINER php /var/www/html/HRProprietary/HRConvert2/convertCore.php -v 2>&1 | \
# /     python3 -I -B Documentation/Build/hrconvert2-image-check.py [--may-lack=NAME[,NAME ...]]
# /
# /   --may-lack=NAMES   What this image may lack, by the names -v gives them, with a comma between two, as
# /                      --may-lack=Blender,Rar. Everything else -v names must be there.
# /
# / It reads the report from its standard input, writes nothing & runs nothing. The image passes when:
# /   1. The report ends with its version line, & that is this tree's version. A command that refused prints no such line.
# /   2. Everything the report calls failed, unavailable, not ready or not offered is on the list of what the image may lack.
# /   3. The report counts as many failures as it names, so one in words this file does not know is found too.
# /
# / It exits 0 when the image passed, 1 when it did not, & 2 when it could not start.
# / It converts nothing. A tool that answers its version & fails at its work passes it.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3 & nothing else.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import os, re, sys

# / -----------------------------------------------------------------------------------
# / Prints how this file is used, which is its header from Usage to its hardware requirements, so the two never differ.
def print_usage():
  usage_lines, printing = [], False
  for line in open(os.path.abspath(__file__), encoding='utf-8').read().splitlines():
    if line.startswith('# / Hardware Requirements'): break
    if line.startswith('# / Usage'): printing = True
    if printing: usage_lines.append(line[4:] if line.startswith('# / ') else '')
  print('\n'.join(usage_lines).rstrip())
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads the version of the tree this file is in, from Resources/versionInfo.php. Gives an empty string where it cannot.
def tree_version():
  version_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'Resources', 'versionInfo.php')
  try: found = re.search(r"^\$Version = 'v?([0-9.]+)';", open(version_file, encoding='utf-8').read(), re.M)
  except OSError: return ''
  return found.group(1) if found else ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Judges one report. Accepts its text, the version it must name & what the image may lack.
# / Returns what is wrong, a line for each, & what is lacking that may be, in that order.
# / A line of the report is two spaces, a label & what is said of it. A dependency's label is its name, a comma & what it is for.
def judge(report, version, may_lack):
  problems, allowed, failures_named = [], [], 0
  lines = [line.rstrip() for line in report.splitlines() if line.strip() != '']
  if lines == [] or lines[-1] != 'Core version ' + version + ' reported the above.':
    problems.append('The report does not end with its version line, for v' + version + '. It ends with: ' + (lines[-1][:300] if lines else 'nothing at all'))
  for line in lines:
    found = re.match(r'^  (\S.*?) +(FAILED|UNAVAILABLE|NOT READY|NOT OFFERED)\b(.*)$', line)
    if not found: continue
    label, state, reason = found.groups()
    # / A pipeline is not offered for want of tools, & those are what the image lacks. Anything else is lacking by its own name.
    tools = re.match(r'^, (.+) (?:is|are) not installed$', reason)
    names = tools.group(1).split(' & ') if state == 'NOT OFFERED' and tools else [label.split(',')[0]]
    if state == 'FAILED': failures_named += 1
    if all(name in may_lack for name in names): allowed.append(line.strip())
    else: problems.append(line.strip())
  counted = re.findall(r'^([0-9]+) check\(s\) failed\.', report, re.M)
  failures_counted = int(counted[-1]) if counted else 0
  if failures_counted != failures_named: problems.append('The report counts ' + str(failures_counted) + ' failure(s) & names ' + str(failures_named) + '.')
  return problems, allowed
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What was asked for, & the run.
may_lack = []
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  if not argument.startswith('--may-lack='):
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
  may_lack += [name.strip() for name in argument[len('--may-lack='):].split(',') if name.strip() != '']
version = tree_version()
if version == '':
  print('Resources/versionInfo.php could not be read, so nothing says which version this image must be. Keep this file in its tree.')
  sys.exit(2)
problems, allowed = judge(sys.stdin.buffer.read().decode('utf-8', 'replace'), version, may_lack)
for line in allowed: print('May be lacking   ' + line)
for line in problems: print('WRONG            ' + line)
print('The image is v' + version + ' & has everything it is meant to have.' if problems == [] else 'The image did not pass. ' + str(len(problems)) + ' problem(s).')
sys.exit(1 if problems else 0)
# / -----------------------------------------------------------------------------------
