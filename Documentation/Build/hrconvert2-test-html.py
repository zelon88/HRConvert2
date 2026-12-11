# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 12/11/2026 by Justin Grimes, www.github.com/zelon88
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
# / v4.4.6.
# / This file validates the pages a running installation draws, each in the state a user reaches it in, as the server sent it & as
# / the browser held it once its scripts had drawn it, with vnu, the Nu Html Checker, errors alone, & holds each to a console no
# / error reached, as CODING_CONVENTIONS rule 16 does. It is HRConvert2's page validation tool, from v4.4.6, as Purple_Team
# / REL-HRConvert2-v4.4.4 finding 1 & NCR-0020 item 1 ask.
# /
# / Usage, from anywhere, as any user that can reach the installation:
# /   python3 Documentation/Build/hrconvert2-test-html.py [--url=URL] [--user=NAME] [--vnu=FILE] [--guis=LIST] [--languages=LIST]
# /
# /   --url=URL         The installation's page. http://localhost/HRProprietary/HRConvert2/convertCore.php by default.
# /   --user=NAME       An account that may sign in, or HRC2_TEST_USER where it is not given. Its password is read from
# /                     HRC2_TEST_PASSWORD, never from the command line. Without one, the pages of a signed in user are skipped.
# /   --vnu=FILE        The checker's vnu.jar, or HRC2_VNU where it is not given.
# /   --guis=LIST       The interfaces each page is drawn in. Default,Original by default.
# /   --languages=LIST  The languages each page is drawn in, or all, for every language the page offers. The installation's own
# /                     by default.
# /
# / Each page is reached as a user reaches it, in a browser context of its own for each interface & language:
# /   1  the upload page, as a visitor opens it;
# /   2  the upload page once the session holds files, which it uploads through the page & then refreshes;
# /   3  the file list, by the page's Continue button, with the list its script fetches drawn in it;
# /   4  the sign in page, by the sign in button, where accounts are on;
# /   5  the upload page signed in, by the sign in form, & 6 the file list signed in, where an account is named.
# / Each page is three checks: as sent & as drawn, by vnu, & that no error reached the browser's console on the way to it, which
# / takes in a script that would not run & a file the page asked for that did not come. A page that could not be reached is one
# / failed check. A page the installation does not offer, as the sign in page where accounts are off, is said to be skipped &
# / counts as no check.
# / The files it uploads are made here, one of each kind the file list draws panels of its own for: a document, a table, a
# / picture, a drawing, a sound, an archive, a PDF, a subtitle & a model. Signed in it uploads nothing, so the file list signed in
# / shows what the account holds. Nothing is fetched but the installation's pages.
# /
# / It keeps each page it validated, & what vnu said of each, in a new folder of its own in /tmp, & prints where. It changes no
# / setting. It leaves what a visitor's uploads leave, a session the installation's sweep takes away, & what any sign in leaves,
# / which is signed out again.
# / It exits 0 when every page is valid & no error reached the console, 1 when any check failed or a page could not be reached, &
# / 2 when it could not start: no browser, no Java, no vnu.jar, or no page at the address. Each failing check is printed with the
# / first errors vnu or the console gave, & the last line is the count.
# /
# / Hardware Requirements ...
# / This application requires at least a Raspberry Pi Model B+ or greater.
# / This application will run on just about any x86 or x64 computer.
# /
# / Dependency Requirements ...
# / This file requires Python 3.9 or later, Playwright for Python & its Chromium, Java 11 or later, the Nu Html Checker's vnu.jar,
# / & a running installation. A test machine's own tools, & never the installation's.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import asyncio, json, os, re, shutil, struct, subprocess, sys, tempfile, wave, zipfile, zlib

try:
  from playwright.async_api import async_playwright
except ImportError:
  async_playwright = None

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
# / What was asked for. An interface & a language go into the page's address, so each is a name & nothing else.
URL = 'http://localhost/HRProprietary/HRConvert2/convertCore.php'
USER = os.environ.get('HRC2_TEST_USER', '')
VNU = os.environ.get('HRC2_VNU', '')
GUIS = ['Default', 'Original']
LANGUAGES = []
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  elif argument.startswith('--url='): URL = argument[6:]
  elif argument.startswith('--user='): USER = argument[7:]
  elif argument.startswith('--vnu='): VNU = argument[6:]
  elif argument.startswith('--guis='): GUIS = [gui.strip() for gui in argument[7:].split(',') if gui.strip()]
  elif argument.startswith('--languages='): LANGUAGES = [language.strip() for language in argument[12:].split(',') if language.strip()]
  else:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
if any(re.match(r'^[A-Za-z0-9_-]{1,32}$', name) is None for name in GUIS + LANGUAGES) or GUIS == []:
  print('Name each interface & language by its folder\'s name, such as --guis=Default --languages=en,fr.')
  sys.exit(2)
PASSWORD = os.environ.get('HRC2_TEST_PASSWORD', '')
WORK = ''
INPUTS = []
PAGES = []
SKIPPED = []
CHECKS = FAILURES = 0
STATES = {1: 'the upload page', 2: 'the upload page once the session holds files', 3: 'the file list', 4: 'the sign in page',
  5: 'the upload page signed in', 6: 'the file list signed in'}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Counts one check, & prints it where it failed.
def check(label, passed, detail=''):
  global CHECKS, FAILURES
  CHECKS += 1
  if passed is not True:
    FAILURES += 1
    print('FAIL  ' + label + (('  [' + str(detail).replace('\n', ' | ')[:900] + ']') if detail else ''), flush=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Names one state of one page as its checks are named, with the interface & the language it was drawn in.
def state_label(number, gui, language):
  return STATES[number] + ', in ' + gui + ((' & ' + language) if language else '')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says a state is skipped, & why, once for each interface & language.
def skip(numbers, gui, language, reason):
  for number in numbers:
    SKIPPED.append(number)
    print('SKIP  ' + str(number) + ' ' + state_label(number, gui, language) + ': ' + reason, flush=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes the files it uploads, made here so nothing is fetched. Each is the smallest of its kind the file list draws.
def write_inputs(folder):
  def chunk(kind, body): return struct.pack('>I', len(body)) + kind + body + struct.pack('>I', zlib.crc32(kind + body) & 0xffffffff)
  files = {'txt': b'A document.\n', 'csv': b'one,two\n1,2\n',
    'png': b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 4, 4, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(b''.join(b'\x00' + b'\xff\x00\x00' * 4 for _ in range(4)))) + chunk(b'IEND', b''),
    'svg': b'<svg xmlns="http://www.w3.org/2000/svg" width="4" height="4"><rect width="4" height="4" fill="red"/></svg>\n',
    'srt': b'1\n00:00:00,000 --> 00:00:01,000\nHello there.\n',
    'stl': b'solid html\nfacet normal 0 0 1\nouter loop\nvertex 0 0 0\nvertex 1 0 0\nvertex 0 1 0\nendloop\nendfacet\nendsolid html\n',
    'pdf': b'%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 72 72]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n'}
  paths = []
  for extension, body in files.items():
    paths.append(os.path.join(folder, 'hrconvert2-html.' + extension))
    with open(paths[-1], 'wb') as written: written.write(body)
  paths.append(os.path.join(folder, 'hrconvert2-html.wav'))
  sound = wave.open(paths[-1], 'wb')
  sound.setnchannels(1)
  sound.setsampwidth(2)
  sound.setframerate(8000)
  sound.writeframes(b'\x00\x00' * 800)
  sound.close()
  paths.append(os.path.join(folder, 'hrconvert2-html.zip'))
  with zipfile.ZipFile(paths[-1], 'w') as archive: archive.writestr('inside.txt', 'A file inside an archive.\n')
  return sorted(paths)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the checker's version & what Java said, so a run says which checker its verdict came from. An empty version means none.
def checker_version():
  try: answer = subprocess.run(['java', '-jar', VNU, '--version'], capture_output=True, text=True, timeout=120)
  except (OSError, subprocess.SubprocessError) as error: return '', str(error)
  return (answer.stdout.strip().splitlines() or [''])[0], answer.stderr.strip()
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the line in which Java names its version, or an empty string.
def java_version():
  try: answer = subprocess.run(['java', '-version'], capture_output=True, text=True, timeout=60)
  except (OSError, subprocess.SubprocessError): return ''
  for line in answer.stderr.splitlines():
    if 'version' in line: return line.strip()
  return ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the version of Playwright for Python that drives the browser.
def playwright_version():
  try:
    from importlib.metadata import version
    return version('playwright')
  except Exception: return 'of unknown version'
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Waits for a page to be drawn: the element named, where one is, & the network quiet. Gives whether the element came.
async def settle(page, selector='', seconds=30):
  found = True
  if selector != '':
    try: await page.wait_for_selector(selector, state='attached', timeout=seconds * 1000)
    except Exception: found = False
  try: await page.wait_for_load_state('networkidle', timeout=seconds * 1000)
  except Exception: pass
  await asyncio.sleep(0.5)
  return found
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Keeps the page as it was sent, which is the body of the last document the main frame was sent, & as it is drawn now.
# / Its two checks by vnu are counted once vnu has read every page. Its console is judged now, from every error the console
# / held since the page before it was kept, which is the way to it, & the list is emptied for the next.
async def keep_page(page, documents, reading, number, gui, language, console_errors):
  await asyncio.gather(*reading, return_exceptions=True)
  check(str(number) + '.3 no error reached the console by ' + state_label(number, gui, language), console_errors == [],
    ('%d errors, ' % len(console_errors) + ' | '.join(console_errors[:3])) if console_errors else '')
  del console_errors[:]
  name = '%s-%s-%d' % (gui, language or 'own', number)
  sent = documents[-1]['body'] if documents and documents[-1]['body'] is not None else b''
  with open(os.path.join(WORK, 'pages', name + '.sent.html'), 'wb') as written: written.write(sent)
  with open(os.path.join(WORK, 'pages', name + '.drawn.html'), 'w', encoding='utf-8') as written: written.write(await page.content())
  PAGES.append((str(number) + '.1 ' + STATES[number] + ', as sent, in ' + gui + ((' & ' + language) if language else ''), name + '.sent.html'))
  PAGES.append((str(number) + '.2 ' + STATES[number] + ', as drawn, in ' + gui + ((' & ' + language) if language else ''), name + '.drawn.html'))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says a page could not be reached, as one failed check.
def unreached(number, gui, language, why):
  check(str(number) + '.0 ' + state_label(number, gui, language) + ' was reached', False, why)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Uploads the files through the page, as a user drops them on it. Gives how many it took, & the names it refused.
async def upload(page):
  chooser = page.locator('input.dz-hidden-input')
  if await chooser.count() == 0: return 0, []
  await chooser.first.set_input_files(INPUTS)
  try: await page.wait_for_function('document.querySelectorAll(".dz-success, .dz-error").length >= %d' % len(INPUTS), timeout=180000)
  except Exception: pass
  taken = await page.evaluate('document.querySelectorAll(".dz-success").length')
  refused = await page.evaluate('Array.prototype.map.call(document.querySelectorAll(".dz-error .dz-filename"), function (name) { return name.textContent.trim(); })')
  return int(taken), refused
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Presses what is named & waits for the page it takes the browser to, then for that page to be drawn. Gives whether the element
# / named for the new page came. The page left behind may hold the same element, so the navigation is waited for first.
async def follow(page, pressed, selector):
  try:
    async with page.expect_navigation(timeout=60000): await page.click(pressed)
  except Exception: return False
  return await settle(page, selector)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Draws every page in one interface & language, in a context of its own, & keeps each.
async def draw_pages(browser, gui, language):
  context = await browser.new_context()
  page = await context.new_page()
  documents, reading, console_errors = [], [], []
  # / Every error the console is given, & every error a script throws, with the address it came from where the browser gives one.
  def on_console(message):
    if message.type == 'error': console_errors.append(message.text + ((' at ' + message.location.get('url', '')) if message.location.get('url', '') else ''))
  page.on('console', on_console)
  page.on('pageerror', lambda error: console_errors.append(str(error).splitlines()[0] if str(error) else 'an error with no message'))
  # / The body of each document the main frame is sent is read as it arrives, before a later navigation can take it away.
  async def read_body(slot, response):
    try: slot['body'] = await response.body()
    except Exception: slot['body'] = None
  def on_response(response):
    if response.request.resource_type == 'document' and response.frame == page.main_frame:
      documents.append({'url': response.url, 'body': None})
      reading.append(asyncio.ensure_future(read_body(documents[-1], response)))
  page.on('response', on_response)
  try: await page.goto(URL + '?gui=' + gui + (('&language=' + language) if language else ''))
  except Exception as error:
    unreached(1, gui, language, str(error).splitlines()[0])
    await context.close()
    return
  await settle(page)
  # / A page drawn in another interface or language than the one asked for is not that interface's or that language's page.
  if await page.locator('link[rel="stylesheet"][href*="UI/' + gui + '/"]').count() == 0:
    skip([1, 2, 3, 4, 5, 6], gui, language, 'the page was not drawn in ' + gui + ', so the installation does not offer it')
    await context.close()
    return
  if language and await page.locator('#uiSelector button[lang="' + language + '"][aria-current="true"]').count() == 0:
    skip([1, 2, 3, 4, 5, 6], gui, language, 'the page was not drawn in ' + language + ', so the installation does not offer it')
    await context.close()
    return
  must_sign_in = (await page.locator('#filesToUpload').count() == 0 and await page.locator('[data-hrc2-page="signin"]').count() > 0)
  accounts_on = must_sign_in or await page.locator('#hrc2SignInLink').count() > 0
  if must_sign_in:
    skip([1, 2, 3], gui, language, 'a visitor must sign in, so a visitor is drawn the sign in page')
    await keep_page(page, documents, reading, 4, gui, language, console_errors)
  elif await page.locator('#filesToUpload').count() == 0:
    for number in (1, 2, 3, 4, 5, 6): unreached(number, gui, language, 'the first page holds no upload form & no sign in form')
    await context.close()
    return
  else:
    await keep_page(page, documents, reading, 1, gui, language, console_errors)
    taken, refused = await upload(page)
    for name in refused: print('The installation refused ' + name + ' in ' + gui + ((' & ' + language) if language else '') + ', so no panel of its kind is drawn.', flush=True)
    if taken == 0:
      unreached(2, gui, language, 'the page took none of the %d files' % len(INPUTS))
      unreached(3, gui, language, 'the page took none of the %d files' % len(INPUTS))
    else:
      if await follow(page, '#refreshButton', '#filesToUpload'): await keep_page(page, documents, reading, 2, gui, language, console_errors)
      else: unreached(2, gui, language, 'the bar\'s refresh button drew no upload form')
      if await follow(page, '#continue-button', '#hrc2FileList #file1'): await keep_page(page, documents, reading, 3, gui, language, console_errors)
      else: unreached(3, gui, language, 'the page\'s Continue button drew no file in the list')
    # / The sign in page is the one the bar's button opens, so it is reached from the page the user is on.
    if not accounts_on: skip([4, 5, 6], gui, language, 'the page offers no sign in, so accounts are off')
    elif await follow(page, '#hrc2SignInLink', '[data-hrc2-page="signin"] form'): await keep_page(page, documents, reading, 4, gui, language, console_errors)
    else: unreached(4, gui, language, 'the bar\'s sign in button drew no sign in form')
  if accounts_on and (USER == '' or PASSWORD == ''): skip([5, 6], gui, language, 'no account was named with --user & HRC2_TEST_PASSWORD')
  elif accounts_on and await page.locator('[data-hrc2-page="signin"] form').count() == 0:
    for number in (5, 6): unreached(number, gui, language, 'no sign in form was drawn to sign in with')
  elif accounts_on:
    form = page.locator('[data-hrc2-page="signin"] form').first
    await form.locator('input[name="SignInUsername"]').fill(USER)
    await form.locator('input[name="SignInPassword"]').fill(PASSWORD)
    if not await follow(page, '[data-hrc2-page="signin"] form button[type="submit"]', '#hrc2SignOut'):
      for number in (5, 6): unreached(number, gui, language, 'the account could not sign in. Check --user & HRC2_TEST_PASSWORD')
    else:
      if await page.locator('#filesToUpload').count() > 0: await keep_page(page, documents, reading, 5, gui, language, console_errors)
      else: unreached(5, gui, language, 'signing in brought home a page with no upload form')
      if await follow(page, '#continue-button', '#hrc2FileList #sortForm') and await page.locator('#hrc2SignOut').count() > 0: await keep_page(page, documents, reading, 6, gui, language, console_errors)
      else: unreached(6, gui, language, 'the page\'s Continue button drew no file list signed in')
      # / The button sits in the account's panel, which is closed until the bar opens it, so it is pressed as a script presses it.
      try:
        await page.evaluate("document.getElementById('hrc2SignOut').click()")
        await settle(page, '#hrc2SignInLink', 15)
      except Exception: pass
  await asyncio.gather(*reading, return_exceptions=True)
  await context.close()
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the languages the page offers, for --languages=all, from the choices its settings panel draws.
async def offered_languages(browser):
  context = await browser.new_context()
  page = await context.new_page()
  offered = []
  try:
    await page.goto(URL)
    offered = await page.evaluate('Array.prototype.map.call(document.querySelectorAll("#uiSelector button[lang]"), function (choice) { return choice.getAttribute("lang"); })')
  except Exception: pass
  await context.close()
  return [language for language in offered if re.match(r'^[A-Za-z0-9_-]{1,32}$', str(language))]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs vnu once over every page kept, errors alone, & counts each page's two checks from what it said.
def validate():
  folder = os.path.join(WORK, 'pages')
  answer = subprocess.run(['java', '-jar', VNU, '--errors-only', '--format', 'json', '--stdout', '--skip-non-html', folder], capture_output=True, text=True, timeout=1800)
  with open(os.path.join(WORK, 'vnu.json'), 'w', encoding='utf-8') as written: written.write(answer.stdout)
  try: messages = json.loads(answer.stdout).get('messages', [])
  except ValueError:
    print('vnu gave no answer it could read, & exited ' + str(answer.returncode) + ': ' + answer.stderr.strip()[-600:])
    return False
  errors = {}
  for message in messages:
    if message.get('type') not in ('error', 'non-document-error'): continue
    page_name = os.path.basename(str(message.get('url', '')))
    errors.setdefault(page_name, []).append('line ' + str(message.get('lastLine', '?')) + ': ' + str(message.get('message', '')))
  with open(os.path.join(WORK, 'vnu.txt'), 'w', encoding='utf-8') as written:
    for page_name in sorted(errors):
      for error in errors[page_name]: written.write(page_name + ', ' + error + '\n')
  for label, page_name in PAGES:
    found = errors.get(page_name, [])
    check(label, found == [], ('%d errors in %s, ' % (len(found), page_name) + ' | '.join(found[:3])) if found else '')
  print('vnu read %d page(s). They & what vnu said of them are kept in %s.' % (len(PAGES), WORK), flush=True)
  return True
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
async def main():
  global WORK, INPUTS, LANGUAGES
  if async_playwright is None:
    print('Playwright for Python is not installed. pip install playwright, then python3 -m playwright install chromium.')
    return 2
  if shutil.which('java') is None:
    print('Java is not installed. vnu.jar needs Java 11 or later.')
    return 2
  if VNU == '' or not os.path.isfile(VNU):
    print('Name the Nu Html Checker\'s vnu.jar with --vnu=FILE or HRC2_VNU. It is published at https://github.com/validator/validator/releases.')
    return 2
  checker, complaint = checker_version()
  if checker == '':
    print('vnu.jar did not answer --version: ' + complaint[-400:])
    return 2
  WORK = tempfile.mkdtemp(prefix='hrconvert2-html.')
  os.makedirs(os.path.join(WORK, 'pages'))
  os.makedirs(os.path.join(WORK, 'inputs'))
  INPUTS = write_inputs(os.path.join(WORK, 'inputs'))
  async with async_playwright() as playwright:
    try: browser = await playwright.chromium.launch()
    except Exception as error:
      print('Chromium could not start: ' + str(error).splitlines()[0])
      return 2
    print('Pages are drawn by Chromium ' + browser.version + ', driven by Playwright ' + playwright_version() + ' for Python, & validated by vnu ' + checker + ' on ' + java_version() + '.', flush=True)
    if LANGUAGES == ['all']:
      LANGUAGES = await offered_languages(browser)
      if LANGUAGES == []:
        print('The page offers no choice of language, so each page is drawn in the installation\'s own.', flush=True)
    for gui in GUIS:
      for language in (LANGUAGES or ['']): await draw_pages(browser, gui, language)
    await browser.close()
  if PAGES == [] and FAILURES == 0:
    print('No page could be drawn from ' + URL + '.')
    return 2
  if PAGES != [] and not validate(): return 2
  if SKIPPED != []: print('%d page(s) were skipped, each said above, & count as no check.' % len(SKIPPED), flush=True)
  print('hrconvert2-test-html: %d checks, %d passed, %d failed.' % (CHECKS, CHECKS - FAILURES, FAILURES), flush=True)
  return 0 if FAILURES == 0 else 1

sys.exit(asyncio.run(main()))
# / -----------------------------------------------------------------------------------
