# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 12/9/2026 by Justin Grimes, www.github.com/zelon88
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
# / This file tests the page's half of signing in, UI/<pack>/Resources/JS/HRC2-SignIn.js, in a real browser, against a running
# / installation with accounts on. It is the HRConvert2 chat's browser check, committed at v4.4.4 under Purple_Team NCR-0010.
# /
# / Usage, from anywhere, as any user that can reach the installation:
# /   HRC2_TEST_PASSWORD=... python3 Documentation/Build/hrconvert2-test-signin.py --user=NAME [--url=URL] [--parts=1,2,3,4,5,6,7,8]
# /
# /   --url=URL     The installation's page. http://localhost/HRProprietary/HRConvert2/convertCore.php by default.
# /   --user=NAME   An account that may sign in, or HRC2_TEST_USER where it is not given. Its password is read from
# /                 HRC2_TEST_PASSWORD, never from the command line.
# /   --parts=LIST  Runs only the parts named.
# /
# / Part 1  Signing in with the form, the key kept in the tab, a trade on the timer & no error in the console.
# / Part 2  Leaving a page while a key is traded, which ended the sign in before v4.4.4. A form a script sends waits for a trade
# /         under way, no trade is begun while a form takes the page away, & a timer worker that cannot start is replaced by the
# /         page's own timer. From v4.4.6, a form sent out of the page carries no key, whether its target is _BLANK, a window by
# /         name, or its button's formtarget, & one sent into a frame of the page still does.
# / Part 3  Frames. With the server's headers a page of another site cannot frame the page. With them taken off, as a browser that
# /         does not enforce them would, the page takes up no key that site named the frame with, & keeps none signed in inside it.
# /         A page of the same site still may frame it, & a key it names the frame with is taken up.
# / Part 4  Signing out forgets the key. From v4.4.7 a sign out waits for a trade of the key under way, names the key it was traded
# /         for, & no trade is begun until it is answered.
# / Part 5  Saving how long files are kept, from v4.4.7. A save waits for a trade of the key under way, presents the key it was traded
# /         for, & no trade is begun until it is answered.
# / Part 6  A trade whose answer is lost, from v4.4.7. The page asks again with the key & the number it sent, & is answered with the key
# /         the lost answer carried, whether it stayed or was left during the trade, & stays signed in.
# / Part 7  An upload sent with a pass, from v4.4.7. An upload slowed in the browser until the page has traded its key twice is still
# /         the signed in user's, & the same upload sent again, without the key, is refused with 403.
# / Part 8  A page left by a reload or an address, from v4.5.0, with the next page 8 seconds away, so the page's own timer runs while it
# /         is being left. It comes back signed in. So does one reloaded again before it is back, & one that keeps coming back unsigned
# /         gives up after it has asked once. Purple_Team NCR-0045 & NCR-0066.
# / Part 8 holds a page's answer in the browser, & takes the key out of what it sends, so the server is asked nothing out of the ordinary.
# / The other site is made up inside the browser, at https://framer.invalid, & nothing it serves leaves the browser. The headers
# / are taken off only in the browser, for Part 3's checks that ask for it. Nothing on the server is changed. Every page the
# / other site frames is fetched through the browser's route, because a browser refuses a page of another site that frames a
# / local address by rules of its own, & only the headers may decide.
# /
# / It signs the account in several times, & each sign in it makes is signed out or left to lapse. It changes no setting, because Part 5
# / saves the file lifetime the account already holds, & leaves what any sign in leaves: the account's sign in records & last sign in
# / time, the sessions its pages opened & their log lines. Part 7 leaves two small text files it uploads in the account's folder,
# / each named hrc2-test-upload & a random number, which the user may delete, & two warnings in the log, for the upload it sends
# / again & for the one it sends with a pass the core never gave.
# / Every route it sets in the browser is let go before the context it is in closes, so a held answer never outlives its page.
# / It exits 0 when every check passed, 1 when any failed, & 2 when it could not start: no browser, no sign in offered, or no
# / sign in that worked. Each failing check is printed, & the last line is the count.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3.9 or later, Playwright for Python & its Chromium, & an installation with
# / $EnableAuthentication TRUE & one account. A test machine's own tools, & never the installation's.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import asyncio, json, os, re, secrets, sys, time, urllib.parse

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
# / What was asked for.
URL = 'http://localhost/HRProprietary/HRConvert2/convertCore.php'
USER = os.environ.get('HRC2_TEST_USER', '')
PARTS = ['1', '2', '3', '4', '5', '6', '7', '8']
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  elif argument.startswith('--url='): URL = argument[6:]
  elif argument.startswith('--user='): USER = argument[7:]
  elif argument.startswith('--parts='): PARTS = [part.strip() for part in argument[8:].split(',') if part.strip()]
  else:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
if async_playwright is None:
  print('Playwright for Python is not installed. pip install playwright, then python3 -m playwright install chromium.')
  sys.exit(2)
PASSWORD = os.environ.get('HRC2_TEST_PASSWORD', '')
if USER == '' or PASSWORD == '':
  print('Name an account with --user=NAME, & give its password in HRC2_TEST_PASSWORD.')
  sys.exit(2)
ORIGIN = urllib.parse.urlsplit(URL).scheme + '://' + urllib.parse.urlsplit(URL).netloc
FRAMER = 'https://framer.invalid/frame.html'
SAME_SITE_FRAMER = ORIGIN + '/hrconvert2-test-signin-frame.html'
# / A key in the tab, with the revival marker & from v4.4.7 the number of a trade under way that may ride beside it.
KEY_PATTERN = re.compile(r'^HRC2-SIGNIN:([a-f0-9]{96})(:R)?(:T[a-f0-9]{32})?$')
NO_SUCH_TIMER = ORIGIN + '/hrconvert2-test-signin-no-such-timer.js'
WORKER_REFUSED = ("(function () { var RealWorker = window.Worker; if (!RealWorker) return; window.hrc2TestWorkerErrors = 0; "
  "window.Worker = function (path, options) { var refused = new RealWorker('" + NO_SUCH_TIMER + "', options); "
  "refused.addEventListener('error', function () { window.hrc2TestWorkerErrors++; }); return refused; }; })();")
# / A frame of the page, by name, for check 2.12, & a form sent to the core with a marker, by form.submit(), by requestSubmit() or by a
# / button's formtarget, holding a key as an earlier sending would have left it where asked.
SEND_FORM_FRAME = ("() => { var frame = document.createElement('iframe'); frame.setAttribute('name', 'hrc2TestFrame'); frame.style.display = 'none'; "
  "document.body.appendChild(frame); }")
SEND_FORM = ("([target, how, stale]) => { var form = document.createElement('form'); form.method = 'post'; form.action = HRC2SignIn.endpoint; "
  "if (how !== 'button') form.setAttribute('target', target); var marker = document.createElement('input'); marker.type = 'hidden'; "
  "marker.name = 'HRC2TestTarget'; marker.value = target + ':' + how; form.appendChild(marker); "
  "if (stale) { var old = document.createElement('input'); old.type = 'hidden'; old.name = 'SignInKey'; old.value = HRC2SignIn.presentable(); form.appendChild(old); } "
  "document.body.appendChild(form); if (how === 'submit') { form.submit(); return; } "
  "if (how === 'button') { var button = document.createElement('button'); button.type = 'submit'; button.setAttribute('formtarget', target); "
  "form.appendChild(button); form.requestSubmit(button); return; } form.requestSubmit(); }")
SENT_FORMS = [('_BLANK', 'submit', False, '2.9 a form sent to _BLANK carries no key', False),
  ('hrc2TestWindow', 'request', False, '2.10 a form sent to a window by name carries no key', False),
  ('hrc2TestButtonWindow', 'button', True, '2.11 a form its button sends to a window by name carries no key, & none an earlier sending left in it', False),
  ('hrc2TestFrame', 'request', False, '2.12 a form sent into a frame of the page carries the key', True)]
CHECKS = FAILURES = 0
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Counts one check, & prints it where it failed.
def check(label, passed, detail=''):
  global CHECKS, FAILURES
  CHECKS += 1
  if passed is not True:
    FAILURES += 1
    print('FAIL  ' + label + (('  [' + str(detail).replace('\n', ' | ')[:600] + ']') if detail else ''), flush=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Closes a context once every route in it & in its pages is let go, ignoring what a route still holding an answer then raises.
# / A held trade answered after its context closed raised Fetch response has been disposed in the next call the run made, & ended
# / the run with no count line, though no check had failed. Purple_Team REL-HRConvert2-v4.4.4 finding 2.
async def close_context(context):
  for page in context.pages:
    try: await page.unroute_all(behavior='ignoreErrors')
    except Exception: pass
  try: await context.unroute_all(behavior='ignoreErrors')
  except Exception: pass
  await context.close()
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether a request is one of the sign in script's trades.
def is_trade(request):
  return request.method == 'POST' and 'SignInAction=exchange' in (request.post_data or '')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the sign in action a request posts, or an empty string for a request that posts none.
def action_of(request):
  if request.method != 'POST': return ''
  return urllib.parse.parse_qs(request.post_data or '').get('SignInAction', [''])[0]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the SignIn object a core's answer carries on a line of JSON, as HRC2-SignIn.js's readReply() finds it, or an empty dictionary.
def sign_in_reply(answer_text):
  for line in reversed(answer_text.splitlines()):
    try: reply = json.loads(line.strip())
    except ValueError: continue
    if isinstance(reply, dict) and isinstance(reply.get('SignIn'), dict): return reply['SignIn']
  return {}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Watches the sign in actions a page sends, & holds one of them, from v4.4.7. Gives the record the page's route & listener fill in.
# / hold is trade, to hold the next trade, which the server answers at once & the page is handed 2.5 seconds later, so the page holds
# / a trade under way, or the name of an action, such as signout, which is kept from the server for 3 seconds, so the page waits for
# / its answer. sent lists each action as it was sent, with the time & what it posted. held_key is the key the held trade was answered
# / with, & released the time the page was handed it. trades_while_holding lists each trade sent while an action was held, &
# / outcomes the last answer to each action.
async def watch_actions(page, hold):
  record = {'sent': [], 'held_key': '', 'released': 0.0, 'holding': False, 'trades_while_holding': [], 'outcomes': {}}
  async def route_action(route):
    action = action_of(route.request)
    if action == '':
      await route.continue_()
      return
    if hold == 'trade' and action == 'exchange' and record['released'] == 0.0 and not record['holding']:
      record['holding'] = True
      response = await route.fetch()
      record['held_key'] = str(sign_in_reply(await response.text()).get('Key', ''))
      await asyncio.sleep(2.5)
      record['released'] = time.time()
      record['holding'] = False
      await route.fulfill(response=response)
      return
    if action == hold:
      record['holding'] = True
      await asyncio.sleep(3)
      record['holding'] = False
    response = await route.fetch()
    record['outcomes'][action] = str(sign_in_reply(await response.text()).get('Outcome', ''))
    await route.fulfill(response=response)
  def note_action(request):
    action = action_of(request)
    if action == '': return
    record['sent'].append((action, time.time(), request.post_data or ''))
    if action == 'exchange' and hold != 'trade' and record['holding']: record['trades_while_holding'].append(request.post_data or '')
  await page.route(URL + '*', route_action)
  page.on('request', note_action)
  return record
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Waits up to 15 seconds for an action the page sent to be answered, & for the page to act on the answer. Gives whether it was.
async def action_answered(record, action):
  for _ in range(60):
    if action in record['outcomes']:
      await asyncio.sleep(0.5)
      return True
    await asyncio.sleep(0.25)
  return False
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Waits up to 10 seconds for a page to come home signed out. Gives whether it did.
async def signed_out_page(page):
  for _ in range(40):
    await asyncio.sleep(0.25)
    try:
      if await page.locator('#hrc2SignInLink').count() > 0: return True
    except Exception: pass
  try: return await page.locator('#hrc2SignInLink').count() > 0
  except Exception: return False
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Signs the account in by the protocol, without a page, & gives the key, or an empty string.
async def key_by_protocol(browser):
  context = await browser.new_context()
  page = await context.new_page()
  key = ''
  await page.goto(URL)
  tokens = await page.evaluate("[document.querySelector('input[name=Token1]') ? document.querySelector('input[name=Token1]').value : '', document.querySelector('input[name=Token2]') ? document.querySelector('input[name=Token2]').value : '']")
  answer = await context.request.post(URL, form={'Token1': tokens[0], 'Token2': tokens[1], 'SignInAction': 'signin', 'SignInUsername': USER, 'SignInPassword': PASSWORD})
  for line in reversed((await answer.text()).splitlines()):
    try: reply = json.loads(line.strip())
    except ValueError: continue
    if isinstance(reply, dict) and isinstance(reply.get('SignIn'), dict) and reply['SignIn'].get('Outcome') == 'signed-in': key = str(reply['SignIn'].get('Key', ''))
    break
  await close_context(context)
  return key
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Signs in with the form in a page or a frame, & waits for the page that comes home. Gives whether a sign out button is there.
async def sign_in_with_form(frame):
  try: await frame.wait_for_selector('#hrc2SignInLink', timeout=5000)
  except Exception: return False
  await frame.click('#hrc2SignInLink')
  await frame.wait_for_selector('[data-hrc2-page="signin"] form')
  form = frame.locator('[data-hrc2-page="signin"] form').first
  await form.locator('input[name="SignInUsername"]').fill(USER)
  await form.locator('input[name="SignInPassword"]').fill(PASSWORD)
  await form.locator('button[type="submit"]').click()
  for _ in range(40):
    await asyncio.sleep(0.25)
    try:
      if await frame.locator('#hrc2SignOut').count() > 0 or await frame.locator('#hrc2SignInLink').count() > 0: break
    except Exception: pass
  try: return await frame.locator('#hrc2SignOut').count() > 0
  except Exception: return False
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Waits for the trade a page begins as it loads to finish, so a key read next is one only a later trade can change.
async def settled_key(page):
  try: await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  except Exception: pass
  await asyncio.sleep(1)
  return await page.evaluate('window.name')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the key a tab's name holds, without what rides beside it, or an empty string where it holds none.
def held_key(name):
  found = KEY_PATTERN.match(str(name or ''))
  return found.group(1) if found else ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Waits up to the given seconds for the tab's key to change from the one given. Gives the tab's name then.
# / From v4.4.7 the number of a trade under way rides beside the key while the trade is answered, so only the key itself is compared.
async def key_after_trade(page, key_before, seconds):
  key_now = key_before
  for _ in range(int(seconds * 4)):
    await asyncio.sleep(0.25)
    key_now = await page.evaluate('window.name')
    if held_key(key_now) not in ('', held_key(key_before)): break
  return key_now
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Opens a page signed in by the form, in a context of its own. Gives the context & the page, or None & None.
async def signed_in_page(browser, worker_refused=False):
  context = await browser.new_context()
  # / A worker's own script is fetched where the browser's routes do not reach it, so a refused worker is made by pointing every
  # / worker the page starts at a script the server does not have, which it answers 404, as it would a timer it lost.
  if worker_refused: await context.add_init_script(WORKER_REFUSED)
  page = await context.new_page()
  await page.goto(URL)
  if await page.locator('#hrc2SignInLink').count() == 0:
    await close_context(context)
    return None, None
  if not await sign_in_with_form(page):
    await close_context(context)
    return None, None
  return context, page
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 1. Signing in, the key in the tab, a trade on the timer & a quiet console.
async def part_one(browser):
  context = await browser.new_context()
  page = await context.new_page()
  console_errors = []
  page.on('console', lambda message: console_errors.append(message.text) if message.type == 'error' else None)
  page.on('pageerror', lambda error: console_errors.append(str(error)))
  await page.goto(URL)
  offered = await page.locator('#hrc2SignInLink').count() > 0
  check('1.1 the page offers a sign in, so accounts are on', offered)
  if not offered:
    print('The page offers no sign in. Turn accounts on & run -fp, then run this again.')
    await close_context(context)
    return False
  signed_in = await sign_in_with_form(page)
  check('1.2 signing in with the form brings the page home signed in', signed_in and await page.evaluate('HRC2SignIn.signedIn') is True)
  if not signed_in:
    print('The account could not sign in. Check --user & HRC2_TEST_PASSWORD.')
    await close_context(context)
    return False
  key_before = await settled_key(page)
  check('1.3 the key is kept in the tab, & only there', KEY_PATTERN.match(key_before) is not None, key_before[:30])
  interval = int(await page.evaluate('HRC2SignIn.interval'))
  key_after = await key_after_trade(page, key_before, interval * 3)
  check('1.4 the key is traded on the timer, & the page stays signed in', held_key(key_after) not in ('', held_key(key_before)) and await page.evaluate('HRC2SignIn.signedIn') is True)
  check('1.5 nothing was written to the console as an error', console_errors == [], console_errors)
  await close_context(context)
  return True
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 2. Leaving a page while a key is traded.
async def part_two(browser):
  # / 2.1 to 2.4. A form a script sends waits for a trade under way, & carries the key the trade gave.
  context, page = await signed_in_page(browser)
  if page is None:
    check('2.1 a page could be signed in for Part 2', False)
    return
  events = []
  traded_key = {'value': ''}
  # / The trade is answered by the server at once & handed to the page 2.5 seconds later, so the page holds a trade under way.
  # / Its key is read here, before the page has it, because the page may be gone by the time a response could be read after it.
  async def hold_trade(route):
    if is_trade(route.request):
      events.append(('trade held', time.time()))
      response = await route.fetch()
      for line in reversed((await response.text()).splitlines()):
        try: reply = json.loads(line.strip())
        except ValueError: continue
        if isinstance(reply, dict) and isinstance(reply.get('SignIn'), dict) and traded_key['value'] == '': traded_key['value'] = str(reply['SignIn'].get('Key', ''))
        break
      await asyncio.sleep(2.5)
      events.append(('trade released', time.time()))
      await route.fulfill(response=response)
      return
    await route.continue_()
  await page.route(URL + '*', hold_trade)
  page.on('request', lambda request: events.append(('page left', time.time(), request.post_data or '')) if request.is_navigation_request() and request.method == 'POST' else None)
  # / A trade the page began as it loaded is let finish first, so the trade held is the one begun here.
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  begun = await page.evaluate('(function () { HRC2SignIn.exchange(null); return HRC2SignIn.waiting !== null; })()')
  check('2.1 a trade could be begun for the check', begun is True)
  await asyncio.sleep(0.3)
  await page.evaluate('HRC2SignIn.go(HRC2SignIn.endpoint, [])')
  await asyncio.sleep(5)
  await page.wait_for_load_state()
  released = [event[1] for event in events if event[0] == 'trade released']
  left = [event for event in events if event[0] == 'page left']
  held = [event[1] for event in events if event[0] == 'trade held']
  check('2.2 a form a script sends waits for a trade under way', held != [] and released != [] and left != [] and held[0] < left[0][1] and left[0][1] >= released[0], events)
  check('2.3 the page left with the key that trade gave', traded_key['value'] != '' and left != [] and ('SignInKey=' + traded_key['value']) in left[0][2], (traded_key['value'][:12], [event[2][-120:] for event in left]))
  check('2.4 the page it went to is signed in', await page.locator('#hrc2SignOut').count() > 0)
  await close_context(context)
  # / 2.5 No trade is begun while a form takes the page away, so the page it goes to carries a key nothing spent.
  context, page = await signed_in_page(browser)
  if page is None:
    check('2.5 a page could be signed in for Part 2', False)
    return
  trades_while_leaving = []
  leaving = {'now': False}
  async def hold_leaving(route):
    if route.request.is_navigation_request() and route.request.method == 'POST':
      leaving['now'] = True
      await asyncio.sleep(3)
      leaving['now'] = False
    await route.continue_()
  await page.route(URL + '*', hold_leaving)
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  page.on('request', lambda request: trades_while_leaving.append(request.post_data or '') if is_trade(request) and leaving['now'] else None)
  # / The tick is begun from inside the page, 300 ms after the form is sent, as a timer would, because a page being left cannot be
  # / reached from outside it.
  await page.evaluate('setTimeout(function () { HRC2SignIn.exchange(null); }, 300); HRC2SignIn.go(HRC2SignIn.endpoint, [])')
  await asyncio.sleep(5)
  await page.wait_for_load_state()
  check('2.5 no trade is begun while a form takes the page away', trades_while_leaving == [], len(trades_while_leaving))
  check('2.6 the page it went to is signed in', await page.locator('#hrc2SignOut').count() > 0)
  await close_context(context)
  # / 2.7 A timer worker that cannot start is replaced by the page's own timer.
  context, page = await signed_in_page(browser, worker_refused=True)
  if page is None:
    check('2.7 a page could be signed in with its timer worker refused', False)
    return
  key_before = await settled_key(page)
  interval = int(await page.evaluate('HRC2SignIn.interval'))
  key_after = await key_after_trade(page, key_before, interval * 3)
  check('2.7 the page\'s timer worker was refused, as this check means it to be', int(await page.evaluate('window.hrc2TestWorkerErrors || 0')) > 0)
  check('2.8 with its timer worker refused, the page still trades its key on a timer of its own', held_key(key_after) not in ('', held_key(key_before)),
    (await page.evaluate('[!!HRC2SignIn.worker, !!HRC2SignIn.ticker]')))
  await close_context(context)
  # / 2.9 to 2.12. A form sent out of the page carries no key, wherever its target sends it, & one sent into a frame of the page does.
  context, page = await signed_in_page(browser)
  if page is None:
    check('2.9 a page could be signed in for the forms sent out of it', False)
    return
  sent = {}
  # / Each form carries a marker, & the core's answer to it is made up here, so no window a form opens loads a page of the core.
  async def answer_marked(route):
    posted = route.request.post_data or ''
    marker = re.search(r'(?:^|&)HRC2TestTarget=([^&]*)', posted)
    if route.request.method == 'POST' and marker is not None:
      sent[urllib.parse.unquote_plus(marker.group(1))] = posted
      await route.fulfill(status=200, content_type='text/html', body='<!DOCTYPE html><html><head><meta charset="utf-8"><title>Sent</title></head><body></body></html>')
      return
    await route.continue_()
  await context.route(URL + '*', answer_marked)
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  await page.evaluate(SEND_FORM_FRAME)
  for target, how, stale, label, wants_key in SENT_FORMS:
    marker = target + ':' + how
    await page.evaluate(SEND_FORM, [target, how, stale])
    for _ in range(40):
      if marker in sent: break
      await asyncio.sleep(0.25)
    posted = sent.get(marker, '')
    carries_key = re.search(r'(?:^|&)SignInKey=[^&]', posted) is not None
    check(label, marker in sent and carries_key == wants_key, ('sent' if marker in sent else 'never sent', 'with a key' if carries_key else 'with no key'))
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Builds a page that frames the installation's page, by the name given.
def framing_page(frame_name):
  return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Framer</title></head><body><iframe id="framed" name="' + frame_name + '" src="' + URL + '" width="900" height="700"></iframe></body></html>'
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Hands the installation's answers to the page as the server sent them, headers & all, & says whether any was fetched.
# / A page of another site that frames the installation is refused by the browser's own rules for reaching a local address,
# / whatever the installation's headers say, so 3.1 fetches each answer here as 3.3 does, & only the headers decide.
async def with_server_headers(route, fetched):
  try: response = await route.fetch()
  except Exception:
    await route.continue_()
    return
  fetched.append(response.status)
  await route.fulfill(response=response)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Takes the framing headers off the installation's answers in one context, as a browser that does not enforce them would see them.
async def without_framing_headers(route):
  try: response = await route.fetch()
  except Exception:
    await route.continue_()
    return
  headers = {name: value for name, value in response.headers.items() if name.lower() not in ('x-frame-options', 'content-security-policy', 'cross-origin-opener-policy')}
  await route.fulfill(response=response, headers=headers)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Finds the frame the framing page holds, once it has loaded.
async def framed_frame(page):
  for _ in range(40):
    for frame in page.frames:
      if frame != page.main_frame and frame.url.startswith(ORIGIN): return frame
    await asyncio.sleep(0.25)
  return None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 3. Frames.
async def part_three(browser):
  # / 3.1 With the server's headers, a page of another site cannot frame the page. The page must have been fetched, so a frame
  # / the browser refused for any other reason does not pass it.
  context = await browser.new_context()
  fetched = []
  await context.route(FRAMER, lambda route: asyncio.ensure_future(route.fulfill(status=200, content_type='text/html', body=framing_page('plain'))))
  await context.route(URL + '*', lambda route: asyncio.ensure_future(with_server_headers(route, fetched)))
  page = await context.new_page()
  await page.goto(FRAMER)
  await asyncio.sleep(3)
  shown = False
  for frame in page.frames:
    if frame != page.main_frame:
      try: shown = shown or (await frame.locator('#hrc2SignInLink').count() > 0)
      except Exception: pass
  check('3.1 with the server\'s headers, a page of another site cannot frame the page', fetched != [] and not shown, (fetched, shown))
  await close_context(context)
  # / 3.2 With the headers taken off, a key the other site names the frame with is not taken up.
  named_key = await key_by_protocol(browser)
  check('3.2 a key could be had by the protocol for the frame\'s name', named_key != '')
  context = await browser.new_context()
  await context.route(FRAMER, lambda route: asyncio.ensure_future(route.fulfill(status=200, content_type='text/html', body=framing_page('HRC2-SIGNIN:' + named_key))))
  await context.route(URL + '*', without_framing_headers)
  page = await context.new_page()
  trades = []
  page.on('request', lambda request: trades.append(request.post_data or '') if is_trade(request) else None)
  await page.goto(FRAMER)
  frame = await framed_frame(page)
  await asyncio.sleep(4)
  frame = await framed_frame(page)
  check('3.3 with the headers taken off, the page of another site does frame it', frame is not None)
  if frame is not None:
    check('3.4 the framed page takes up no key the other site named it with', trades == [], len(trades))
    check('3.5 the framed page is not signed in', await frame.locator('#hrc2SignOut').count() == 0)
    check('3.6 the framed page keeps no key in its name', KEY_PATTERN.match(str(await frame.evaluate('window.name'))) is None, str(await frame.evaluate('window.name'))[:30])
    # / 3.7 Signing in inside the frame keeps no key. A frame that took up the named key is already signed in, & 3.5 said so.
    signed_in = await sign_in_with_form(frame)
    await asyncio.sleep(2)
    frame = await framed_frame(page)
    check('3.7 signing in inside a page of another site keeps no key', frame is not None and KEY_PATTERN.match(str(await frame.evaluate('window.name'))) is None and await frame.locator('#hrc2SignOut').count() == 0,
      (signed_in, str(await frame.evaluate('window.name'))[:30] if frame is not None else 'no frame'))
  await close_context(context)
  # / 3.8 A page of the same site may still frame it, & a key it names the frame with is taken up.
  named_key = await key_by_protocol(browser)
  context = await browser.new_context()
  await context.route(SAME_SITE_FRAMER, lambda route: asyncio.ensure_future(route.fulfill(status=200, content_type='text/html', body=framing_page('HRC2-SIGNIN:' + named_key))))
  page = await context.new_page()
  trades = []
  page.on('request', lambda request: trades.append(request.post_data or '') if is_trade(request) else None)
  await page.goto(SAME_SITE_FRAMER)
  await asyncio.sleep(6)
  frame = await framed_frame(page)
  check('3.8 a page of the same site may frame it, & the key it names the frame with is taken up', frame is not None and len(trades) > 0 and any(named_key in posted for posted in trades), (frame is not None, len(trades)))
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 4. Signing out.
async def part_four(browser):
  context, page = await signed_in_page(browser)
  if page is None:
    check('4.1 a page could be signed in for Part 4', False)
    return
  # / The button sits in the account's panel, which is closed until the bar is opened, so it is pressed as a script presses it.
  await page.evaluate("document.getElementById('hrc2SignOut').click()")
  check('4.1 signing out brings the page home signed out', await signed_out_page(page))
  check('4.2 signing out forgets the key in the tab', KEY_PATTERN.match(str(await page.evaluate('window.name'))) is None)
  await close_context(context)
  # / 4.3 to 4.5. Signing out while a trade of the key is under way, from v4.4.7. Until v4.4.7 the sign out named the key the trade
  # / spent, which ends nothing once its grace has passed, & a trade answered after the sign out kept its new key in the tab.
  context, page = await signed_in_page(browser)
  if page is None:
    check('4.3 a page could be signed in for a sign out a trade crosses', False)
    return
  # / A trade the page began as it loaded is let finish first, so the trade held is the one begun here.
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  record = await watch_actions(page, 'trade')
  begun = await page.evaluate('(function () { HRC2SignIn.exchange(null); return HRC2SignIn.waiting !== null; })()')
  await asyncio.sleep(0.3)
  await page.evaluate("document.getElementById('hrc2SignOut').click()")
  await asyncio.sleep(1)
  sent_early = [action for action in record['sent'] if action[0] == 'signout']
  check('4.3 signing out waits while a trade of its key is under way, & sends nothing', begun is True and sent_early == [], (begun, len(sent_early)))
  came_home = await signed_out_page(page)
  signouts = [action for action in record['sent'] if action[0] == 'signout']
  check('4.4 once the trade is answered, the sign out names the key it was traded for', record['held_key'] != '' and len(signouts) == 1
    and signouts[0][1] >= record['released'] and ('SignInKey=' + record['held_key']) in signouts[0][2], (record['held_key'][:12], [(action[1] >= record['released'], action[2][-110:]) for action in signouts]))
  check('4.5 the page it went to is signed out, & the tab keeps no key', came_home and KEY_PATTERN.match(str(await page.evaluate('window.name'))) is None,
    (came_home, str(await page.evaluate('window.name'))[:30]))
  await close_context(context)
  # / 4.6 & 4.7. No trade is begun while the sign out waits for its answer, from v4.4.7. The sign out is kept from the server for 3
  # / seconds, & a trade is begun from inside the page 300 ms after Sign out is pressed, as a timer would begin one.
  context, page = await signed_in_page(browser)
  if page is None:
    check('4.6 a page could be signed in for a sign out held on its way', False)
    return
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  record = await watch_actions(page, 'signout')
  await page.evaluate("setTimeout(function () { HRC2SignIn.exchange(null); }, 300); document.getElementById('hrc2SignOut').click();")
  came_home = await signed_out_page(page)
  check('4.6 no trade is begun while the sign out waits for its answer', record['trades_while_holding'] == [], len(record['trades_while_holding']))
  check('4.7 the page it went to is signed out, & the tab keeps no key', came_home and KEY_PATTERN.match(str(await page.evaluate('window.name'))) is None,
    (came_home, str(await page.evaluate('window.name'))[:30]))
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 5. Saving how long files are kept, from v4.4.7. Until v4.4.7 a save named the key the page held as it was pressed, so a save
# / that crossed a trade & reached the server once the spent key's grace had passed was answered signed-out, & the page signed itself
# / out while its sign in went on. Each save here is of the lifetime the account already holds, which the panel shows as chosen.
async def part_five(browser):
  # / 5.1 to 5.4. Saving while a trade of the key is under way.
  context, page = await signed_in_page(browser)
  if page is None:
    check('5.1 a page could be signed in for Part 5', False)
    return
  offered = await page.locator('#hrc2FileLifetimeSave').count() > 0
  check('5.1 the account\'s panel offers how long files are kept', offered)
  if not offered:
    await close_context(context)
    return
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  record = await watch_actions(page, 'trade')
  begun = await page.evaluate('(function () { HRC2SignIn.exchange(null); return HRC2SignIn.waiting !== null; })()')
  await asyncio.sleep(0.3)
  # / The button sits in the account's panel, which is closed until the bar is opened, so it is pressed as a script presses it.
  await page.evaluate("document.getElementById('hrc2FileLifetimeSave').click()")
  await asyncio.sleep(1)
  sent_early = [action for action in record['sent'] if action[0] == 'lifetime']
  check('5.2 saving how long files are kept waits while a trade of the key is under way, & sends nothing', begun is True and sent_early == [], (begun, len(sent_early)))
  answered = await action_answered(record, 'lifetime')
  saves = [action for action in record['sent'] if action[0] == 'lifetime']
  check('5.3 once the trade is answered, the save presents the key it was traded for', record['held_key'] != '' and len(saves) == 1
    and saves[0][1] >= record['released'] and ('SignInKey=' + record['held_key']) in saves[0][2], (record['held_key'][:12], [(action[1] >= record['released'], action[2][-110:]) for action in saves]))
  check('5.4 the save is answered saved, & the page stays signed in', answered and record['outcomes'].get('lifetime') == 'lifetime-saved'
    and await page.locator('#hrc2SignOut').count() > 0 and KEY_PATTERN.match(str(await page.evaluate('window.name'))) is not None,
    (record['outcomes'].get('lifetime', 'no answer'), str(await page.evaluate('window.name'))[:30]))
  await close_context(context)
  # / 5.5 & 5.6. No trade is begun while the save waits for its answer, & trades go on once it is answered. The save is kept from the
  # / server for 3 seconds, & a trade is begun from inside the page 300 ms after Save is pressed, as a timer would begin one.
  context, page = await signed_in_page(browser)
  if page is None:
    check('5.5 a page could be signed in for a save held on its way', False)
    return
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  record = await watch_actions(page, 'lifetime')
  await page.evaluate("setTimeout(function () { HRC2SignIn.exchange(null); }, 300); document.getElementById('hrc2FileLifetimeSave').click();")
  answered = await action_answered(record, 'lifetime')
  check('5.5 no trade is begun while the save waits for its answer', answered and record['trades_while_holding'] == [],
    (record['outcomes'].get('lifetime', 'no answer'), len(record['trades_while_holding'])))
  key_before = str(await page.evaluate('window.name'))
  traded = await page.evaluate('new Promise(function (resolve) { HRC2SignIn.exchange(function (done) { resolve(done); }); })')
  key_after = str(await page.evaluate('window.name'))
  check('5.6 trades go on once the save is answered', traded is True and held_key(key_after) not in ('', held_key(key_before)), (traded, key_before[-6:], key_after[-6:]))
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Watches a page's trades, & loses the answer to the first one begun once the record is armed, from v4.4.7. Gives the record its route
# / fills in. The lost trade reaches the server & is answered there, & the page is handed a network error in place of the answer, or,
# / with hold, is handed nothing until the check takes the page away & lets held go. lost is the key & the number the lost trade sent,
# / & lost_key the key its answer carried. answers lists each trade sent after it, with its key & number, its outcome & its key.
async def lose_a_trade(page, hold):
  record = {'armed': False, 'lost': None, 'lost_key': '', 'answers': [], 'held': False}
  async def route_trade(route):
    if not is_trade(route.request):
      await route.continue_()
      return
    posted = urllib.parse.parse_qs(route.request.post_data or '')
    sent = (posted.get('SignInKey', [''])[0], posted.get('SignInNonce', [''])[0])
    try: response = await route.fetch()
    except Exception:
      try: await route.abort()
      except Exception: pass
      return
    answer = sign_in_reply(await response.text())
    if record['armed'] and record['lost'] is None:
      record['lost'], record['lost_key'] = sent, str(answer.get('Key', ''))
      if hold:
        record['held'] = True
        for _ in range(40):
          if not record['held']: break
          await asyncio.sleep(0.25)
      try: await route.abort('failed')
      except Exception: pass
      return
    record['answers'].append((sent, str(answer.get('Outcome', '')), str(answer.get('Key', ''))))
    try: await route.fulfill(response=response)
    except Exception: pass
  await page.route(URL + '*', route_trade)
  return record
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 6. A trade whose answer is lost, from v4.4.7. Until v4.4.7 the page kept the key that trade spent, & its next trade presented it,
# / which ended the sign in with the warning that somebody else may have held a copy of the key.
async def part_six(browser):
  # / 6.1 to 6.4. The answer is lost to the network, & the page stays.
  context, page = await signed_in_page(browser)
  if page is None:
    check('6.1 a page could be signed in for Part 6', False)
    return
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  record = await lose_a_trade(page, False)
  record['armed'] = True
  traded = await page.evaluate('new Promise(function (resolve) { HRC2SignIn.exchange(function (done) { resolve(done); }); })')
  name_after_loss = str(await page.evaluate('window.name'))
  lost_key, lost_nonce = record['lost'] if record['lost'] else ('', '')
  check('6.1 a trade whose answer is lost leaves the page holding the key & the number it sent, beside each other in the tab', traded is False and record['lost_key'] != ''
    and re.fullmatch(r'[a-f0-9]{32}', lost_nonce) is not None and name_after_loss == 'HRC2-SIGNIN:' + lost_key + ':T' + lost_nonce, (traded, record['lost_key'][:12], lost_nonce, name_after_loss[-50:]))
  again = await page.evaluate('new Promise(function (resolve) { HRC2SignIn.exchange(function (done) { resolve(done); }); })')
  first_after = record['answers'][0] if record['answers'] else (('', ''), '', '')
  check('6.2 the trade is asked again with the same key & the same number', record['lost'] is not None and first_after[0] == (lost_key, lost_nonce), (first_after[0][0][:12], first_after[0][1]))
  check('6.3 & is answered with the key the lost answer carried', again is True and first_after[1] == 'exchanged' and first_after[2] == record['lost_key'] != '', (first_after[1], first_after[2][:12]))
  interval = int(await page.evaluate('HRC2SignIn.interval'))
  name_now = await key_after_trade(page, str(await page.evaluate('window.name')), interval * 3)
  check('6.4 the page keeps that key, trades on from it & stays signed in', held_key(name_now) not in ('', record['lost_key']) and await page.locator('#hrc2SignOut').count() > 0
    and await page.evaluate('HRC2SignIn.signedIn') is True and all(answer[1] == 'exchanged' for answer in record['answers']), [answer[1] for answer in record['answers']])
  await close_context(context)
  # / 6.5 to 6.7. The page is left while a trade is under way, by a link followed in the same tab, & the answer is lost with it.
  context, page = await signed_in_page(browser)
  if page is None:
    check('6.5 a page could be signed in for a page left during a trade', False)
    return
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  record = await lose_a_trade(page, True)
  record['armed'] = True
  await page.evaluate('HRC2SignIn.exchange(null)')
  for _ in range(40):
    if record['held']: break
    await asyncio.sleep(0.25)
  name_while_held = str(await page.evaluate('window.name'))
  lost_key, lost_nonce = record['lost'] if record['lost'] else ('', '')
  check('6.5 a page left while its trade is under way leaves the key & the number in the tab', record['held'] and lost_nonce != '' and name_while_held == 'HRC2-SIGNIN:' + lost_key + ':T' + lost_nonce,
    name_while_held[-50:])
  await page.goto(URL)
  record['held'] = False
  came_back = False
  for _ in range(60):
    await asyncio.sleep(0.25)
    try:
      if await page.locator('#hrc2SignOut').count() > 0:
        came_back = True
        break
    except Exception: pass
  first_after = record['answers'][0] if record['answers'] else (('', ''), '', '')
  check('6.6 the page it went to asks again with them, & is answered with the key the lost answer carried', record['lost'] is not None and first_after[0] == (lost_key, lost_nonce)
    and first_after[1] == 'exchanged' and first_after[2] == record['lost_key'] != '', (first_after[0][0][:12], first_after[0][1], first_after[1]))
  check('6.7 & it comes back signed in, & nothing ended the sign in', came_back and all(answer[1] == 'exchanged' for answer in record['answers']), (came_back, [answer[1] for answer in record['answers']]))
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Uploads a text file of the size given from inside the page, as Dropzone does: a script's request to the core with a form holding the
# / session's tokens & the file, which the sign in script sends once the core has given a pass for it. Gives the status & the seconds.
UPLOAD_FILE = ("([name, size]) => new Promise(function (resolve) { var form = new FormData(); var request = new XMLHttpRequest(); var began = Date.now(); "
  "form.append('Token1', HRC2SignIn.tokens.Token1 || ''); form.append('Token2', HRC2SignIn.tokens.Token2 || ''); "
  "form.append('file', new File([new Array(size + 1).join('a')], name, { type: 'text/plain' })); request.open('POST', HRC2SignIn.endpoint, true); "
  "request.onload = function () { resolve([request.status, (Date.now() - began) / 1000]); }; "
  "request.onerror = function () { resolve([0, (Date.now() - began) / 1000]); }; request.send(form); })")
# / Asks the core for the list of the files the request's folder holds, from inside the page, with the key the page holds. The list is the
# / fragment the file list's own script fetches, because the page it is drawn in holds no file's name until that script has run.
LIST_FILES = ("() => new Promise(function (resolve) { var request = new XMLHttpRequest(); request.open('POST', HRC2SignIn.endpoint + '?showFiles=1&fileListOnly=1', true); "
  "request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded'); request.onload = function () { resolve(request.responseText); }; "
  "request.onerror = function () { resolve(''); }; request.send('Token1=' + encodeURIComponent(HRC2SignIn.tokens.Token1 || '') + '&Token2=' + "
  "encodeURIComponent(HRC2SignIn.tokens.Token2 || '')); })")
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 7. An upload sent with a pass, from v4.4.7. Until v4.4.7 an upload was judged by the key it was sent with once the whole of it had
# / arrived, & a page that traded its key twice while it was sent had spent that key, so the upload was a visitor's. The browser is made
# / to send the upload slowly by its own network conditions, which it applies to the body & not to the request's first line.
async def part_seven(browser):
  context, page = await signed_in_page(browser)
  if page is None:
    check('7.1 a page could be signed in for Part 7', False)
    return
  await page.wait_for_function('HRC2SignIn.waiting === null', timeout=30000)
  interval = int(await page.evaluate('HRC2SignIn.interval'))
  moments, passes = [], []
  def note_request(request):
    action = action_of(request)
    if action != '': moments.append((action, time.time()))
    elif request.method == 'POST' and 'multipart/form-data' in str(request.headers.get('content-type', '')): moments.append(('upload', time.time()))
  async def note_response(response):
    if action_of(response.request) != 'pass': return
    try: passes.append(str(sign_in_reply(await response.text()).get('Pass', '')))
    except Exception: passes.append('')
  page.on('request', note_request)
  page.on('response', lambda response: asyncio.ensure_future(note_response(response)))
  # / 7.1 to 7.3. An upload slowed to 40 kilobytes a second, & long enough to take two trades & four seconds more.
  cdp = await context.new_cdp_session(page)
  await cdp.send('Network.enable')
  await cdp.send('Network.emulateNetworkConditions', {'offline': False, 'latency': 0, 'downloadThroughput': -1, 'uploadThroughput': 40 * 1024})
  slow_name = 'hrc2-test-upload-%s.txt' % secrets.token_hex(6)
  slow_status, slow_seconds = await page.evaluate(UPLOAD_FILE, [slow_name, 40 * 1024 * (interval * 2 + 4)])
  slow_ended = time.time()
  await cdp.send('Network.emulateNetworkConditions', {'offline': False, 'latency': 0, 'downloadThroughput': -1, 'uploadThroughput': -1})
  await asyncio.sleep(0.5)
  uploads = [moment for action, moment in moments if action == 'upload']
  asked = [moment for action, moment in moments if action == 'pass']
  trades_during = [moment for action, moment in moments if action == 'exchange' and uploads != [] and uploads[0] < moment < slow_ended]
  check('7.1 an upload asks the core for a pass, & is sent once it is given', asked != [] and uploads != [] and asked[0] <= uploads[0] and passes != []
    and re.fullmatch(r'[a-f0-9]{96}', passes[0]) is not None, (len(asked), len(uploads), len(passes)))
  check('7.2 the upload took long enough for the page to trade its key twice while it was sent', slow_status != 0 and slow_seconds >= interval * 2 and len(trades_during) >= 2,
    (slow_status, slow_seconds, len(trades_during)))
  listed = await page.evaluate(LIST_FILES)
  check('7.3 & it was kept as the signed in user\'s, whose files list it, & the page stays signed in', slow_status == 200 and slow_name in listed
    and await page.locator('#hrc2SignOut').count() > 0, (slow_status, slow_name in listed))
  # / 7.4 & 7.5. The same upload sent again, with the pass it was sent with & without the key, is refused, & so is one with a pass the
  # / core never gave. Each is sent outside the page, as anybody holding a copy of it could send it. The copy is sent at once, inside the
  # / seconds a pass may be taken up in, so only its being spent refuses it.
  small_name = 'hrc2-test-upload-%s.txt' % secrets.token_hex(6)
  passes_before = len(passes)
  small_status, small_seconds = await page.evaluate(UPLOAD_FILE, [small_name, 2048])
  await asyncio.sleep(0.3)
  small_pass = passes[passes_before] if len(passes) > passes_before else ''
  tokens = await page.evaluate("[HRC2SignIn.tokens.Token1 || '', HRC2SignIn.tokens.Token2 || '']")
  copied = await context.request.post(URL, multipart={'Token1': tokens[0], 'Token2': tokens[1], 'SignInPass': small_pass,
    'file': {'name': small_name, 'mimeType': 'text/plain', 'buffer': b'a' * 2048}})
  forged = await context.request.post(URL, multipart={'Token1': tokens[0], 'Token2': tokens[1], 'SignInPass': small_pass[:32] + secrets.token_hex(32),
    'file': {'name': small_name, 'mimeType': 'text/plain', 'buffer': b'a' * 2048}})
  check('7.4 the same upload sent again with its pass & without the key is refused with 403, & answered signed-out', small_status == 200 and re.fullmatch(r'[a-f0-9]{96}', small_pass) is not None
    and copied.status == 403 and sign_in_reply(await copied.text()).get('Outcome') == 'signed-out', (small_status, small_pass[:8], copied.status))
  check('7.5 so is an upload with a pass the core never gave', forged.status == 403, forged.status)
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
# / Part 8. A page being left, from v4.5.0. A browser goes on running a page after a reload or an address begins, until the next one arrives.
async def part_eight(browser):
  async def is_back(page, seconds):
    for _ in range(int(seconds * 4)):
      await asyncio.sleep(0.25)
      try:
        if await page.locator('#hrc2SignOut').count() > 0: return True
      except Exception: pass
    return False
  # / Gives the key a page is asked for with, or an empty string. A signed in page came by a form, so a reload of it posts the key that form
  # / carried, which the page has traded since. What the script asks for again carries the key the tab holds.
  def key_posted(request):
    if not request.is_navigation_request() or request.method != 'POST': return ''
    return urllib.parse.parse_qs(request.post_data or '').get('SignInKey', [''])[0]
  def without_key(request): return re.sub(r'&?SignInKey=[^&]*', '', request.post_data or '')
  # / A page that took the browser away from an answer it was still waiting for has no route left to go on with.
  async def go_on(route, **changes):
    try: await route.continue_(**changes)
    except Exception: pass
  for number, way in (('8.1', 'a reload'), ('8.2', 'an address')):
    context, page = await signed_in_page(browser)
    if page is None:
      check(number + ' a page could be signed in for Part 8', False)
      return
    await settled_key(page)
    record = {'holds': 1, 'outcomes': []}
    async def hold_first(route):
      if route.request.is_navigation_request() and record['holds'] > 0:
        record['holds'] -= 1
        await asyncio.sleep(8)
      await go_on(route)
    async def note_trade(response):
      if not is_trade(response.request): return
      try: record['outcomes'].append(str(sign_in_reply(await response.text()).get('Outcome', '')))
      except Exception: pass
    await page.route(URL + '*', hold_first)
    page.on('response', lambda response: asyncio.ensure_future(note_trade(response)))
    if way == 'a reload': await page.reload(wait_until='commit')
    else: await page.goto(URL + '?color=blue', wait_until='commit')
    check(number + ' a page left by ' + way + ', with the next one 8 seconds away, comes back signed in', await is_back(page, 15), record['outcomes'])
    await close_context(context)
  # / 8.3. The user reloads again once the page has asked to be drawn signed in & before that answer comes. The key a reload posts is taken out,
  # / because the core answers one signed in for the few seconds after it is traded, & a page left for longer than that is what is tried.
  context, page = await signed_in_page(browser)
  if page is None:
    check('8.3 a page could be signed in for a page reloaded twice', False)
    return
  await settled_key(page)
  asked = asyncio.Event()
  keys_seen = []
  async def hold_revival(route):
    key = key_posted(route.request)
    if key != '' and key not in keys_seen: keys_seen.append(key)
    if key != '' and key == keys_seen[0]:
      await go_on(route, post_data=without_key(route.request))
      return
    if key != '' and not asked.is_set():
      asked.set()
      await asyncio.sleep(4)
    await go_on(route)
  # / Playwright's own reload waits for the page that is on its way, so the second is asked of the browser itself, as a user's key is.
  browser_itself = await context.new_cdp_session(page)
  await page.route(URL + '*', hold_revival)
  await page.reload(wait_until='commit')
  try: await asyncio.wait_for(asked.wait(), 20)
  except Exception: pass
  await browser_itself.send('Page.reload')
  await asyncio.sleep(1)
  check('8.3 a page reloaded again before it is back comes back signed in', asked.is_set() and await is_back(page, 15), asked.is_set())
  await close_context(context)
  # / 8.4. Every page asked for with the key is drawn unsigned, as it is where the server would not take it.
  context, page = await signed_in_page(browser)
  if page is None:
    check('8.4 a page could be signed in for a page that never comes back', False)
    return
  await settled_key(page)
  asked_with = []
  async def take_key_out(route):
    if key_posted(route.request) == '':
      await go_on(route)
      return
    asked_with.append(key_posted(route.request))
    await go_on(route, post_data=without_key(route.request))
  await page.route(URL + '*', take_key_out)
  await page.reload(wait_until='commit')
  await asyncio.sleep(8)
  try: left_with = (await page.locator('#hrc2SignInLink').count() > 0, str(await page.evaluate('window.name')))
  except Exception as error: left_with = (False, str(error)[:80])
  check('8.4 a page that comes back unsigned gives up once it has asked once, & forgets the key', len(asked_with) == 2 and asked_with[0] != asked_with[1] and left_with == (True, ''), (len(asked_with), left_with[0], left_with[1][-4:]))
  await close_context(context)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
async def main():
  async with async_playwright() as playwright:
    try: browser = await playwright.chromium.launch()
    except Exception as error:
      print('Chromium could not start: ' + str(error).splitlines()[0])
      return 2
    started = True
    if '1' in PARTS: started = await part_one(browser)
    if not started:
      await browser.close()
      return 2
    if '2' in PARTS: await part_two(browser)
    if '3' in PARTS: await part_three(browser)
    if '4' in PARTS: await part_four(browser)
    if '5' in PARTS: await part_five(browser)
    if '6' in PARTS: await part_six(browser)
    if '7' in PARTS: await part_seven(browser)
    if '8' in PARTS: await part_eight(browser)
    await browser.close()
  print('hrconvert2-test-signin: %d checks, %d passed, %d failed.' % (CHECKS, CHECKS - FAILURES, FAILURES), flush=True)
  return 0 if FAILURES == 0 else 1

sys.exit(asyncio.run(main()))
# / -----------------------------------------------------------------------------------
