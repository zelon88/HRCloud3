# HRCloud3 v1.1.6. The browser check's second half, which drives HRCloud3's pages in headless Chrome. HRCloud3's own, from v0.9.9, & in
# the repository from v1.1.3. browsercheck.sh, beside it, installs HRCloud3 inside contained-out.sh & runs it as:
#   python3 -I browsercheck.py [mark] <level>
# Every request the browser sends is answered here: cloudCore.php through php-cgi as www-data, as Apache would hand it over, by a server
# the browser connects to on the sandbox's loopback, & every other address from the hosted location. A request for any other site is
# refused, & is a problem. It drives what a user & an
# administrator do, & holds each page to what it should say & do, & what each leaves on the disk to what the documents say it is.
# It reports every console message, page error, failed request & answer of 400 or more, saves each page's HTML as the server sent it,
# & each page's as the browser held it where a step says, & a screenshot of each step, into /mnt/out, with every check it made in
# browsercheck.json. It prints each check, & each problem as a line naming its kind, its step & what was wrong, of which FAILED is a
# check that did not hold, & ends with how many checks passed & how many problems there were. It exits 1 where there was a problem.
# From v1.1.3's second delivery it names the browser's version on the line before the last, & a frame another site's page holds is
# judged refused by what the browser reports of the refusal, never by how the browser names or addresses the frame.
# From v1.1.4 a step that reloads the Files page waits for the Files page itself before it reads what only that page holds, because a
# reload first draws the sign in page, which trades the key & draws the Files page again.
# From v1.1.4 as well, cloudCore.php is handed what the browser says of where each request is going, as Sec-Fetch-Dest, Sec-Fetch-Site &
# Sec-Fetch-Mode, & every header it sends twice, as Apache hands them over & sends them. The browser adds those three after a route sees
# a request, so a request for cloudCore.php is let go on, to a server here on the sandbox's loopback, which reads them as Apache would.
# The App Launcher draws Notes, & a step drives Notes in its sandboxed frame, keeps, renames, reads back & deletes a note, & holds the
# frame & the App Core to what ABOUT_APPS.txt says.
# From v1.1.5 the stand-in hands PHP the moment each request's first line arrived as REQUEST_TIME_FLOAT, as Apache's PHP module does,
# through a file PHP runs before cloudCore.php, because PHP's CGI takes that moment only once the request's body has arrived, & would
# have a pass judge a long upload late where Apache would not. A step sends an upload the browser's own network conditions slow until
# the page has traded its key twice, & finds it signed in by its pass & kept as its user's, sealed with her key at the user level.
# Another loses the answer to a trade, to the network & with the page left during it, & finds the page asks again with the same key &
# number & stays signed in, as HRConvert2 v4.4.7's own browser check finds of its page.
# From v1.1.6 a step reloads a page, & another leaves one by an address, with the next page slow to come, & has the old one try to trade its
# key meanwhile, & finds the next signed in. Notes is held to never writing over a note unseen, & never losing what is typed, where a note
# is changed before its first save, where one deleted somewhere else is kept again & changed again, & where the server is slow to answer as
# one note takes another's place. The bar above an app is held to going back to the file's own folder, two below the top.
# HRC3_CHROME names the browser to run. Where it is not set, /usr/bin/google-chrome is run where there is one, & the Chromium
# Playwright installs where there is not. The browser runs with no sandbox of its own, because it is inside bubblewrap's.
# It removes nothing. What it writes is in /mnt/out, & in the memory the sandbox gives the installation, /tmp among it.
# See Documentation/Build/Tests/README.txt.
import sys, os, re, json, time, pwd, subprocess, urllib.parse, hashlib, traceback, socket, threading, http.server, struct, zlib, math
from playwright.sync_api import sync_playwright

HERE = os.path.dirname(os.path.abspath(__file__))
CHROME = os.environ.get('HRC3_CHROME', '') or ('/usr/bin/google-chrome' if os.path.isfile('/usr/bin/google-chrome') else '')

MARK = (len(sys.argv) > 1 and sys.argv[1] == 'mark')
# / From v1.0.3 the level Drive is kept at, none, install or user. At user the driver also seals, makes a recovery key, resets & unlocks.
LEVEL = sys.argv[2] if len(sys.argv) > 2 else 'none'
DRIVE_NOTES = {'none': '', 'install': ' Its files are kept encrypted on the server.',
               'user': ' Its files are encrypted with your own key, which only your password or your recovery key opens.', 'choice': '',
               'compress': ' Its files are kept encrypted on the server.'}
# / From v1.1.1 LEVEL compress keeps Drive at the install level & offers its users to compress what they add to it, & Team at the install
# / level, where everything is compressed. The driver turns it on in Settings, uploads a file that shrinks, & turns it off again.
COMPRESS_NOTE = ('Your files take less room, and less of your storage, while the library keeps them encrypted. What you add is compressed from then on, '
                 'and what is there already stays as it is. The server can tell how far each part of a file shrank, though never what it holds.')
# / From v1.0.4 LEVEL choice keeps Drive at none & lets its users raise it to user, & the driver raises & lowers it in Settings, & sets
# / --Recovery Keys-- to required & to forbidden, as a user sees each.
HOSTED = '/var/www/html/HRProprietary/HRCloud3'
PREFIX = '/HRProprietary/HRCloud3/'
BASE = 'http://localhost' + PREFIX
OUT = '/mnt/out'
PASSWORD = open('/tmp/alice.txt').read().strip()
# / From v1.1.2 the password of dana, an administrator, who drives the Admin page.
ADMIN_PASSWORD = open('/tmp/dana.txt').read().strip()
TYPES = {'.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.html': 'text/html', '.ico': 'image/x-icon', '.webp': 'image/webp', '.woff2': 'font/woff2'}
problems, notes, requests, pages, chatter = [], [], [], [], []
# / From v1.1.5 when the stand-in answered each request for cloudCore.php, with its SignInAction, its StorageAction & its status, so a step
# / can say which trades were answered while an upload was still arriving.
moments = []
# / From v1.1.6 the seconds the stand-in holds back its answer to a page a browser asks for, & to an action of a library, as a slow server or
# / a slow network would, so a step can act while the browser waits. The answer is made at once, & only its sending waits.
held_back = {'page': 0.0, 'storage': 0.0}
# / From v1.1.5 the file PHP runs before cloudCore.php, which gives REQUEST_TIME_FLOAT the moment the request's first line arrived, as the
# / stand-in hands it over in HRC3_REQUEST_BEGAN. Apache's PHP module gives that moment, & PHP's CGI gives the moment the body had arrived.
REQUEST_BEGAN = '/tmp/request-began.php'
step = {'name': 'start'}
# / From v1.0.5 the names of the fields each account action sent, by the action, so a check sees that a name drawn beside a password is never sent.
sent = {}
# / From v1.1.0 the password the account has now, which a sealed name is opened with on the disk, & what a row shows for a name that is hidden.
state = {'password': PASSWORD}
answered = []
HIDDEN = 'Hidden name ('
# / From v1.1.3's second delivery the browser's version & where it was run from, printed with the result & kept in browsercheck.json,
# / because what a browser reports can change between its versions.
BROWSER = {'version': '', 'executable': CHROME or 'the Chromium Playwright installs'}
# / From v1.1.4 what the step apps-asks has Notes's frame ask the page around it, by message, as an app would: a folder above its own, a
# / name that climbs, an operation that is not one, & a folder inside its own that is not there. It answers each by its Id.
APPS_ASKS = '''() => new Promise((resolve) => {
  const outcomes = {};
  addEventListener('message', (event) => {
    if (event.source !== parent || !event.data || event.data.Id < 900) return;
    outcomes[event.data.Id] = event.data.Outcome;
    if (Object.keys(outcomes).length === 4) resolve(outcomes); });
  parent.postMessage({ HRC3App: 1, Id: 900, Op: 'list', Folder: ['..'] }, '*');
  parent.postMessage({ HRC3App: 1, Id: 901, Op: 'read', Name: '../Groceries.txt' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 902, Op: 'format' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 903, Op: 'list', Folder: ['Apps'] }, '*');
  setTimeout(() => resolve(outcomes), 15000); })'''
# / From v1.1.4 what the step apps-asks has Notes's frame ask as well: hello, which names the library & the folder it keeps notes in, &
# / unsaved, with something that is neither true nor false, which the page takes as false. It hands back each answer by its Id.
APPS_HELLO = '''() => new Promise((resolve) => {
  const replies = {};
  addEventListener('message', (event) => {
    if (event.source !== parent || !event.data || (event.data.Id !== 910 && event.data.Id !== 911)) return;
    replies[event.data.Id] = event.data;
    if (Object.keys(replies).length === 2) resolve(replies); });
  parent.postMessage({ HRC3App: 1, Id: 910, Op: 'hello' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 911, Op: 'unsaved', Unsaved: 'yes' }, '*');
  setTimeout(() => resolve(replies), 15000); })'''
# / From v1.1.6 what the step open-images has Images's frame ask the page around it: hello, which names the file it was opened with, open,
# / twice, which reads that file, & read & list, which an app that did not ask for storage may not. It hands back each answer by its Id,
# / with how many bytes each open was handed in place of the bytes.
OPEN_ASKS = '''() => new Promise((resolve) => {
  const replies = {};
  addEventListener('message', (event) => {
    if (event.source !== parent || !event.data || event.data.Id < 920 || event.data.Id > 924) return;
    const reply = Object.assign({}, event.data);
    if (reply.Bytes instanceof ArrayBuffer) reply.Bytes = reply.Bytes.byteLength;
    replies[event.data.Id] = reply;
    if (Object.keys(replies).length === 5) resolve(replies); });
  parent.postMessage({ HRC3App: 1, Id: 920, Op: 'hello' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 921, Op: 'open' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 922, Op: 'open', Name: 'notes.txt' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 923, Op: 'read', Name: 'Day <1>.png' }, '*');
  parent.postMessage({ HRC3App: 1, Id: 924, Op: 'list' }, '*');
  setTimeout(() => resolve(replies), 15000); })'''
# / From v1.1.6 what the steps on Notes have the app page do, as somewhere else would: write a note in Apps/Notes over whatever it is, naming
# / no version, or move one to the trash, through the Storage Core's own actions, as the page's own script, stamped with its key.
WRITE_ELSEWHERE = '''([name, text]) => new Promise((resolve) => {
  HRC3Apps.send([['StorageAction', 'write'], ['StorageLibrary', 'Drive'], ['StorageFolder', 'Apps/Notes'], ['StorageName', name], ['StorageWriteMode', 'over']],
    new Blob([text], { type: 'application/octet-stream' }), false, (reply) => resolve(reply ? reply.Outcome : 'no-answer')); })'''
DELETE_ELSEWHERE = '''(name) => new Promise((resolve) => {
  HRC3Apps.send([['StorageAction', 'delete'], ['StorageLibrary', 'Drive'], ['StorageFolder', 'Apps/Notes'], ['StorageName', name]], null, false,
    (reply) => resolve(reply ? reply.Outcome : 'no-answer')); })'''


# / From v1.1.6 a picture of 3 by 2 pixels, as a PNG, which Images is opened with.
def png_bytes(width, height, color):
    def chunk(kind, data):
        return struct.pack('>I', len(data)) + kind + data + struct.pack('>I', zlib.crc32(kind + data) & 0xffffffff)
    rows = b''.join(b'\x00' + bytes(color) * width for row in range(height))
    return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', width, height, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(rows)) + chunk(b'IEND', b'')


# / From v1.1.6 a second of a tone, as a WAV of 8,000 samples a second, which Music is opened with.
def wav_bytes(seconds, rate=8000):
    samples = b''.join(struct.pack('<h', int(6000 * math.sin(2 * math.pi * 440 * index / rate))) for index in range(int(seconds * rate)))
    return (b'RIFF' + struct.pack('<I', 36 + len(samples)) + b'WAVEfmt ' + struct.pack('<IHHIIHH', 16, 1, 1, rate, rate * 2, 2, 16) + b'data'
            + struct.pack('<I', len(samples)) + samples)


TINY_PNG = png_bytes(3, 2, (40, 120, 200))
TINY_WAV = wav_bytes(1)
# / From v1.1.4 what the step apps-keep has the app page do once Notes holds what was typed: wait until the page is told it is not kept,
# / & then say whether the page asks before it is left, as a browser asks where beforeunload is cancelled. A page that is never told so
# / within 20 seconds says so.
LEAVING_ASKS = '''() => new Promise((resolve) => {
  const started = Date.now();
  const look = () => {
    if (HRC3Apps.unsaved === true) resolve(window.dispatchEvent(new Event('beforeunload', { cancelable: true })) ? 'lets go' : 'asks');
    else if (Date.now() - started > 20000) resolve('never told');
    else setTimeout(look, 10); };
  look(); })'''

# / Opens every name beneath a folder of a library with sodium alone, by the tool beside this one, with the data key & the account's keys under
# / the password given, & hands back each entry by the path a user sees, & every name on the disk that is not sealed.
def shown(folder, password=''):
    keys_folder = '/DATA/HRCloud3/Accounts/Keys'
    records = sorted(name for name in os.listdir(keys_folder) if name.endswith('.php')) if os.path.isdir(keys_folder) else []
    record = os.path.join(keys_folder, records[0]) if len(records) == 1 else ''
    done = subprocess.run(['php', os.path.join(HERE, 'shownames.php'), folder, '/DATA/HRCloud3/Secrets/hrcloud3-data-key.php', record, password],
                          capture_output=True, timeout=300)
    found = json.loads(done.stdout.decode('utf-8', 'replace') or '{}')
    return {entry['Shown']: entry for entry in found.get('Entries', [])}, found.get('Plain', []), found.get('Keys', [])

# / Says whether every folder beneath one keeps the IV its names are sealed under.
def ivs_kept(folder):
    for at, names, files in os.walk(folder):
        if not os.path.isfile(os.path.join(at, ' .hrcloud3-iv')):
            return False
    return True

def run_cgi(method, query, body, content_type, fetched=None, began=0.0):
    env = ['REDIRECT_STATUS=200', 'GATEWAY_INTERFACE=CGI/1.1', 'REQUEST_METHOD=' + method, 'QUERY_STRING=' + query,
           'SCRIPT_FILENAME=' + HOSTED + '/cloudCore.php', 'SCRIPT_NAME=' + PREFIX + 'cloudCore.php',
           'REQUEST_URI=' + PREFIX + 'cloudCore.php' + ('?' + query if query else ''), 'SERVER_NAME=localhost', 'SERVER_PORT=80',
           'REMOTE_ADDR=127.0.0.1', 'HTTP_HOST=localhost', 'HTTP_USER_AGENT=browsercheck', 'SERVER_PROTOCOL=HTTP/1.1',
           'CONTENT_TYPE=' + (content_type or ''), 'CONTENT_LENGTH=' + str(len(body))]
    # / From v1.1.4 what the browser says of where a request is going, as Apache hands each header over.
    for name, value in sorted((fetched or {}).items()):
        if value:
            env.append('HTTP_' + name.upper().replace('-', '_') + '=' + value)
    # / From v1.1.5 when the request's first line arrived, which the file PHP runs first makes REQUEST_TIME_FLOAT, as Apache's module would.
    if began > 0:
        env.append('HRC3_REQUEST_BEGAN=%.6f' % began)
    done = subprocess.run(['runuser', '-u', 'www-data', '--', 'env', '-i'] + env + ['php-cgi', '-d', 'sendmail_path=/tmp/sendmail.sh', '-d', 'auto_prepend_file=' + REQUEST_BEGAN],
                          input=body, capture_output=True, timeout=120)
    raw = done.stdout
    split = raw.find(b'\r\n\r\n')
    gap = 4
    if split < 0:
        split, gap = raw.find(b'\n\n'), 2
    head, payload = (raw[:split], raw[split + gap:]) if split >= 0 else (b'', raw)
    status, headers, lines = 200, {}, []
    for line in head.decode('latin-1').splitlines():
        if ':' not in line:
            continue
        name, value = line.split(':', 1)
        if name.lower() == 'status':
            status = int(value.strip().split()[0])
            continue
        # / From v1.1.4 every header is sent as PHP sent it, a header sent twice twice, as Apache sends them. The record of a page holds
        # / one sent twice as one, its values joined by a comma, as a browser reads two.
        lines.append((name.strip(), value.strip()))
        if name.strip() in headers:
            headers[name.strip()] += ', ' + value.strip()
        else:
            headers[name.strip()] = value.strip()
    if done.stderr.strip():
        problems.append(('php-stderr', step['name'], done.stderr.decode('utf-8', 'replace')[:400]))
    return status, headers, payload, lines

# / Notes what one request for cloudCore.php sent & was answered, as every check that counts requests reads it, & saves each page it was
# / answered with. One at a time, because the server here answers requests side by side.
keeping = threading.Lock()
def keep_request(method, query, body, content_type, status, headers, payload):
    with keeping:
        if 'x-www-form-urlencoded' in content_type:
            fields = urllib.parse.parse_qs(body.decode('utf-8', 'replace'), keep_blank_values=True)
            if fields.get('SignInAction', [''])[0] != '':
                sent[fields['SignInAction'][0]] = sorted(fields)
            # / From v1.1.0 what each sign in & registration was answered, so a step that waits in vain says what the page was told.
            if fields.get('SignInAction', [''])[0] in ('signin', 'register'):
                answered.append((step['name'], fields['SignInAction'][0], status, payload[:300].decode('utf-8', 'replace')))
        # / From v1.1.3 a request a library is asked with, which a page's script sends as a multipart form, names its StorageAction too.
        storage_action = re.search(rb'name="StorageAction"\r\n\r\n([a-z-]{1,32})\r\n', body)
        moments.append((time.time(), urllib.parse.parse_qs(body.decode('utf-8', 'replace')).get('SignInAction', [''])[0], storage_action.group(1).decode('ascii') if storage_action else '', status))
        requests.append((step['name'], method, 'cloudCore.php' + ('?' + query if query else ''), status, urllib.parse.parse_qs(body.decode('utf-8', 'replace')).get('SignInAction', [''])[0],
            storage_action.group(1).decode('ascii') if storage_action else ''))
        if b'<!doctype html>' in payload[:600].lower():
            name = '%02d-%s.html' % (len(pages) + 1, step['name'])
            open(os.path.join(OUT, name), 'wb').write(payload)
            pages.append((name, status, headers))

# / From v1.1.4 the stand-in for Apache, which answers cloudCore.php through php-cgi, & reads what the browser says of where each request
# / is going as Apache hands it over. The route lets nothing else go on to it, but Chrome asks for a page's icon itself, past the route,
# / so a file of the hosted location is answered as the route answers one. Anything else is answered 404, & is a problem, unrouted-request.
class Apache(http.server.BaseHTTPRequestHandler):
    protocol_version = 'HTTP/1.1'

    def log_message(self, form, *arguments):
        return

    def answer_request(self):
        # / From v1.1.5 the moment the request's first line & headers arrived, before its body, as Apache's PHP module hands it over.
        began = time.time()
        address = urllib.parse.urlsplit(self.path)
        length = int(self.headers.get('Content-Length') or 0)
        body = self.rfile.read(length) if length > 0 else b''
        content_type = self.headers.get('Content-Type', '') or ''
        relative = address.path[len(PREFIX):] if address.path.startswith(PREFIX) else ''
        target = os.path.normpath(os.path.join(HOSTED, relative)) if relative not in ('', 'cloudCore.php') else ''
        if target != '' and target.startswith(HOSTED + '/') and os.path.isfile(target) and not target.endswith('.php') and self.command in ('GET', 'HEAD'):
            requests.append((step['name'], self.command, relative, 200, ''))
            status, lines, payload = 200, [('Content-Type', TYPES.get(os.path.splitext(target)[1], 'application/octet-stream'))], open(target, 'rb').read()
        elif relative != 'cloudCore.php':
            problems.append(('unrouted-request', step['name'], 'http://localhost' + self.path))
            status, lines, payload = 404, [('Content-Type', 'text/plain; charset=utf-8')], b'Not found'
        else:
            fetched = {name: self.headers.get(name, '') or '' for name in ('sec-fetch-dest', 'sec-fetch-site', 'sec-fetch-mode')}
            status, headers, payload, lines = run_cgi(self.command, address.query, body, content_type, fetched, began)
            keep_request(self.command, address.query, body, content_type, status, headers, payload)
            if fetched['sec-fetch-dest'] == 'document' and held_back['page'] > 0:
                time.sleep(held_back['page'])
            elif b'name="StorageAction"' in body and held_back['storage'] > 0:
                time.sleep(held_back['storage'])
        self.send_response(status)
        for name, value in lines:
            if name.lower() not in ('content-length', 'connection', 'transfer-encoding', 'date', 'server'):
                self.send_header(name, value)
        self.send_header('Content-Length', str(len(payload)))
        self.end_headers()
        if self.command != 'HEAD':
            self.wfile.write(payload)

    do_GET = do_POST = do_HEAD = answer_request

# / The server answers on the sandbox's loopback alone, on port 80, as IPv4 & as IPv6 where the sandbox has it, because a browser may ask
# / either for localhost. The sandbox has a network of its own, which holds nothing but its loopback.
class Loopback(http.server.ThreadingHTTPServer):
    daemon_threads = True

class LoopbackSix(Loopback):
    address_family = socket.AF_INET6

def serve():
    # / From v1.1.5 the file PHP runs before cloudCore.php, as REQUEST_BEGAN says, which the web server account reads.
    with open(REQUEST_BEGAN, 'w', encoding='utf-8') as began_file:
        began_file.write("<?php\n// Written by browsercheck.py, which hands PHP's CGI the moment a request's first line arrived, as Apache's PHP module gives it.\n"
                         "if (isset($_SERVER['HRC3_REQUEST_BEGAN']) && preg_match('/^[0-9]{10}\\.[0-9]{6}$/D', (string)$_SERVER['HRC3_REQUEST_BEGAN']) === 1) {\n"
                         "  $_SERVER['REQUEST_TIME_FLOAT'] = (float)$_SERVER['HRC3_REQUEST_BEGAN'];\n  $_SERVER['REQUEST_TIME'] = (int)$_SERVER['REQUEST_TIME_FLOAT']; }\n"
                         "unset($_SERVER['HRC3_REQUEST_BEGAN']);\n")
    os.chmod(REQUEST_BEGAN, 0o644)
    try:
        servers = [Loopback(('127.0.0.1', 80), Apache)]
    except OSError as thrown:
        sys.stderr.write('The server cloudCore.php is answered by could not listen on 127.0.0.1, port 80: ' + str(thrown) + '\n')
        sys.exit(1)
    try:
        servers.append(LoopbackSix(('::1', 80), Apache))
    except OSError:
        pass
    for server in servers:
        threading.Thread(target=server.serve_forever, daemon=True).start()
    return servers

def answer(route, request):
    address = urllib.parse.urlsplit(request.url)
    path = address.path
    if address.netloc != 'localhost' or not path.startswith(PREFIX):
        problems.append(('foreign-request', step['name'], request.url))
        route.abort()
        return
    relative = path[len(PREFIX):]
    # / From v1.1.4 cloudCore.php is let go on to the server here, which the browser asks as it would Apache, with what it says of where
    # / the request is going, which it adds after a route sees the request. keep_request() notes it there.
    if relative == 'cloudCore.php':
        route.continue_()
        return
    target = os.path.normpath(os.path.join(HOSTED, relative))
    if not target.startswith(HOSTED + '/') or not os.path.isfile(target) or target.endswith('.php'):
        requests.append((step['name'], request.method, relative, 404, ''))
        route.fulfill(status=404, body=b'Not found')
        return
    requests.append((step['name'], request.method, relative, 200, ''))
    route.fulfill(status=200, headers={'Content-Type': TYPES.get(os.path.splitext(target)[1], 'application/octet-stream')}, body=open(target, 'rb').read())

def shot(page, name):
    page.screenshot(path=os.path.join(OUT, name + '.png'), full_page=True)

def expect(condition, text):
    (notes if condition else problems).append(('ok' if condition else 'FAILED', step['name'], text))

def status_text(page, selector):
    page.wait_for_function("(s) => { const e = document.querySelector(s); return e && !e.hidden && e.textContent.trim() !== ''; }", arg=selector, timeout=20000)
    return page.eval_on_selector(selector, 'e => e.textContent.trim()')

# / How many requests named an action, as SignInAction or, from v1.1.3, as StorageAction.
def sent_count(action):
    return len([entry for entry in requests if len(entry) > 4 and (entry[4] == action or (len(entry) > 5 and entry[5] == action))])

# / The record of an account, as the Authentication Core keeps it, read without the core, from v1.1.3.
def account_record(username):
    folder = '/DATA/HRCloud3/Accounts/Users'
    for name in sorted(os.listdir(folder)) if os.path.isdir(folder) else []:
        text = open(os.path.join(folder, name), encoding='utf-8', errors='replace').read()
        record = json.loads(text.split('\n', 1)[1]) if '\n' in text else {}
        if isinstance(record, dict) and record.get('Username') == username:
            return record
    return {}

def last_code():
    found = re.findall(r'is ([A-HJ-NP-Z2-9]{10})', open('/tmp/mailbox.txt').read())
    return found[-1] if found else ''

# / The reply a sign in action was answered with, from v1.1.5, read as the page's script reads it: the last line that is JSON holding SignIn.
def sign_in_reply(answer_text):
    for line in reversed(str(answer_text or '').splitlines()):
        try:
            parsed = json.loads(line.strip())
        except ValueError:
            continue
        if isinstance(parsed, dict) and isinstance(parsed.get('SignIn'), dict):
            return parsed['SignIn']
    return {}

SERVERS = serve()
with sync_playwright() as playwright:
    browser = playwright.chromium.launch(executable_path=(CHROME or None), args=['--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'])
    BROWSER['version'] = browser.version
    context = browser.new_context(viewport={'width': 1200, 'height': 800})
    context.route('**/*', answer)
    page = context.new_page()
    page.on('console', lambda message: (problems if message.type in ('error', 'warning') else chatter).append(('console-' + message.type, step['name'], message.text)))
    page.on('pageerror', lambda error: problems.append(('pageerror', step['name'], str(error))))
    # / A download is a frame's navigation that Chrome ends as aborted, so that one is noted rather than counted as a problem.
    page.on('requestfailed', lambda request: (chatter if (step['name'] in ('files-download', 'user-seal', 'user-unlock', 'choice-user', 'choice-required', 'install-found', 'user-found', 'compress-upload') and request.frame.name.startswith('hrc3FilesFrame')) else problems).append(('requestfailed', step['name'], request.url + ' ' + str(request.failure) + ' frame ' + request.frame.name)))
    page.on('dialog', lambda dialog: (problems.append(('dialog', step['name'], dialog.message)), dialog.dismiss()))

    # / From v1.1.5 a trade under way keeps its number beside the key in the tab, so what the tab holds is read once no trade is under way,
    # / in the same moment the page says none is.
    def idle_name():
        return str(page.wait_for_function('() => (HRC3SignIn.waiting === null) && window.name', timeout=30000).json_value())

    # / From v1.1.5 what a script hands back, or what is given in its place where the page went away or the script threw, so a step a
    # / planted fault breaks still reaches the checks that name what went wrong.
    def settle(script, fallback=None, argument=None):
        try:
            return page.evaluate(script) if argument is None else page.evaluate(script, argument)
        except Exception:
            return fallback

    step['name'] = 'signin-page'
    page.goto(BASE + 'cloudCore.php')
    expect(page.title() == 'Sign in - HRCloud3', 'the sign in page is drawn, titled ' + page.title())
    shot(page, '01-signin')
    for section in ('recover', 'signin'):
        link = page.locator("[data-hrc3-page]:not([hidden]) [data-hrc3-show='%s']" % section)
        if link.count() > 0:
            link.first.click()
            expect(page.locator("[data-hrc3-page='%s']" % section).is_visible(), 'the %s section shows' % section)
            if section != 'signin':
                shot(page, '01-signin-' + section)

    step['name'] = 'framed'
    # / From v1.1.2 a page of another site may not hold one of these pages in a frame. The page that tries has an origin of its own.
    # / From v1.1.3's second delivery the refusal is judged by what the browser reports of it: the sign in page's response blocked, as
    # / net::ERR_BLOCKED_BY_RESPONSE, & a console line naming the policy that blocked it. How a browser names or addresses a frame it
    # / refused changes between versions, as Chrome for Testing 158 gives one no name & no address, so neither is read. Without the
    # / policy the frame loads, & the browser reports neither.
    framer = context.new_page()
    reported = []
    framer.on('requestfailed', lambda request: reported.append(('requestfailed', request.url, str(request.failure))))
    framer.on('console', lambda message: reported.append(('console', message.type, message.text)))
    framer.set_content("<iframe src='" + BASE + "cloudCore.php'></iframe>")
    for attempt in range(50):
        blocked = [entry for entry in reported if entry[0] == 'requestfailed' and entry[1] == BASE + 'cloudCore.php' and 'ERR_BLOCKED_BY_RESPONSE' in entry[2]]
        named = [entry for entry in reported if entry[0] == 'console' and ('frame-ancestors' in entry[2] or 'X-Frame-Options' in entry[2])]
        if blocked and named:
            break
        framer.wait_for_timeout(100)
    expect(len(blocked) > 0 and len(named) > 0, 'a page of another site that holds the sign in page in a frame is refused it, as the browser reports: '
           + (json.dumps([' '.join(entry[1:]).strip() for entry in reported])[:600] if reported else 'nothing'))
    framer.close()

    step['name'] = 'wrong-password'
    page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
    page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", 'not-the-password')
    page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
    expect(status_text(page, '#hrc3SignInMessage') != '', 'a wrong password says so: ' + page.eval_on_selector('#hrc3SignInMessage', 'e => e.textContent.trim()'))

    step['name'] = 'signin'
    page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", PASSWORD)
    with page.expect_navigation():
        page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
    page.wait_for_load_state('load')
    held = idle_name()
    expect(page.title() == 'Home - HRCloud3', 'home is drawn once signed in, titled ' + page.title())
    expect(re.fullmatch(r'HRC3-SIGNIN:[a-f0-9]{96}', held) is not None, 'the tab holds a key & nothing else')
    expect(page.locator('#hrc3SignOut').count() == 1, 'the taskbar offers to sign out')
    # / From v1.1.0 Home welcomes her & holds HRAI, & Apps, the App Launcher, has a tab of its own between Home & Files.
    expect(page.eval_on_selector_all('.hrc3-nav [data-hrc3-go]', 'b => b.map(x => x.textContent.trim())') == ['Home', 'Apps', 'Files', 'Settings']
        and page.eval_on_selector(".hrc3-nav [aria-current='page']", 'e => e.textContent.trim()') == 'Home', 'the taskbar names Home, Apps, Files & Settings, with Home the page open')
    expect(page.eval_on_selector('h1', 'e => e.textContent.trim()') == 'Welcome, alice' and page.is_visible('#hrc3Assistant')
        and page.eval_on_selector_all('#hrc3AssistantThread > li', 'l => l.map(x => x.textContent.trim())') == ['HRAI: Hello! What can I do for you?']
        and page.locator('[data-hrc3-ask]').count() == 4, 'home welcomes her by name, & HRAI greets her, with four suggestions')
    shot(page, '02-home')

    step['name'] = 'apps'
    with page.expect_navigation():
        page.click("[data-hrc3-go='apps']")
    page.wait_for_load_state('load')
    expect(page.title() == 'Apps - HRCloud3' and page.eval_on_selector(".hrc3-nav [aria-current='page']", 'e => e.textContent.trim()') == 'Apps', 'Apps is drawn, titled ' + page.title())
    # / From v1.1.4 the App Launcher draws a tile for Notes, with its icon, its title & what it is, where it said no app was installed, & from
    # / v1.1.6 one for Images & one for Music after it, in the order the contract accepts them.
    expect(page.eval_on_selector_all('#hrc3Launcher .hrc3-app-tile', "t => t.map(x => [x.getAttribute('data-hrc3-go'), x.getAttribute('data-hrc3-app'), "
                                     "x.querySelector('.hrc3-app-title').textContent.trim(), x.querySelector('.hrc3-app-description').textContent.trim()])")
           == [['app', 'Notes', 'Notes', 'Write notes, kept in your own library.'], ['app', 'Images', 'Images', 'See the pictures you keep. Open one from Files.'],
               ['app', 'Music', 'Music', 'Play the songs and sounds you keep. Open one from Files.']] and page.locator('#hrc3Launcher .hrc3-empty').count() == 0,
           'the App Launcher draws a tile for each app, Notes, Images & Music, with what each is')
    try:
        page.wait_for_function("() => { const i = [...document.querySelectorAll('#hrc3Launcher .hrc3-app-icon')]; return i.length === 3 && i.every((x) => x.complete && x.naturalWidth > 0); }", timeout=20000)
        icon_drawn = True
    except Exception:
        icon_drawn = False
    expect(icon_drawn, "each app's icon is drawn, as the App Core serves it")
    shot(page, '02-apps')
    with page.expect_navigation():
        page.click("[data-hrc3-go='home']")
    page.wait_for_load_state('load')
    expect(page.title() == 'Home - HRCloud3', 'Home is drawn again')

    # / From v1.1.0 a button that leaves a page waits for a trade of its key under way, so the next page carries the newest key, & no trade
    # / is begun while the page is being left, because its answer would be lost with the page. A trade under way is made to wait here.
    step['name'] = 'trade-wait'
    try:
        # / From v1.1.4 the step holds the page as a trade does once no trade is under way, in one turn of the page, because a trade answered
        # / after it would answer what the step is holding & let the page go.
        page.evaluate("() => new Promise((resolve) => { const look = () => { if (HRC3SignIn.waiting === null) { HRC3SignIn.waiting = []; resolve(true); } else setTimeout(look, 20); }; look(); })")
        page.evaluate("HRC3.go('apps', [])")
        page.wait_for_timeout(1500)
        expect(page.title() == 'Home - HRCloud3' and page.evaluate("Array.isArray(HRC3SignIn.waiting) && HRC3SignIn.waiting.length === 1"),
            'a button that leaves the page waits while a trade of its key is under way')
        with page.expect_navigation():
            page.evaluate("(() => { const waiters = HRC3SignIn.waiting; HRC3SignIn.waiting = null; waiters.forEach((waiter) => waiter(false)); })()")
        page.wait_for_load_state('load')
        expect(page.title() == 'Apps - HRCloud3' and page.locator('#hrc3SignOut').count() == 1, 'and goes once the trade is done, signed in')
        # / From v1.1.4 this waits for a trade the timer began to be done first, in the same turn of the page, as the step's start does.
        with page.expect_navigation():
            leaving = page.evaluate("() => new Promise((resolve) => { const look = () => { if (HRC3SignIn.waiting !== null) { setTimeout(look, 20); return; } HRC3.go('home', []); let answered = null; HRC3SignIn.exchange((traded) => { answered = traded; }); resolve(answered === false && HRC3SignIn.waiting === null); }; look(); })")
        page.wait_for_load_state('load')
        expect(leaving is True and page.title() == 'Home - HRCloud3' and page.locator('#hrc3SignOut').count() == 1, 'once a button leaves the page no trade is begun, & the next page is signed in')
    except Exception as thrown:
        problems.append(('exception', step['name'], str(thrown).splitlines()[0]))
        # / The rest goes on from Home, signed in again where the fault ended the sign in.
        page.goto(BASE + 'cloudCore.php')
        page.wait_for_load_state('load')
        page.wait_for_timeout(2500)
        page.wait_for_load_state('load')
        if page.locator('#hrc3SignOut').count() == 0 and page.locator("[data-hrc3-page='signin']").count() == 1:
            page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
            page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", state['password'])
            with page.expect_navigation():
                page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
            page.wait_for_load_state('load')

    step['name'] = 'settings'
    # / From v1.0.4 the page asks for the libraries, to draw a choice of level for each that offers one. Where none does the card stays hidden.
    with page.expect_response(lambda reply: reply.url.endswith('cloudCore.php') and reply.request.method == 'POST' and 'libraries' in (reply.request.post_data or ''), timeout=20000):
        with page.expect_navigation():
            page.click("[data-hrc3-go='settings']")
        page.wait_for_load_state('load')
    page.wait_for_timeout(300)
    expect(page.title() == 'Settings - HRCloud3', 'settings is drawn, titled ' + page.title())
    expect(page.is_hidden('#hrc3LevelsCard') == (LEVEL not in ('choice', 'compress')), 'a choice of level, or of compressing, is shown only where a library offers one')
    expect(page.eval_on_selector('#hrc3CurrentAddress', 'e => e.textContent.trim()') == 'alice@example.com', 'settings shows the address on the account')
    shot(page, '03-settings')
    page.set_viewport_size({'width': 390, 'height': 844})
    page.wait_for_timeout(300)
    expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen nothing runs off the side')
    shot(page, '03-settings-narrow')
    page.set_viewport_size({'width': 1200, 'height': 800})

    step['name'] = 'trade'
    before = idle_name()
    page.wait_for_timeout(8500)
    after = idle_name()
    expect(after != before and re.fullmatch(r'HRC3-SIGNIN:[a-f0-9]{96}', after) is not None, 'the worker traded the key within one interval')

    step['name'] = 'reload'
    page.reload()
    page.wait_for_load_state('load')
    page.wait_for_timeout(1500)
    page.wait_for_load_state('load')
    expect(page.title() == 'Settings - HRCloud3' and page.locator('#hrc3SignOut').count() == 1, 'a reload comes back to settings signed in, titled ' + page.title())

    step['name'] = 'no-lifetime'
    expect(page.locator("select[name='SignInFileLifetime']").count() == 0, 'settings offers no file lifetime')
    expect(not page.locator('#hrc3AddressConfirm').is_visible(), 'the code form stays hidden until a code is sent')

    step['name'] = 'resume'
    with page.expect_navigation():
        page.click('#hrc3SignOut')
    page.wait_for_load_state('load')
    page.goto(BASE + 'cloudCore.php?page=settings')
    expect(page.title() == 'Sign in - HRCloud3', 'an address naming settings asks a signed out visitor to sign in')
    page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
    page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", PASSWORD)
    with page.expect_navigation():
        page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
    page.wait_for_load_state('load')
    expect(page.title() == 'Settings - HRCloud3', 'signing in from that address lands on settings, titled ' + page.title())

    step['name'] = 'address'
    page.fill("form[data-hrc3-action='address'] input[name='SignInPassword']", PASSWORD)
    page.fill("form[data-hrc3-action='address'] input[name='SignInEmail']", 'alice2@example.org')
    page.click("form[data-hrc3-action='address'] button[type='submit']")
    expect(status_text(page, "form[data-hrc3-action='address'] [data-hrc3-status]") != '', 'asking for a new address says: ' + page.eval_on_selector("form[data-hrc3-action='address'] [data-hrc3-status]", 'e => e.textContent.trim()'))
    expect(page.locator('#hrc3AddressConfirm').is_visible(), 'the code form shows')
    code = last_code()
    expect(code != '', 'the code was mailed to the new address')
    page.fill("#hrc3AddressConfirm input[name='SignInCode']", code)
    page.click("#hrc3AddressConfirm button[type='submit']")
    page.wait_for_function("document.getElementById('hrc3AddressConfirm').hidden", timeout=20000)
    expect(status_text(page, "form[data-hrc3-action='address'] [data-hrc3-status]") != '', 'confirming says: ' + page.eval_on_selector("form[data-hrc3-action='address'] [data-hrc3-status]", 'e => e.textContent.trim()'))
    expect(page.eval_on_selector('#hrc3CurrentAddress', 'e => e.textContent.trim()') == 'alice2@example.org', 'the page shows the new address')
    expect(sent.get('address') == ['SignInAction', 'SignInEmail', 'SignInKey', 'SignInPassword', 'Token1', 'Token2'],
        'asking for a code sends the password & the address, & not the name drawn beside them: ' + json.dumps(sent.get('address')))
    expect(not page.locator('#hrc3AddressConfirm').is_visible() and page.input_value("form[data-hrc3-action='address'] input[name='SignInEmail']") == '', 'the code form goes away & the address form is emptied')
    shot(page, '04-address-changed')

    # / From v1.1.3 each choice of appearance is kept in her account as it is made, & says so in a status of its own, & a color is shown at
    # / once. Nothing draws the page again by itself, & the choice keeps the keyboard's focus while it is kept.
    step['name'] = 'appearance'
    color = "select[data-hrc3-choice='color']"
    said_at = "#hrc3AppearanceForm .hrc3-choice-row:has(select[data-hrc3-choice='color']) [data-hrc3-status]"
    shown_color = lambda: page.eval_on_selector('html', "e => e.getAttribute('data-color')")
    kept_color = lambda: account_record('alice').get('Appearance', {}).get('Color', '')
    expect(page.locator(color).count() == 1 and page.get_attribute('#hrc3AppearanceCard', 'data-hrc3-keeps') == 'account'
        and page.locator('#hrc3AppearanceCard button[type="submit"]').count() == 0 and page.is_hidden('#hrc3AppearanceShow'),
        'settings offers a choice of color, kept in her account as it is made, & no button to save it')
    if page.locator(color).count() == 1:
        before = sent_count('appearance')
        page.focus(color)
        page.select_option(color, 'dark')
        said = status_text(page, said_at)
        expect(said == 'Saved.' and shown_color() == 'dark' and sent_count('appearance') == before + 1 and kept_color() == 'dark',
            'choosing dark shows it at once, keeps it in her account with one request, & says so: ' + said)
        expect(sent.get('appearance') == ['SignInAction', 'SignInColor', 'SignInKey', 'Token1', 'Token2'], 'and sends the color alone, with her key: ' + json.dumps(sent.get('appearance')))
        expect(page.evaluate('(s) => document.activeElement === document.querySelector(s)', color) and page.is_hidden('#hrc3AppearanceShow'),
            'the choice keeps the keyboard\'s focus as it is kept, & a color needs no page drawn again')
        shot(page, '05-settings-dark')
        # / Three colors chosen at once, as a keyboard's arrows choose them. The first is sent, the last once the first is answered, & the
        # / second never, because the latest choice wins.
        step['name'] = 'appearance-latest'
        before = sent_count('appearance')
        page.evaluate("(s) => { const e = document.querySelector(s); ['red', 'green', 'purple'].forEach((v) => { e.value = v; e.dispatchEvent(new Event('change')); }); }", color)
        # / Nothing is in flight once the last save it sends is answered, which is when it says what it answered.
        page.wait_for_function('(s) => document.querySelector(s).hrc3Keeping.sending === false', arg=color, timeout=20000)
        said = page.eval_on_selector(said_at, 'e => e.hidden ? "" : e.textContent.trim()')
        expect(said == 'Saved.' and sent_count('appearance') == before + 2 and page.input_value(color) == 'purple' and shown_color() == 'purple' and kept_color() == 'purple',
            'choosing red, green & purple at once sends red, & purple once red is answered, & keeps & shows purple: ' + json.dumps([sent_count('appearance') - before, page.input_value(color), kept_color(), said]))
        # / A color the server never heard of goes back to the one it keeps. The request is refused before it reaches the server, so the
        # / browser says in its console that it failed, which this step made happen, & which is not counted as a problem.
        step['name'] = 'appearance-lost'

        def refuse_appearance(route, request):
            if 'SignInAction=appearance' in (request.post_data or ''):
                route.abort()
            else:
                route.fallback()

        page.route('**/cloudCore.php', refuse_appearance)
        page.select_option(color, 'red')
        said = status_text(page, said_at)
        page.unroute('**/cloudCore.php', refuse_appearance)
        expect(said == 'The server did not answer. Please try again.' and page.input_value(color) == 'purple' and shown_color() == 'purple' and kept_color() == 'purple',
            'a color the server never kept goes back to the one it keeps, in the choice & on the page, & says why: ' + said)
        problems[:] = [entry for entry in problems if not (entry[1] == 'appearance-lost' and entry[0] in ('requestfailed', 'console-error') and ('cloudCore.php' in entry[2] or 'ERR_FAILED' in entry[2]))]
        step['name'] = 'appearance-home'
        page.select_option(color, 'dark')
        expect(status_text(page, said_at) == 'Saved.' and shown_color() == 'dark' and kept_color() == 'dark', 'she keeps dark')
        with page.expect_navigation():
            page.click("[data-hrc3-go='home']")
        page.wait_for_load_state('load')
        expect(shown_color() == 'dark', 'the color she keeps follows her to home')
        shot(page, '06-home-dark')
        with page.expect_navigation():
            page.click("[data-hrc3-go='settings']")
        page.wait_for_load_state('load')

    step['name'] = 'password'
    page.fill("form[data-hrc3-action='password'] input[name='SignInPassword']", PASSWORD)
    page.fill("form[data-hrc3-action='password'] input[name='SignInNewPassword']", 'correct-horse-battery-staple')
    page.click("form[data-hrc3-action='password'] button[type='submit']")
    expect(status_text(page, "form[data-hrc3-action='password'] [data-hrc3-status]") != '', 'changing the password says: ' + page.eval_on_selector("form[data-hrc3-action='password'] [data-hrc3-status]", 'e => e.textContent.trim()'))
    shot(page, '07-password-changed')
    expect(sent.get('password') == ['SignInAction', 'SignInKey', 'SignInNewPassword', 'SignInPassword', 'Token1', 'Token2'],
        'changing the password sends both passwords, & not the name drawn beside them: ' + json.dumps(sent.get('password')))
    page.wait_for_function("document.title === 'Sign in - HRCloud3'", timeout=15000)
    page.wait_for_load_state('load')
    expect(page.evaluate('window.name') == '', 'the tab forgot the key once the password changed')
    shot(page, '08-signed-out')

    step['name'] = 'signin-again'
    page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
    page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", 'correct-horse-battery-staple')
    with page.expect_navigation():
        page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
    page.wait_for_load_state('load')
    expect(page.title() == 'Home - HRCloud3', 'the new password signs in')
    state['password'] = 'correct-horse-battery-staple'

    def files_status(expected):
        page.wait_for_function("(t) => { const e = document.getElementById('hrc3FilesStatus'); return e && !e.hidden && e.textContent.trim() === t; }", arg=expected, timeout=20000)
        return True

    # / A name is the text of the button that opens it, or of its cell in the trash, so a lock beside a name is never read as part of it.
    def row_names():
        return page.eval_on_selector_all('#hrc3FilesBody tr td:nth-child(2)', "cells => cells.map(c => (c.querySelector('.hrc3-link-button') || c).textContent.trim())")

    def wait_rows(names):
        page.wait_for_function("(n) => JSON.stringify(Array.from(document.querySelectorAll('#hrc3FilesBody tr td:nth-child(2)')).map(c => (c.querySelector('.hrc3-link-button') || c).textContent.trim())) === JSON.stringify(n)", arg=names, timeout=20000)
        return True

    def row_button(name, label):
        exact_name = re.compile('^' + re.escape(name) + '$')
        exact_label = re.compile('^' + re.escape(label) + '$')
        named = page.locator('#hrc3FilesBody tr', has=page.locator('td:nth-child(2) .hrc3-link-button', has_text=exact_name))
        if named.count() == 0:
            named = page.locator('#hrc3FilesBody tr', has=page.locator('td:nth-child(2)', has_text=exact_name))
        return named.locator('.hrc3-row-actions button', has_text=exact_label).first

    def confirm_dialog(value=None, folder=None):
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        if value is not None:
            page.fill('#hrc3FilesDialogName', value)
        if folder is not None:
            page.fill('#hrc3FilesDialogFolder', folder)
        page.click('#hrc3FilesDialogConfirm')

    def files_steps():
        step['name'] = 'files'
        with page.expect_navigation():
            page.click("[data-hrc3-go='files']")
        page.wait_for_load_state('load')
        expect(page.title() == 'Files - HRCloud3', 'the Files page is drawn, titled ' + page.title())
        page.wait_for_function("document.getElementById('hrc3FilesEmpty').textContent.indexOf('This folder is empty') === 0", timeout=20000)
        expect(page.eval_on_selector_all('#hrc3FilesLibrary option', 'o => o.map(x => x.value)') == ['Drive', 'Shared', 'Team'], 'the libraries are offered, Drive first')
        expect(page.is_visible('#hrc3FilesUploadLabel') and page.is_visible('#hrc3FilesNewFolder') and page.is_visible('#hrc3FilesTrashToggle'), 'Drive offers upload, a new folder & the trash')
        expect(page.eval_on_selector('#hrc3FilesLibraryNote', 'e => e.textContent') == 'Only you can see this library.' + DRIVE_NOTES[LEVEL], 'Drive says only its user sees it, & how it keeps its files')
        shot(page, '20-files-empty')

        step['name'] = 'files-folder'
        page.click('#hrc3FilesNewFolder')
        shot(page, '21-files-dialog')
        confirm_dialog(value='Holiday')
        expect(files_status('The folder was made.'), 'a new folder is made')
        expect(wait_rows(['Holiday']), 'the folder is listed')

        step['name'] = 'files-upload'
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'notes.txt', 'mimeType': 'text/plain', 'buffer': b'hello notes'}, {'name': '<i>x.txt', 'mimeType': 'text/plain', 'buffer': b'markup'}])
        expect(files_status('2 files were uploaded.'), 'two files are uploaded, one at a time')
        expect(wait_rows(['Holiday', '<i>x.txt', 'notes.txt']), 'they are listed after the folder, in order')
        expect(page.locator('#hrc3FilesBody i').count() == 0, 'a name like markup is shown as text')
        page.evaluate("""() => { const files = new DataTransfer(); files.items.add(new File(['dropped'], 'dropped.txt'));
          document.getElementById('hrc3FilesDrop').dispatchEvent(new DragEvent('drop', { dataTransfer: files, bubbles: true, cancelable: true })); }""")
        expect(files_status('1 file was uploaded.'), 'a file dropped on the list is uploaded')
        expect(wait_rows(['Holiday', '<i>x.txt', 'dropped.txt', 'notes.txt']), 'and listed')
        shot(page, '22-files-uploaded')

        step['name'] = 'files-download'
        with page.expect_download() as download_info:
            row_button('notes.txt', 'Download').click()
        download = download_info.value
        expect(download.suggested_filename == 'notes.txt' and open(download.path(), 'rb').read() == b'hello notes', 'a download arrives as the file, under its name')
        page.evaluate("HRC3Files.download('not-here.txt')")
        expect(files_status('That is not there any more.'), 'a refused download says why, from the frame')

        step['name'] = 'files-rename'
        row_button('notes.txt', 'Rename').click()
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        expect(page.evaluate("[document.getElementById('hrc3FilesDialogName').selectionStart, document.getElementById('hrc3FilesDialogName').selectionEnd]") == [0, 5], 'the name is chosen up to its extension')
        confirm_dialog(value='renamed.txt')
        expect(files_status('Renamed.'), 'a file is renamed')
        row_button('renamed.txt', 'Rename').click()
        confirm_dialog(value='dropped.txt')
        expect(files_status('Something with that name is already there.'), 'a rename to a taken name says so')

        step['name'] = 'files-move'
        row_button('renamed.txt', 'Move').click()
        confirm_dialog(folder='Holiday')
        expect(files_status('Moved.'), 'a file is moved into a folder')
        expect(wait_rows(['Holiday', '<i>x.txt', 'dropped.txt']), 'and is gone from here')
        page.click("#hrc3FilesBody button.hrc3-entry-folder")
        expect(wait_rows(['renamed.txt']), 'opening the folder lists it')
        expect(page.evaluate('window.location.hash') == '#Drive/Holiday' and 'page=files' in page.evaluate('window.location.search'), 'the address keeps the page, the library & the folder')
        expect(page.eval_on_selector_all('#hrc3FilesTrail li', 'items => items.map(i => i.textContent.trim())') == ['Drive', 'Holiday'], 'the trail names the library & the folder')
        page.go_back()
        expect(wait_rows(['Holiday', '<i>x.txt', 'dropped.txt']), 'back goes to the top of the library')
        page.go_forward()
        expect(wait_rows(['renamed.txt']), 'forward goes into the folder again')
        page.reload()
        page.wait_for_load_state('load')
        page.wait_for_function("document.title === 'Files - HRCloud3'", timeout=20000)
        expect(wait_rows(['renamed.txt']) and page.eval_on_selector('html', "e => e.getAttribute('data-color')") == 'dark', 'a reload comes back to the folder, signed in & in the color chosen')
        page.click("#hrc3FilesTrail button")
        expect(wait_rows(['Holiday', '<i>x.txt', 'dropped.txt']), 'the trail goes back to the top')

        step['name'] = 'files-copy'
        row_button('Holiday', 'Copy').click()
        confirm_dialog(folder='')
        expect(files_status('Copied.'), 'a folder is copied')
        expect(wait_rows(['Holiday', 'Holiday (2)', '<i>x.txt', 'dropped.txt']), 'the copy is numbered beside it')

        # / From v1.1.5 the step waits for each listing an action asks for again before it shows the other view, so the view it shows is
        # / the listing asked for last. A page that draws a listing it has since replaced is files-crossed's to catch, which holds an
        # / answer back on purpose, & F114-22 met that race here first in one run of v1.1.5's. From v1.1.6 it waits for each before it reads
        # / the rows or presses a button in one too, because beside other work the rows of the listing before were read once.
        step['name'] = 'files-trash'
        row_button('Holiday (2)', 'Delete').click()
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        expect(page.eval_on_selector('#hrc3FilesDialogMessage', 'e => e.textContent') == 'Move Holiday (2) to the trash?', 'deleting asks first')
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('Moved to the trash.'), 'it goes to the trash')
        wait_rows(['Holiday', '<i>x.txt', 'dropped.txt'])
        page.click('#hrc3FilesTrashToggle')
        expect(wait_rows(['Holiday (2)']), 'the trash lists it')
        expect(page.eval_on_selector('#hrc3FilesNote', 'e => e.textContent') == 'What is deleted is kept here for 30 days, then deleted forever.', 'the trash says how long it keeps things')
        expect(page.eval_on_selector('#hrc3FilesCaption', 'e => e.textContent') == 'What was deleted from this library' and page.is_visible('#hrc3FilesEmptyTrash'), 'the trash is captioned & offers to be emptied')
        shot(page, '23-files-trash')
        row_button('Holiday (2)', 'Put back').click()
        expect(files_status('Put back.'), 'it is put back')
        page.wait_for_function("document.getElementById('hrc3FilesEmpty').textContent === 'The trash is empty.' && !document.getElementById('hrc3FilesEmpty').hidden", timeout=20000)
        page.click('#hrc3FilesTrashToggle')
        expect(wait_rows(['Holiday', 'Holiday (2)', '<i>x.txt', 'dropped.txt']), 'and is listed where it was')
        row_button('Holiday (2)', 'Delete').click()
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('Moved to the trash.'), 'deleted again')
        wait_rows(['Holiday', '<i>x.txt', 'dropped.txt'])
        row_button('dropped.txt', 'Delete').click()
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('Moved to the trash.'), 'and another')
        wait_rows(['Holiday', '<i>x.txt'])
        page.click('#hrc3FilesTrashToggle')
        expect(wait_rows(['dropped.txt', 'Holiday (2)']), 'the trash lists both, newest first')
        row_button('Holiday (2)', 'Delete forever').click()
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        expect(page.eval_on_selector('#hrc3FilesDialogMessage', 'e => e.textContent') == 'Delete Holiday (2) forever? It cannot be put back.', 'deleting forever asks first')
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('Deleted forever.'), 'it is deleted forever')
        wait_rows(['dropped.txt'])
        page.click('#hrc3FilesEmptyTrash')
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        page.keyboard.press('Escape')
        page.wait_for_timeout(300)
        expect(row_names() == ['dropped.txt'], 'escape cancels emptying the trash')
        page.click('#hrc3FilesEmptyTrash')
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('The trash was emptied.'), 'the trash is emptied')
        page.wait_for_function("document.getElementById('hrc3FilesEmpty').textContent === 'The trash is empty.' && !document.getElementById('hrc3FilesEmpty').hidden", timeout=20000)
        page.click('#hrc3FilesTrashToggle')

        # / From v1.1.4 only the answer to the listing asked for last is drawn, because a server answers requests side by side. The step
        # / holds the trash's answer back in the page, shows the files again before it comes, & sees the files still drawn once it has come.
        step['name'] = 'files-crossed'
        page.wait_for_function("HRC3Files.view === 'files' && document.querySelectorAll('#hrc3FilesBody tr').length > 0", timeout=20000)
        listed = row_names()
        page.evaluate("() => { const send = HRC3Files.send; HRC3Files.sendUnheld = send; HRC3Files.send = function (fields, file, onReply, onProgress) { "
                      "const held = fields.some((field) => field[0] === 'StorageAction' && field[1] === 'trash'); "
                      "return send.call(this, fields, file, held ? function (reply) { setTimeout(function () { onReply(reply); }, 1500); } : onReply, onProgress); }; }")
        page.click('#hrc3FilesTrashToggle')
        page.click('#hrc3FilesTrashToggle')
        page.wait_for_timeout(2500)
        crossed = row_names()
        page.evaluate("() => { HRC3Files.send = HRC3Files.sendUnheld; delete HRC3Files.sendUnheld; }")
        expect(crossed == listed and page.evaluate('HRC3Files.view') == 'files' and page.is_hidden('#hrc3FilesEmpty'),
               'an answer to a listing the page has since replaced is not drawn, so the trash answered late leaves the files drawn: ' + json.dumps([listed, crossed]))

        step['name'] = 'files-shared'
        page.select_option('#hrc3FilesLibrary', 'Shared')
        page.wait_for_function("document.getElementById('hrc3FilesLibraryNote').textContent.indexOf('You can only read it.') > 0", timeout=20000)
        # / From v1.1.4 the step waits for the listing, which says whether the library may be written, because the note is drawn first.
        try:
            page.wait_for_function("['hrc3FilesUploadLabel', 'hrc3FilesNewFolder', 'hrc3FilesTrashToggle'].every((id) => document.getElementById(id).hidden)", timeout=20000)
        except Exception:
            pass
        expect(not page.is_visible('#hrc3FilesUploadLabel') and not page.is_visible('#hrc3FilesNewFolder') and not page.is_visible('#hrc3FilesTrashToggle'), 'a library its user only reads offers no change & no trash')
        expect(page.evaluate('window.location.hash') == '#Shared', 'the address names the library')
        shot(page, '24-files-shared')
        page.set_viewport_size({'width': 390, 'height': 844})
        page.select_option('#hrc3FilesLibrary', 'Drive')
        expect(wait_rows(['Holiday', '<i>x.txt']), 'Drive is listed again')
        page.wait_for_timeout(300)
        expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen the Files page runs off no side')
        shot(page, '25-files-narrow')
        page.set_viewport_size({'width': 1200, 'height': 800})

        step['name'] = 'files-authors'
        page.select_option('#hrc3FilesLibrary', 'Team')
        expect(wait_rows(['other.txt']), 'a library everyone writes lists what another program put there')
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'mine.txt', 'mimeType': 'text/plain', 'buffer': b'mine'}])
        expect(wait_rows(['mine.txt', 'other.txt']), 'the user adds a file of her own')
        for deleted, left in [('mine.txt', ['other.txt']), ('other.txt', [])]:
            row_button(deleted, 'Delete').click()
            page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
            page.click('#hrc3FilesDialogConfirm')
            expect(files_status('Moved to the trash.'), deleted + ' goes to the trash')
            wait_rows(left)
        page.click('#hrc3FilesTrashToggle')
        expect(wait_rows(['other.txt', 'mine.txt']), 'the trash lists both, newest first')
        expect(row_button('mine.txt', 'Delete forever').count() == 1 and row_button('other.txt', 'Delete forever').count() == 0
            and row_button('other.txt', 'Put back').count() == 1, 'only what she added may be deleted forever')
        expect(not page.is_visible('#hrc3FilesEmptyTrash'), 'only an administrator empties a shared trash')
        shot(page, '26-files-authors')
        row_button('mine.txt', 'Delete forever').click()
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('Deleted forever.'), 'she deletes forever what she added')
        wait_rows(['other.txt'])
        row_button('other.txt', 'Put back').click()
        expect(files_status('Put back.'), 'and puts back what she did not add')
        wait_rows([])
        page.click('#hrc3FilesTrashToggle')
        expect(wait_rows(['other.txt']), 'which is listed where it was')
        page.select_option('#hrc3FilesLibrary', 'Drive')
        expect(wait_rows(['Holiday', '<i>x.txt']), 'Drive is listed after Team')


    # / The user level, from v1.0.3. Each helper reads what is on the disk as root, beside the page, so a check sees what was really kept.
    def keys_record():
        folder = '/DATA/HRCloud3/Accounts/Keys'
        names = sorted(name for name in os.listdir(folder) if name.endswith('.php'))
        if len(names) != 1:
            return {}
        return json.loads(open(os.path.join(folder, names[0])).read().split('\n', 1)[1])

    def sealed_with(path):
        head = open(path, 'rb').read(32)
        return head[24:32].hex() if len(head) == 32 and head[:8] == b'HRPCRYPT' else ''

    def application(arguments):
        done = subprocess.run(['php', 'cloudCore.php'] + arguments, cwd='/DATA/HRCloud3/Application', capture_output=True, timeout=300)
        return done.returncode, done.stdout.decode('utf-8', 'replace') + done.stderr.decode('utf-8', 'replace')

    def sign_in_with(password, landing):
        page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
        page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", password)
        with page.expect_navigation():
            page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
        page.wait_for_load_state('load')
        expect(page.title() == landing, 'signing in lands on ' + landing + ', titled ' + page.title())

    def go_to(target, title):
        with page.expect_navigation():
            page.click("[data-hrc3-go='%s']" % target)
        page.wait_for_load_state('load')
        expect(page.title() == title, target + ' is drawn, titled ' + page.title())

    def user_level_steps():
        step['name'] = 'user-seal'
        drive = '/DATA/HRCloud3/Libraries/Drive'
        space = os.path.join(drive, sorted(name for name in os.listdir(drive) if not name.startswith('.'))[0])
        first_key = (keys_record().get('Keys') or [{}])[0].get('Id', '')
        data_key = re.search(r'^KeyId ([0-9a-f]{16})$', open('/DATA/HRCloud3/Secrets/hrcloud3-data-key.php').read(), re.M).group(1)
        names, plain, opened = shown(os.path.join(space, 'Files'), state['password'])
        expect(re.fullmatch(r'[0-9a-f]{16}', first_key) is not None and names.get('<i>x.txt', {}).get('FileKey') == first_key
            and names.get('Holiday/renamed.txt', {}).get('FileKey') == first_key, 'what the page uploaded, moved & copied is sealed with her own key, ' + first_key)
        expect(plain == [] and sorted(names) == ['<i>x.txt', 'Holiday', 'Holiday/renamed.txt'] and all(entry['NameKey'] == first_key for entry in names.values())
            and ivs_kept(os.path.join(space, 'Files')), 'from v1.1.0 every name on the disk is sealed with her key too, each folder keeps its IV, & each opens as the page shows it: ' + json.dumps(sorted(names)))
        planted = os.path.join(space, 'Files', 'planted.txt')
        with open(planted, 'wb') as handle:
            handle.write(b'put here by another program')
        web = pwd.getpwnam('www-data')
        os.chown(planted, web.pw_uid, web.pw_gid)
        os.chmod(planted, 0o600)
        status, said = application(['--storage', '--encrypt', 'Drive', '-y'])
        names, plain, opened = shown(os.path.join(space, 'Files'), state['password'])
        expect(status == 0 and names.get('planted.txt', {}).get('FileKey') == data_key and names.get('planted.txt', {}).get('NameKey') == data_key and plain == [],
            'root encrypts a file another program put in Drive with the data key, & seals its name with it: ' + said.strip().splitlines()[-1])
        page.select_option('#hrc3FilesLibrary', 'Team')
        expect(wait_rows(['other.txt']), 'Team is listed')
        page.select_option('#hrc3FilesLibrary', 'Drive')
        page.wait_for_function("document.getElementById('hrc3FilesNote').textContent === '1 older file was encrypted with your key.'", timeout=30000)
        expect(wait_rows(['Holiday', '<i>x.txt', 'planted.txt']), 'opening Drive seals it with her key, says so, & lists it again')
        page.wait_for_timeout(500)
        expect(page.eval_on_selector('#hrc3FilesNote', 'e => e.textContent') == '1 older file was encrypted with your key.', 'what sealing said stays once the list is drawn again')
        names, plain, opened = shown(os.path.join(space, 'Files'), state['password'])
        expect(names.get('planted.txt', {}).get('FileKey') == first_key and names.get('planted.txt', {}).get('NameKey') == first_key,
            'the file another program put there is sealed with her key on the disk, & so is its name')
        with page.expect_download() as download_info:
            row_button('planted.txt', 'Download').click()
        expect(open(download_info.value.path(), 'rb').read() == b'put here by another program', 'and downloads as it was put there')
        shot(page, '30-user-sealed')

        step['name'] = 'user-recovery'
        go_to('settings', 'Settings - HRCloud3')
        expect(page.is_visible('#hrc3KeysHeading') and page.eval_on_selector('#hrc3RecoveryState', 'e => e.textContent') == 'You have no recovery key.'
            and page.locator('#hrc3LockedKeys').count() == 0, 'settings shows her key, & that she has no recovery key')
        page.fill("form[data-hrc3-action='recovery-make'] input[name='SignInPassword']", 'correct-horse-battery-staple')
        page.click("form[data-hrc3-action='recovery-make'] button[type='submit']")
        expect(status_text(page, "form[data-hrc3-action='recovery-make'] [data-hrc3-status]") == 'Your recovery key is below.', 'making a recovery key says so')
        page.wait_for_function("!document.getElementById('hrc3RecoveryBox').hidden", timeout=20000)
        recovery = page.eval_on_selector('#hrc3RecoveryKey', 'e => e.textContent')
        expect(re.fullmatch(r'[0-9A-HJKMNP-TV-Z]{5}(-[0-9A-HJKMNP-TV-Z]{5}){10}', recovery) is not None, 'the key is shown once, eleven groups of five')
        expect(page.eval_on_selector('#hrc3RecoveryState', 'e => e.textContent') == 'You have a recovery key. Making a new one replaces it.'
            and page.eval_on_selector("form[data-hrc3-action='recovery-make'] button[type='submit']", 'e => e.textContent') == 'Make a new recovery key'
            and page.input_value("form[data-hrc3-action='recovery-make'] input[name='SignInPassword']") == '', 'the card says she has one, the button makes a new one, & the password is emptied')
        expect(sent.get('recovery-make') == ['SignInAction', 'SignInKey', 'SignInPassword', 'Token1', 'Token2'],
            'making a recovery key sends the password, & not the name drawn beside it: ' + json.dumps(sent.get('recovery-make')))
        shot(page, '31-user-recovery-made')

        step['name'] = 'user-reset'
        status, said = application(['--account', '--password', 'alice'])
        found = re.search(r'\b[A-Za-z0-9]{20}\b', said)
        reset_password = found.group(0) if found else ''
        record = keys_record()
        expect(status == 0 and reset_password != '' and record.get('KeySalt') == '' and all(entry.get('Wrap') == '' and len(entry.get('Seal', '')) == 160 for entry in record.get('Keys', [])),
            'an administrator resets her password, which locks her key & keeps its seal')
        page.goto(BASE + 'cloudCore.php?page=files')
        page.wait_for_load_state('load')
        page.wait_for_function("document.title === 'Sign in - HRCloud3'", timeout=20000)
        # / From v1.1.4 the step waits for the page to go home once the key its tab kept is refused, which it does 2.5 seconds after it
        # / says so, because a sign in begun before then goes with the page. The page it goes to holds no key & says nothing.
        page.wait_for_function("() => document.title === 'Sign in - HRCloud3' && typeof HRC3SignIn !== 'undefined' && HRC3SignIn.key === '' "
                               "&& (() => { const m = document.getElementById('hrc3SignInMessage'); return !m || m.hidden || m.textContent.trim() === ''; })()", timeout=20000)
        page.wait_for_load_state('load')
        # / Home is where it went, so the Files page is asked for again, by a tab that holds no key now, & is drawn the sign in page at once.
        page.goto(BASE + 'cloudCore.php?page=files')
        page.wait_for_load_state('load')
        page.wait_for_function("document.title === 'Sign in - HRCloud3'", timeout=20000)
        sign_in_with(reset_password, 'Files - HRCloud3')
        state['password'] = reset_password
        # / From v1.1.0 a name her locked key sealed is hidden too, & is listed as it is on the disk, so every entry here is, the folder among them.
        page.wait_for_function("(h) => { const n = Array.from(document.querySelectorAll('#hrc3FilesBody tr td:nth-child(2)')).map(c => (c.querySelector('.hrc3-link-button') || c).textContent.trim()); return n.length === 3 && n.every(x => x.indexOf(h) === 0); }", arg=HIDDEN, timeout=20000)
        hidden = row_names()
        hidden_folder = page.eval_on_selector('#hrc3FilesBody button.hrc3-entry-folder', 'e => e.textContent.trim()') if page.locator('#hrc3FilesBody button.hrc3-entry-folder').count() == 1 else ''
        hidden_files = [name for name in hidden if name != hidden_folder]
        expect(hidden_folder.startswith(HIDDEN) and len(hidden_files) == 2 and all(re.fullmatch(r'Hidden name \(~[a-z2-7]{9}\u2026\)', name) for name in hidden),
            'her folder & both files are listed as hidden names, each with the start of what it is on the disk: ' + json.dumps(hidden))
        expect(page.locator('#hrc3FilesBody .hrc3-locked').count() == 3
            and page.eval_on_selector_all('#hrc3FilesBody .hrc3-locked', 'l => l.map(x => x.title)') == ['This name is sealed with a key of yours that is locked, because your password was reset. Enter your recovery key in Settings to read it.'] * 3,
            'each hidden name carries a lock that says why it is hidden')
        expect(all(row_button(name, 'Download').count() == 0 and row_button(name, 'Copy').count() == 0 and row_button(name, 'Move').count() == 0
            and row_button(name, 'Rename').count() == 1 and row_button(name, 'Delete').count() == 1 for name in hidden),
            'a hidden name offers no download, no move & no copy, & can still be renamed or deleted')
        page.click('#hrc3FilesBody button.hrc3-entry-file >> nth=0')
        expect(files_status('That file is locked, because your password was reset. Enter your recovery key in Settings to unlock it.'), 'choosing a locked file says why it is locked')
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'after.txt', 'mimeType': 'text/plain', 'buffer': b'after the reset'}])
        page.wait_for_function("(h) => { const n = Array.from(document.querySelectorAll('#hrc3FilesBody tr td:nth-child(2)')).map(c => (c.querySelector('.hrc3-link-button') || c).textContent.trim()); return n.length === 4 && n[1] === 'after.txt' && [0, 2, 3].every(i => n[i].indexOf(h) === 0); }", arg=HIDDEN, timeout=20000)
        expect(True, 'what she uploads now is listed by its name, after the hidden folder & before the hidden files')
        new_key = (keys_record().get('Keys') or [{}])[0].get('Id', '')
        names, plain, opened = shown(os.path.join(space, 'Files'), reset_password)
        expect(new_key not in ('', first_key) and names.get('after.txt', {}).get('FileKey') == new_key and names.get('after.txt', {}).get('NameKey') == new_key
            and new_key in opened and first_key not in opened and sum(1 for entry in names.values() if not entry['Opened']) == 4 and plain == [],
            'and sealed, & named, with the new key her sign in was given, ' + new_key + ', while nothing her locked key sealed opens with it')
        shot(page, '32-user-locked')

        step['name'] = 'user-unlock'
        go_to('settings', 'Settings - HRCloud3')
        expect(page.is_visible('#hrc3LockedKeys') and page.is_visible('#hrc3UnlockForm'), 'settings says some files are locked, & offers to unlock them')
        shot(page, '33-user-unlock-form')
        page.fill("#hrc3UnlockForm input[name='SignInRecoveryKey']", recovery.lower().replace('-', ' '))
        page.fill("#hrc3UnlockForm input[name='SignInPassword']", reset_password)
        # / From v1.1.4 an account action waits for a trade of the key under way, because the keys unlocked are kept for the key it presents.
        # / The step holds the page as a trade does, once no trade is under way, & lets it go once it has seen that nothing was sent.
        page.evaluate("() => new Promise((resolve) => { const look = () => { if (HRC3SignIn.waiting === null) { HRC3SignIn.waiting = []; resolve(true); } else setTimeout(look, 20); }; look(); })")
        before = sent_count('recovery-unlock')
        page.click("#hrc3UnlockForm button[type='submit']")
        page.wait_for_timeout(1000)
        held = sent_count('recovery-unlock') - before
        page.evaluate("(() => { const waiters = HRC3SignIn.waiting || []; HRC3SignIn.waiting = null; waiters.forEach((waiter) => waiter(false)); })()")
        expect(held == 0, 'unlocking waits while a trade of the key is under way, & sends nothing: ' + str(held))
        expect(status_text(page, "#hrc3UnlockForm [data-hrc3-status]") == 'Your files were unlocked.', 'her recovery key, typed in lower case with spaces, unlocks them')
        expect(not page.is_visible('#hrc3LockedKeys') and not page.is_visible("#hrc3UnlockForm button[type='submit']"), 'the notice goes, & so does the form, but for what it said')
        shot(page, '34-user-unlocked')
        go_to('files', 'Files - HRCloud3')
        expect(wait_rows(['Holiday', '<i>x.txt', 'after.txt', 'planted.txt']) and page.locator('#hrc3FilesBody .hrc3-locked').count() == 0, 'nothing carries a lock')
        with page.expect_download() as download_info:
            row_button('planted.txt', 'Download').click()
        expect(open(download_info.value.path(), 'rb').read() == b'put here by another program', 'a file that was locked downloads as it was')
        found_steps('user-found', '1 older file was encrypted with your key.', new_key, ['Holiday', '<i>x.txt', 'after.txt', 'found.txt', 'planted.txt'])

    # / From v1.0.5 a plain file another program puts in a space recorded as converted is found as its folder is listed, which the log says,
    # / & the page encrypts it as it converts the space again. A reload is a page of its own, which asks to convert anew.
    def found_steps(name, note, expected_key, rows):
        step['name'] = name
        drive = '/DATA/HRCloud3/Libraries/Drive'
        space = os.path.join(drive, sorted(entry for entry in os.listdir(drive) if not entry.startswith('.'))[0])
        record = os.path.join(space, 'Conversion')
        expect(os.path.isfile(record) and json.loads(open(record).read()).get('Done') is True, 'her space is recorded as converted before anything is put there')
        planted = os.path.join(space, 'Files', 'found.txt')
        with open(planted, 'wb') as handle:
            handle.write(b'restored over the space by another program')
        # / From v1.1.0 its name is plain on the disk too, which the walk seals as it encrypts the file.
        web = pwd.getpwnam('www-data')
        os.chown(planted, web.pw_uid, web.pw_gid)
        os.chmod(planted, 0o600)
        page.reload()
        page.wait_for_load_state('load')
        # / From v1.1.4 it waits for the Files page itself, titled as go_to() would find it, & reads the note only there. The load
        # / waited for above can be the sign in page's, which holds no note. REL-HRCloud3-v1.1.3 finding 13.
        page.wait_for_function("document.title === 'Files - HRCloud3'", timeout=30000)
        page.wait_for_function("(t) => document.title === 'Files - HRCloud3' && document.getElementById('hrc3FilesNote') !== null"
                               " && document.getElementById('hrc3FilesNote').textContent === t", arg=note, timeout=30000)
        expect(wait_rows(rows), 'the page lists the file another program put there, & says it was encrypted: ' + note)
        names, plain, opened = shown(os.path.join(space, 'Files'), state['password'])
        expect(names.get('found.txt', {}).get('FileKey') == expected_key and names.get('found.txt', {}).get('NameKey') == expected_key and not os.path.exists(planted) and plain == []
            and json.loads(open(record).read()).get('Done') is True, 'it is encrypted on the disk with ' + expected_key + ', & so is its name, & the space is recorded as converted again')
        logged = ''
        for log_name in sorted(os.listdir('/DATA/HRCloud3/Logs')):
            log_path = os.path.join('/DATA/HRCloud3/Logs', log_name)
            if os.path.isfile(log_path) and not os.path.islink(log_path):
                logged += open(log_path, encoding='utf-8', errors='replace').read()
        expect(re.search(r'^WARNING!!! .*: A file that is not encrypted was found in a space of the library Drive, which was recorded as encrypted at the (install|user) level, so the record was let go', logged, re.M) is not None,
            'the log warns that a file that is not encrypted was found')
        with page.expect_download() as download_info:
            row_button('found.txt', 'Download').click()
        expect(open(download_info.value.path(), 'rb').read() == b'restored over the space by another program', 'it downloads as it was put there')
        shot(page, '35-' + name)

    def install_level_steps():
        data_key = re.search(r'^KeyId ([0-9a-f]{16})$', open('/DATA/HRCloud3/Secrets/hrcloud3-data-key.php').read(), re.M).group(1)
        # / From v1.1.0 every name the page gave in Drive is sealed with the data key, & each folder keeps the IV its names are sealed under.
        step['name'] = 'install-names'
        names, plain, opened = shown(os.path.join(drive_space(), 'Files'))
        expect(sorted(names) == ['<i>x.txt', 'Holiday', 'Holiday/renamed.txt'] and plain == [] and all(entry['NameKey'] == data_key for entry in names.values())
            and all(entry['FileKey'] == data_key for entry in names.values() if not entry['Folder']) and ivs_kept(os.path.join(drive_space(), 'Files')),
            'every name the page gave in Drive is sealed with the data key, each under the IV its folder keeps, & opens as the page shows it: ' + json.dumps(sorted(names)))
        found_steps('install-found', '1 older file was encrypted.', data_key, ['Holiday', '<i>x.txt', 'found.txt'])

    def drive_space():
        drive = '/DATA/HRCloud3/Libraries/Drive'
        return os.path.join(drive, sorted(name for name in os.listdir(drive) if not name.startswith('.'))[0])

    # / The keys a name in Drive may be sealed with by now, which is the data key at the install level & any of her own keys at the user level,
    # / & the key a name in Team is sealed with, or an empty string where the library keeps names as they are given.
    def drive_namers():
        if LEVEL == 'none':
            return set()
        if LEVEL in ('install', 'compress'):
            return {re.search(r'^KeyId ([0-9a-f]{16})$', open('/DATA/HRCloud3/Secrets/hrcloud3-data-key.php').read(), re.M).group(1)}
        return {entry.get('Id', '') for entry in keys_record().get('Keys', [])} - {''}

    def team_namer():
        return '' if LEVEL == 'none' else re.search(r'^KeyId ([0-9a-f]{16})$', open('/DATA/HRCloud3/Secrets/hrcloud3-data-key.php').read(), re.M).group(1)

    def choose_row(name):
        exact_name = re.compile('^' + re.escape(name) + '$')
        page.locator('#hrc3FilesBody tr', has=page.locator('td:nth-child(2) .hrc3-link-button', has_text=exact_name)).locator("td.hrc3-choose input[type='checkbox']").check()

    # / From v1.1.4 a folder is listed once its rows are drawn or it says it is empty, & not while the page still says Loading, which it
    # / says before its first listing is answered.
    def wait_listed():
        page.wait_for_function("() => { const t = document.getElementById('hrc3FilesTable'); const e = document.getElementById('hrc3FilesEmpty'); return (t && !t.hidden && document.querySelectorAll('#hrc3FilesBody tr').length > 0) || (e && !e.hidden && e.textContent.trim() !== 'Loading'); }", timeout=20000)
        page.wait_for_timeout(300)

    # / From v1.1.6 the names a listing comes to hold, in any order, once it holds the ones expected, or what it holds after twenty seconds.
    def names_once(expected):
        for attempt in range(100):
            if sorted(row_names()) == sorted(expected):
                break
            page.wait_for_timeout(200)
        return row_names()

    # / From v1.1.0 a user's rules put files away for her, in Settings, & the Files page organizes, moves & deletes what she chooses.
    def organize_steps():
        config = '/DATA/HRCloud3/Application/Resources/config.php'
        step['name'] = 'organize-none'
        go_to('files', 'Files - HRCloud3')
        wait_listed()
        before = row_names()
        first_file = page.eval_on_selector('#hrc3FilesBody button.hrc3-entry-file', 'e => e.textContent.trim()')
        choose_row(first_file)
        expect(page.is_visible('#hrc3FilesSelection') and page.eval_on_selector('#hrc3FilesSelectionCount', 'e => e.textContent') == '1 chosen', 'choosing a file shows the bar, which says 1 is chosen')
        page.click('#hrc3FilesOrganize')
        expect(files_status('You have no rules yet. Add them in Settings, under Organize your files.'), 'organizing with no rules says where to add them, & sends nothing')
        page.click('#hrc3FilesClearSelection')
        expect(page.is_hidden('#hrc3FilesSelection') and page.eval_on_selector_all("#hrc3FilesBody input[type='checkbox']", 'l => l.every(x => !x.checked)'), 'Clear forgets what was chosen, & hides the bar')

        step['name'] = 'organize-card'
        go_to('settings', 'Settings - HRCloud3')
        # / The rest is drawn in blue, so the new look is seen light as well as dark. From v1.1.3 blue is kept as it is chosen, & shown at once.
        page.select_option("select[data-hrc3-choice='color']", 'blue')
        expect(status_text(page, "#hrc3AppearanceForm .hrc3-choice-row:has(select[data-hrc3-choice='color']) [data-hrc3-status]") == 'Saved.'
            and page.eval_on_selector('html', "e => e.getAttribute('data-color')") == 'blue', 'she keeps blue, which is shown at once')
        page.wait_for_function("() => { const s = document.getElementById('hrc3SmartUpload'); return s && !s.disabled; }", timeout=20000)
        expect(page.is_visible('#hrc3OrganizeCard') and page.eval_on_selector('#hrc3RulesEmpty', "e => !e.hidden && e.textContent.trim() === 'You have no rules yet.'")
            and page.is_hidden('#hrc3Rules') and not page.is_checked('#hrc3SmartUpload'), 'settings offers rules for organizing files, & she has none yet')
        expect(page.eval_on_selector_all('#hrc3RuleLibrary option', 'o => o.map(x => x.value)') == ['Drive', 'Team'], 'a rule may put files in the libraries she may write, Drive & Team')
        expect(page.is_hidden('#hrc3RuleExtensionsLabel'), 'extensions are asked for only where a rule names them')
        shot(page, '50-organize-empty')

        def add_rule(kind, extensions, library, folder, said):
            page.select_option('#hrc3RuleKind', kind)
            if kind == 'extensions':
                page.fill('#hrc3RuleExtensions', extensions)
            page.select_option('#hrc3RuleLibrary', library)
            page.fill('#hrc3RuleFolder', folder)
            page.click("#hrc3RuleForm button[type='submit']")
            text = status_text(page, '#hrc3OrganizeStatus')
            expect(text == said, 'a rule for ' + kind + ' ' + extensions + ' into ' + library + '/' + folder + ' says: ' + text)
            page.wait_for_timeout(300)

        def rule_texts():
            return page.eval_on_selector_all('#hrc3Rules .hrc3-rule-text', 'l => l.map(x => x.textContent)')

        step['name'] = 'organize-rules'
        page.select_option('#hrc3RuleKind', 'extensions')
        expect(page.is_visible('#hrc3RuleExtensionsLabel'), 'choosing extensions asks for them')
        add_rule('extensions', 'TXT, .md', 'Drive', 'Holiday', 'The rule was added.')
        add_rule('extensions', 'csv', 'Team', '', 'The rule was added.')
        add_rule('extensions', 'log', 'Drive', 'Nowhere', 'That is not there any more.')
        add_rule('images', '', 'Drive', 'Holiday', 'The rule was added.')
        expect(rule_texts() == ['Files ending in .txt, .md go to Drive / Holiday', 'Files ending in .csv go to the top of Team', 'Images go to Drive / Holiday'],
            'each rule is a sentence, in the order they are tried, & a rule whose folder is not there is refused: ' + json.dumps(rule_texts()))
        page.locator('#hrc3Rules li').nth(2).locator('button').click()
        expect(status_text(page, '#hrc3OrganizeStatus') == 'The rule was removed.' and rule_texts() == ['Files ending in .txt, .md go to Drive / Holiday', 'Files ending in .csv go to the top of Team'],
            'a rule is removed by its own button')
        page.check('#hrc3SmartUpload')
        expect(status_text(page, '#hrc3OrganizeStatus') == 'Saved.' and page.is_checked('#hrc3SmartUpload'), 'organizing uploads is turned on')
        page.wait_for_function("!document.getElementById('hrc3SmartUpload').disabled", timeout=20000)
        shot(page, '51-organize-rules')
        page.set_viewport_size({'width': 390, 'height': 844})
        page.wait_for_timeout(300)
        expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen the rules run off no side')
        shot(page, '51-organize-rules-narrow')
        page.set_viewport_size({'width': 1200, 'height': 800})
        go_to('settings', 'Settings - HRCloud3')
        page.wait_for_function("() => { const s = document.getElementById('hrc3SmartUpload'); return s && !s.disabled; }", timeout=20000)
        expect(rule_texts() == ['Files ending in .txt, .md go to Drive / Holiday', 'Files ending in .csv go to the top of Team'] and page.is_checked('#hrc3SmartUpload'), 'the rules & the switch are kept')
        open(os.path.join(OUT, 'dom-50-settings-organize.html'), 'w').write(page.content())
        kept = []
        for at, folders, files in os.walk('/DATA/HRCloud3'):
            if 'Organize' in files and not at.startswith('/DATA/HRCloud3/Libraries'):
                kept.append(os.path.join(at, 'Organize'))
        rules = json.loads(open(kept[0]).read()) if len(kept) == 1 else {}
        holiday_folder = (rules.get('Rules') or [{}])[0].get('Folder', [])
        expect(len(kept) == 1 and rules.get('SmartUpload') is True and len(rules.get('Rules', [])) == 2 and isinstance(holiday_folder, list) and len(holiday_folder) == 1
            and ((LEVEL == 'none' and holiday_folder == ['Holiday']) or (LEVEL != 'none' and re.fullmatch(r'~[a-z2-7]{4}[a-z2-7]+', str(holiday_folder[0])) is not None)),
            'the account keeps its rules in a file of its own, with each folder as its names on the disk, ' + json.dumps(holiday_folder))

        step['name'] = 'organize-upload'
        go_to('files', 'Files - HRCloud3')
        wait_listed()
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'memo.txt', 'mimeType': 'text/plain', 'buffer': b'a memo'}, {'name': 'notes.md', 'mimeType': 'text/markdown', 'buffer': b'# notes'},
            {'name': 'data.csv', 'mimeType': 'text/csv', 'buffer': b'a,b\n1,2\n'}, {'name': 'photo.dat', 'mimeType': 'application/octet-stream', 'buffer': b'no rule matches'}])
        expect(files_status('4 files were uploaded.'), 'four files are uploaded, each put away as it arrives')
        expect(sorted(names_once(before + ['photo.dat'])) == sorted(before + ['photo.dat']), 'only the file no rule matches is kept where it was uploaded: ' + json.dumps(row_names()))
        page.click("#hrc3FilesBody button.hrc3-entry-folder:text-is('Holiday')")
        page.wait_for_function("() => Array.from(document.querySelectorAll('#hrc3FilesBody .hrc3-link-button')).some(b => b.textContent === 'memo.txt')", timeout=20000)
        expect('memo.txt' in row_names() and 'notes.md' in row_names() and 'renamed.txt' in row_names(), 'a text file & a markdown file went to Holiday: ' + json.dumps(row_names()))
        page.select_option('#hrc3FilesLibrary', 'Team')
        page.wait_for_function("() => Array.from(document.querySelectorAll('#hrc3FilesBody .hrc3-link-button')).some(b => b.textContent === 'data.csv')", timeout=20000)
        expect(sorted(row_names()) == ['data.csv', 'other.txt'], 'a spreadsheet went to the top of Team')
        names, plain, opened = shown(os.path.join(drive_space(), 'Files'), state['password'])
        expect(LEVEL == 'none' or (names.get('Holiday/memo.txt', {}).get('NameKey') in drive_namers() and names.get('Holiday/notes.md', {}).get('NameKey') in drive_namers() and plain == []),
            'what was put away in Drive is named with ' + ', '.join(sorted(drive_namers())) + ' on the disk')
        team, team_plain, team_opened = shown('/DATA/HRCloud3/Libraries/Team')
        # / What another program put in Team was put back from the trash, which seals its name as any name given there is, & leaves the file as it was.
        expect(LEVEL == 'none' or (team.get('data.csv', {}).get('NameKey') == team_namer() and team.get('data.csv', {}).get('FileKey') == team_namer()
            and team.get('other.txt', {}).get('FileKey') == '' and team.get('other.txt', {}).get('NameKey') == team_namer()),
            'what was put away in Team is sealed & named with the data key, & what another program put there is named so as it was put back, & is plain as it was: '
            + json.dumps({name: team[name] for name in ('data.csv', 'other.txt') if name in team}))

        step['name'] = 'organize-choose'
        page.select_option('#hrc3FilesLibrary', 'Drive')
        page.wait_for_function("() => Array.from(document.querySelectorAll('#hrc3FilesBody .hrc3-link-button')).some(b => b.textContent === 'photo.dat')", timeout=20000)
        page.wait_for_timeout(300)
        choose_row('<i>x.txt')
        choose_row('photo.dat')
        expect(page.eval_on_selector('#hrc3FilesSelectionCount', 'e => e.textContent') == '2 chosen' and page.evaluate("document.getElementById('hrc3FilesSelectAll').indeterminate"),
            'two are chosen, & the box that chooses everything says only some are')
        shot(page, '52-files-selection')
        page.click('#hrc3FilesOrganize')
        expect(files_status('1 item was put away. No rule matches 1.'), 'organizing puts away what a rule matches, & says what no rule matches')
        stayed = [name for name in before if name != '<i>x.txt'] + ['photo.dat']
        expect(sorted(names_once(stayed)) == sorted(stayed), 'the text file left for Holiday, & the other stayed: ' + json.dumps(row_names()))
        page.check('#hrc3FilesSelectAll')
        expect(page.eval_on_selector('#hrc3FilesSelectionCount', 'e => e.textContent') == str(len(row_names())) + ' chosen', 'the box chooses everything listed')
        page.click('#hrc3FilesClearSelection')
        expect(page.is_hidden('#hrc3FilesSelection') and not page.is_checked('#hrc3FilesSelectAll'), 'and Clear forgets it all')
        choose_row('photo.dat')
        page.click('#hrc3FilesMoveSelected')
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        expect(page.eval_on_selector('#hrc3FilesDialogMessage', 'e => e.textContent') == 'Move 1 item', 'moving what was chosen asks where to')
        confirm_dialog(folder='Holiday')
        expect(files_status('1 item was moved.'), 'what was chosen is moved')
        # / The folder it left lists photo.dat until it is drawn again, so from v1.1.6 the step waits for that, & then for a name only Holiday has.
        expect('photo.dat' not in names_once([name for name in stayed if name != 'photo.dat']), '& is gone from here')
        page.click("#hrc3FilesBody button.hrc3-entry-folder:text-is('Holiday')")
        page.wait_for_function("() => { const names = Array.from(document.querySelectorAll('#hrc3FilesBody .hrc3-link-button')).map(b => b.textContent); return names.includes('photo.dat') && names.includes('notes.md'); }", timeout=20000)
        page.wait_for_timeout(300)
        choose_row('photo.dat')
        choose_row('notes.md')
        page.click('#hrc3FilesDeleteSelected')
        page.wait_for_selector('#hrc3FilesDialog[open]', timeout=10000)
        expect(page.eval_on_selector('#hrc3FilesDialogMessage', 'e => e.textContent') == 'Move 2 items to the trash?', 'deleting what was chosen asks first')
        page.click('#hrc3FilesDialogConfirm')
        expect(files_status('2 items were moved to the trash.'), 'both go to the trash')
        expect(wait_rows(['<i>x.txt', 'memo.txt', 'renamed.txt']), 'Holiday holds what is left')
        names, plain, opened = shown(os.path.join(drive_space(), 'Files'), state['password'])
        expect(LEVEL == 'none' or (all(names.get(name, {}).get('NameKey') in drive_namers() for name in ('Holiday/<i>x.txt', 'Holiday/memo.txt', 'Holiday/renamed.txt')) and plain == []
            and ivs_kept(os.path.join(drive_space(), 'Files'))), 'every name moved, organized or kept in Holiday is sealed on the disk')
        page.click('#hrc3FilesTrashToggle')
        page.wait_for_function("() => JSON.stringify(Array.from(document.querySelectorAll('#hrc3FilesBody tr td:nth-child(2)')).map(c => c.textContent.trim()).sort()) === JSON.stringify(['notes.md', 'photo.dat'])", timeout=20000)
        expect(True, 'the trash lists both as she named them')
        page.click('#hrc3FilesTrashToggle')
        shot(page, '53-files-organized')

    # / From v1.1.0 Home holds HRAI, which reads what she asks in English, by rules, on this server.
    def hrai_steps():
        step['name'] = 'hrai'
        go_to('home', 'Home - HRCloud3')

        def ask(text=None, chip=None, navigates=False):
            count = page.locator('#hrc3AssistantThread > li').count()
            if chip is not None:
                page.click("[data-hrc3-ask='%s']" % chip)
            else:
                page.fill('#hrc3AssistantInput', text)
                page.click('#hrc3AssistantAsk')
            if navigates:
                return '', ''
            page.wait_for_function("(n) => document.querySelectorAll('#hrc3AssistantThread > li').length >= n + 2", arg=count, timeout=20000)
            return (page.eval_on_selector('#hrc3AssistantThread > li:nth-last-child(2)', 'e => e.textContent.trim()'),
                    page.eval_on_selector('#hrc3AssistantThread > li:last-child', 'e => e.textContent.trim()'))

        said, answered = ask(chip='What can you do?')
        expect(said == 'You: What can you do?' and answered.startswith('HRAI: Here is what I can do:') and page.locator('#hrc3AssistantThread > li:last-child li').count() == 5,
            'a suggestion asks what it says, & HRAI lists what it can do: ' + answered)
        said, answered = ask(chip='How much space am I using?')
        expect(answered.startswith('HRAI: You are using ') and ' you may keep.' in answered and page.locator('#hrc3AssistantThread > li:last-child meter').count() == 1,
            'HRAI says how much space she keeps, against her quota: ' + answered)
        said, answered = ask(text='please find memo')
        expect(answered.startswith('HRAI: I found 1 match for memo:') and page.eval_on_selector('#hrc3AssistantThread > li:last-child li', 'e => e.textContent').startswith('memo.txt \u2014 Drive / Holiday'),
            'HRAI finds a file by what its name holds, & says where it is: ' + answered)
        said, answered = ask(text='make a folder called "Rock in Roll" in Drive')
        expect(answered.startswith('HRAI: I made the folder Rock in Roll in Drive.'), 'HRAI makes a folder whose name holds in, put in quotes: ' + answered)
        names, plain, opened = shown(os.path.join(drive_space(), 'Files'), state['password'])
        expect('Rock in Roll' in names and names['Rock in Roll']['Folder'] and (LEVEL == 'none' or (names['Rock in Roll']['NameKey'] in drive_namers() and plain == [])),
            'the folder is there, & sealed on the disk where Drive seals names')
        said, answered = ask(text='make a folder called Projects in Nowhere')
        expect(answered.startswith('HRAI: I could not make the folder'), 'a folder in a place that is not there is not made, & HRAI says so: ' + answered)
        said, answered = ask(text='<b>bold</b> <img src=x onerror=alert(1)>')
        expect(said == 'You: <b>bold</b> <img src=x onerror=alert(1)>' and page.locator('#hrc3AssistantLog img, #hrc3AssistantLog b').count() == 0
            and answered.startswith('HRAI: I do not know how to do that yet. Here is what I can do:'), 'what she asks is shown as text, & what HRAI cannot do is answered with what it can')
        page.fill('#hrc3AssistantInput', 'x' * 300)
        expect(len(page.input_value('#hrc3AssistantInput')) == 256, 'the box takes at most 256 characters')
        page.fill('#hrc3AssistantInput', '')
        shot(page, '60-hrai')
        page.set_viewport_size({'width': 390, 'height': 844})
        page.wait_for_timeout(300)
        expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen the conversation runs off no side')
        shot(page, '60-hrai-narrow')
        page.set_viewport_size({'width': 1200, 'height': 800})
        with page.expect_navigation(timeout=20000):
            page.locator('#hrc3AssistantThread > li', has_text='I found 1 match for memo').locator('button').first.click()
        page.wait_for_load_state('load')
        expect(page.title() == 'Files - HRCloud3' and page.evaluate('window.location.hash') == '#Drive/Holiday', 'Show in Files opens the folder a file was found in')
        expect(wait_rows(['<i>x.txt', 'memo.txt', 'renamed.txt']), 'which lists it')
        go_to('home', 'Home - HRCloud3')
        with page.expect_navigation(timeout=20000):
            ask(text='open apps', navigates=True)
        page.wait_for_load_state('load')
        expect(page.title() == 'Apps - HRCloud3', 'HRAI opens a page it is asked to')
        go_to('home', 'Home - HRCloud3')
        with page.expect_navigation(timeout=20000):
            ask(text='hrai, open the team library', navigates=True)
        page.wait_for_load_state('load')
        expect(page.title() == 'Files - HRCloud3' and page.evaluate('window.location.hash') == '#Team', 'HRAI opens a library it is asked to, whatever its case')
        expect(wait_rows(['data.csv', 'other.txt']), 'which is listed')
        go_to('home', 'Home - HRCloud3')
        logged = ''
        for log_name in sorted(os.listdir('/DATA/HRCloud3/Logs')):
            log_path = os.path.join('/DATA/HRCloud3/Logs', log_name)
            if os.path.isfile(log_path) and not os.path.islink(log_path):
                logged += open(log_path, encoding='utf-8', errors='replace').read()
        expect('Rock in Roll' not in logged and 'Nowhere' not in logged and 'onerror' not in logged and 'please find memo' not in logged, 'nothing she asked HRAI is in the log')

    # / From v1.1.0 an administrator may offer a terms of service & a privacy policy, & require users to agree to them.
    def agreement_steps():
        step['name'] = 'documents'
        config = '/DATA/HRCloud3/Application/Resources/config.php'
        terms_path = '/DATA/HRCloud3/Application/Resources/terms.txt'
        privacy_path = '/DATA/HRCloud3/Application/Resources/privacy.txt'
        with open(terms_path, 'wb') as handle:
            handle.write('\ufeffThese are the terms of this server.\r\nRule one: be kind.\r\n<b>Not markup</b>\r\n'.encode('utf-8'))
        with open(privacy_path, 'wb') as handle:
            handle.write(b'We keep your files & nothing about you.\n')
        os.chmod(terms_path, 0o644)
        os.chmod(privacy_path, 0o644)
        text = open(config).read()
        for setting, value in (('TermsOfServiceFile', "'" + terms_path + "'"), ('PrivacyPolicyFile', "'" + privacy_path + "'"), ('RequireAgreement', 'TRUE'), ('AllowRegistration', 'TRUE')):
            text, made = re.subn(r'^\$' + setting + r' = [^;]*;$', '$' + setting + ' = ' + value + ';', text, flags=re.M)
            expect(made == 1, 'config.php sets --' + setting + '--')
        open(config, 'w').write(text)
        status, said = application(['-v'])
        expect('Terms of service offered, privacy policy offered, & a user must agree again once either changes' in said, '-v says both are offered, & that a user agrees again once either changes')
        go_to('home', 'Home - HRCloud3')
        expect(page.eval_on_selector_all('.hrc3-footer form button', 'l => l.map(x => x.childNodes[0].textContent.trim())') == ['Terms of Service', 'Privacy Policy'],
            'every page offers both below what it holds')
        with context.expect_page() as opened_page:
            page.click('#hrc3DocumentTerms button')
        reading = opened_page.value
        reading.on('console', lambda message: (problems if message.type in ('error', 'warning') else chatter).append(('console-' + message.type, step['name'], message.text)))
        reading.on('pageerror', lambda error: problems.append(('pageerror', step['name'], str(error))))
        reading.wait_for_load_state('load')
        expect(reading.title() == 'Terms of Service - HRCloud3' and reading.eval_on_selector('.hrc3-document-text', 'e => e.textContent') == 'These are the terms of this server.\nRule one: be kind.\n<b>Not markup</b>\n'
            and reading.locator('.hrc3-document-text b').count() == 0, 'the terms open in a new tab, as text, with its byte order mark dropped & each line ended as a page shows it')
        expect(reading.evaluate('window.name') == '' and 'SignInKey' not in sent.get('page', []), 'the tab it opens in carries no key, & the request that drew it sent none: ' + json.dumps(sent.get('page')))
        shot(reading, '70-terms')
        reading.close()

        def agree_and_sign_in(password, outcome):
            page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
            page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", password)
            page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
            text = status_text(page, '#hrc3SignInMessage')
            expect(text == outcome, 'signing in asks her to agree first: ' + text)
            expect(page.is_visible("[data-hrc3-page='signin'] [data-hrc3-agreement]") and page.input_value("[data-hrc3-page='signin'] input[name='SignInPassword']") == password
                and re.fullmatch(r'[a-f0-9]{64}', page.get_attribute("[data-hrc3-page='signin'] input[name='SignInAgreement']", 'value') or '') is not None,
                'the agreement shows, with the hash of what the documents say now, & the password she typed is kept')
            page.check("[data-hrc3-page='signin'] input[name='SignInAgreement']")
            with page.expect_navigation():
                page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
            page.wait_for_load_state('load')
            expect(page.title() == 'Home - HRCloud3' and 'SignInAgreement' in sent.get('signin', []), 'once she agrees she is signed in')

        step['name'] = 'agree-signin'
        with page.expect_navigation():
            page.click('#hrc3SignOut')
        page.wait_for_load_state('load')
        expect(page.locator('#hrc3DocumentTerms').count() == 1 and page.locator('#hrc3DocumentPrivacy').count() == 1, 'the sign in page offers both too')
        page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'alice')
        page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", state['password'])
        page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
        status_text(page, '#hrc3SignInMessage')
        shot(page, '71-agreement-signin')
        page.goto(BASE + 'cloudCore.php')
        page.wait_for_load_state('load')
        agree_and_sign_in(state['password'], 'Read the documents below, and tick that you agree to them, to go on.')
        terms_hash = hashlib.sha256('These are the terms of this server.\nRule one: be kind.\n<b>Not markup</b>\n'.encode('utf-8')).hexdigest()
        kept = ''
        for at, folders, files in os.walk('/DATA/HRCloud3/Accounts'):
            for name in files:
                kept += open(os.path.join(at, name), encoding='utf-8', errors='replace').read()
        expect('"Agreed"' in kept and terms_hash in kept and 'be kind' not in kept, 'her account keeps the hash of what she agreed to, & never the text')

        step['name'] = 'agree-again'
        with open(terms_path, 'wb') as handle:
            handle.write(b'These are the new terms of this server.\n')
        with page.expect_navigation():
            page.click('#hrc3SignOut')
        page.wait_for_load_state('load')
        agree_and_sign_in(state['password'], 'Read the documents below, and tick that you agree to them, to go on.')

        step['name'] = 'agree-register'
        with page.expect_navigation():
            page.click('#hrc3SignOut')
        page.wait_for_load_state('load')
        page.click("[data-hrc3-page='signin'] [data-hrc3-show='register']")
        expect(page.is_visible("[data-hrc3-page='register'] [data-hrc3-agreement]") and page.get_attribute("[data-hrc3-page='register'] input[name='SignInAgreement']", 'required') is not None,
            'registering asks a visitor to agree, & will not go on until they do')
        page.fill("[data-hrc3-page='register'] input[name='SignInUsername']", 'bob')
        page.fill("[data-hrc3-page='register'] input[name='SignInEmail']", 'bob@example.com')
        page.fill("[data-hrc3-page='register'] input[name='SignInPassword']", 'a-long-enough-password-1')
        asked = len([entry for entry in requests if entry[4] == 'register'])
        page.click("[data-hrc3-page='register'] form[data-hrc3-signin='register'] > button[type='submit']")
        page.wait_for_timeout(800)
        expect(len([entry for entry in requests if entry[4] == 'register']) == asked, 'without the box ticked nothing is sent')
        page.check("[data-hrc3-page='register'] input[name='SignInAgreement']")
        page.click("[data-hrc3-page='register'] form[data-hrc3-signin='register'] > button[type='submit']")
        text = status_text(page, '#hrc3SignInMessage')
        expect(text == 'Your account was created. We emailed you a code to confirm it.' and 'SignInAgreement' in sent.get('register', []), 'with it ticked, the account is made: ' + text)
        expect(page.is_visible("[data-hrc3-page='confirm']"), 'and the page asks for the code it was mailed')
        shot(page, '72-agreement-register')
        page.click("[data-hrc3-page='confirm'] [data-hrc3-show='signin']")
        sign_in_with(state['password'], 'Home - HRCloud3')


    # / The level each user chooses, & what an administrator allows of recovery keys, from v1.0.4.
    def choice_steps():
        drive = '/DATA/HRCloud3/Libraries/Drive'
        space = os.path.join(drive, sorted(name for name in os.listdir(drive) if not name.startswith('.'))[0])
        data_key = re.search(r'^KeyId ([0-9a-f]{16})$', open('/DATA/HRCloud3/Secrets/hrcloud3-data-key.php').read(), re.M).group(1)
        config = '/DATA/HRCloud3/Application/Resources/config.php'

        # / From v1.1.0 each file is found by the name a user sees, which a level above none seals on the disk, & namers says what sealed each name.
        def seals():
            names, plain, opened = shown(os.path.join(space, 'Files'), state['password'])
            return {shown_name: entry['FileKey'] for shown_name, entry in names.items() if not entry['Folder']}

        def namers():
            names, plain, opened = shown(os.path.join(space, 'Files'), state['password'])
            return {shown_name: entry['NameKey'] for shown_name, entry in names.items()}, plain

        def set_policy(policy):
            text = open(config).read()
            text = re.sub(r"^\$RecoveryKeys = '[a-z]+';$", "$RecoveryKeys = '%s';" % policy, text, flags=re.M)
            open(config, 'w').write(text)

        def card_ready():
            page.wait_for_function("!document.getElementById('hrc3LevelsCard').hidden", timeout=20000)
            return page.eval_on_selector_all("#hrc3Levels input[type='radio']:checked", 'l => l.map(x => x.value)')

        # / From v1.1.3 choosing a level only chooses it, & Drive's button changes it once she confirms the change in the dialog, which
        # / says what the change does. The button does nothing until another level is chosen, & keeps the keyboard's focus throughout.
        change_button = "#hrc3Levels .hrc3-form > button"

        # / Chooses a level & presses the button, & hands back what the dialog asks, or None where no dialog opened.
        # / Playwright will not press a button marked aria-disabled, so a button that does nothing is None too, & the check that
        # / expected a dialog fails by its own words, in place of an exception that would end the run.
        def ask_level(level):
            page.check("#hrc3Levels input[type='radio'][value='%s']" % level)
            try:
                page.click(change_button, timeout=5000)
                page.wait_for_function("document.getElementById('hrc3LevelDialog').open", timeout=10000)
            except Exception:
                return None
            return [page.eval_on_selector('#hrc3LevelDialogMessage', 'e => e.textContent'), page.eval_on_selector('#hrc3LevelDialogNote', 'e => e.textContent')]

        def choose(level, expected, asked):
            before = sent_count('level')
            expect(page.get_attribute(change_button, 'aria-disabled') == 'true', 'the button that changes Drive\'s level does nothing until another level is chosen')
            shown_asked = ask_level(level)
            expect(shown_asked == asked and sent_count('level') == before, 'choosing ' + level + ' sends nothing, & the dialog asks: ' + json.dumps(shown_asked))
            if shown_asked is None:
                return
            page.click("#hrc3LevelDialog button[value='confirm']")
            said = status_text(page, '#hrc3Levels [data-hrc3-status]')
            expect(said == expected and sent_count('level') == before + 1, 'confirming ' + level + ' changes it with one request, & says: ' + said)
            expect(page.eval_on_selector_all("#hrc3Levels input[type='radio']", 'l => l.every(x => !x.disabled) && l.filter(x => x.checked).map(x => x.value).join() === "%s"' % level)
                and page.get_attribute(change_button, 'aria-disabled') == 'true', 'and the choice is ' + level + ', & may be made again')
            expect(page.evaluate('(s) => document.activeElement === document.querySelector(s)', change_button), 'the keyboard\'s focus is on the button once the dialog closes, & stays there')

        raise_note = 'What Drive holds of yours is encrypted this way the next time you open it in Files.'
        lower_note = 'Only what you add to Drive from now on is kept this way. What is encrypted now stays encrypted.'

        step['name'] = 'choice-card'
        go_to('settings', 'Settings - HRCloud3')
        checked = card_ready()
        legends = page.eval_on_selector_all('#hrc3Levels legend', 'l => l.map(x => x.textContent)')
        labels = page.eval_on_selector_all('#hrc3Levels label', 'l => l.map(x => x.textContent.trim())')
        expect(legends == ['Drive'] and labels == ['Not encrypted', "Encrypted with the server's key", 'Encrypted with your own key'] and checked == ['none'],
            'settings offers a choice for Drive alone, at three levels, with none chosen: ' + json.dumps([legends, labels, checked]))
        expect(page.is_visible('#hrc3LevelsMore') and page.locator('#hrc3Levels .hrc3-compress-row').count() == 0,
            'and says what choosing a level does, & offers no switch to compress where no library offers one')
        expect(page.locator('#hrc3RecoveryRequired').count() == 0 and page.locator('#hrc3RecoveryForbidden').count() == 0, 'nothing says a recovery key is required or forbidden')
        open(os.path.join(OUT, 'dom-40-settings-levels.html'), 'w').write(page.content())
        shot(page, '40-choice-card')
        page.set_viewport_size({'width': 390, 'height': 844})
        page.wait_for_timeout(300)
        expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen the choice runs off no side')
        shot(page, '40-choice-card-narrow')
        page.set_viewport_size({'width': 1200, 'height': 800})

        # / Cancel & Escape each close the dialog & send nothing, & leave the level chosen as she left it.
        step['name'] = 'choice-cancel'
        before = sent_count('level')
        cancelled = ask_level('user')
        if cancelled is not None:
            page.click("#hrc3LevelDialog button[value='cancel']")
            page.wait_for_function("!document.getElementById('hrc3LevelDialog').open", timeout=10000)
        escaped = ask_level('user')
        if escaped is not None:
            page.keyboard.press('Escape')
            page.wait_for_function("!document.getElementById('hrc3LevelDialog').open", timeout=10000)
        page.wait_for_timeout(500)
        expect(cancelled is not None and escaped is not None and sent_count('level') == before
            and page.eval_on_selector_all("#hrc3Levels input[type='radio']:checked", 'l => l.map(x => x.value)') == ['user'] and page.get_attribute(change_button, 'aria-disabled') == 'false',
            'Cancel & Escape send nothing, & leave the level chosen as she left it: ' + json.dumps([cancelled is not None, escaped is not None, sent_count('level') - before]))
        # / From v1.1.3's second delivery a submit whose button the browser does not name closes the dialog as cancel, as every submit is
        # / in a browser without SubmitEvent.submitter. requestSubmit() with no button is such a submit in this one.
        unnamed = ask_level('user')
        if unnamed is not None:
            page.evaluate("document.getElementById('hrc3LevelDialogForm').requestSubmit()")
            page.wait_for_function("!document.getElementById('hrc3LevelDialog').open", timeout=10000)
        page.wait_for_timeout(500)
        closed_as = page.eval_on_selector('#hrc3LevelDialog', 'dialog => dialog.returnValue')
        expect(unnamed is not None and closed_as == 'cancel' and sent_count('level') == before,
            'a submit whose button the browser does not name closes the dialog as cancel, & sends nothing: ' + json.dumps([unnamed is not None, closed_as, sent_count('level') - before]))
        page.check("#hrc3Levels input[type='radio'][value='none']")
        expect(page.get_attribute(change_button, 'aria-disabled') == 'true', 'choosing the level Drive is at leaves the button doing nothing')

        step['name'] = 'choice-install'
        choose('install', 'Saved.', ["Change how Drive keeps your files to “Encrypted with the server's key”?", raise_note])
        expect(open(os.path.join(space, 'Level')).read() == 'install\n', 'her space records the install level')
        go_to('files', 'Files - HRCloud3')
        page.wait_for_function("document.getElementById('hrc3FilesNote').textContent === '2 older files were encrypted.'", timeout=30000)
        expect(page.eval_on_selector('#hrc3FilesLibraryNote', 'e => e.textContent') == 'Only you can see this library. Its files are kept encrypted on the server.', 'Drive says it is kept encrypted on the server')
        found = seals()
        expect(len(found) == 2 and set(found.values()) == {data_key}, 'opening Drive encrypts each file she kept there with the data key, & says so: ' + json.dumps(found))
        named, plain = namers()
        expect(sorted(named) == ['<i>x.txt', 'Holiday', 'Holiday/renamed.txt'] and set(named.values()) == {data_key} and plain == [] and ivs_kept(os.path.join(space, 'Files')),
            'and seals every name with it, each under the IV its folder keeps: ' + json.dumps(named))
        shot(page, '41-choice-install')

        step['name'] = 'choice-user'
        go_to('settings', 'Settings - HRCloud3')
        expect(card_ready() == ['install'], 'settings shows Drive at the install level')
        choose('user', 'Saved.', ['Change how Drive keeps your files to “Encrypted with your own key”?', raise_note])
        go_to('files', 'Files - HRCloud3')
        page.wait_for_function("document.getElementById('hrc3FilesNote').textContent === '2 older files were encrypted with your key.'", timeout=30000)
        key_id = (keys_record().get('Keys') or [{}])[0].get('Id', '')
        found = seals()
        expect(re.fullmatch(r'[0-9a-f]{16}', key_id) is not None and set(found.values()) == {key_id}, 'raised to the user level, each file is sealed with her own key: ' + json.dumps(found))
        named, plain = namers()
        expect(set(named.values()) == {key_id} and plain == [], 'and each name the data key sealed is sealed again with her key: ' + json.dumps(named))
        with page.expect_download() as download_info:
            row_button('<i>x.txt', 'Download').click()
        expect(open(download_info.value.path(), 'rb').read() == b'markup', 'and downloads as it was uploaded')
        shot(page, '42-choice-user')

        step['name'] = 'choice-none'
        go_to('settings', 'Settings - HRCloud3')
        choose('none', 'Saved.', ['Change how Drive keeps your files to “Not encrypted”?', lower_note])
        go_to('files', 'Files - HRCloud3')
        # / The page offers an upload only once its listing says the library may be written, so the driver waits for the listing.
        wait_rows(['Holiday', '<i>x.txt'])
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'later.txt', 'mimeType': 'text/plain', 'buffer': b'added at none'}])
        expect(files_status('1 file was uploaded.'), 'lowered to none, a file is uploaded')
        found = seals()
        expect(found.get('later.txt') == '' and found.get('<i>x.txt') == key_id and found.get(os.path.join('Holiday', 'renamed.txt')) == key_id,
            'what she adds after is kept as it was given, & nothing sealed before is kept less encrypted: ' + json.dumps(found))
        named, plain = namers()
        expect(plain == ['later.txt'] and named.get('<i>x.txt') == key_id and named.get('Holiday') == key_id,
            'a name she gives at none is kept as she gave it, & every name sealed before stays sealed: ' + json.dumps(plain))
        expect(page.eval_on_selector('#hrc3FilesLibraryNote', 'e => e.textContent') == 'Only you can see this library.', 'Drive says nothing of encryption')

        step['name'] = 'choice-required'
        set_policy('required')
        go_to('settings', 'Settings - HRCloud3')
        expect(page.is_visible('#hrc3RecoveryRequired'), 'settings says a recovery key is required')
        card_ready()
        choose('user', 'Saved. Make a recovery key below before you add files to it, because this server requires one.', ['Change how Drive keeps your files to “Encrypted with your own key”?', raise_note])
        open(os.path.join(OUT, 'dom-43-settings-required.html'), 'w').write(page.content())
        shot(page, '43-choice-required')
        go_to('files', 'Files - HRCloud3')
        held = 'Make a recovery key in Settings first. This library encrypts your files with your own key, and this server keeps nothing encrypted with it until you have a recovery key.'
        page.wait_for_function("(t) => document.getElementById('hrc3FilesNote').textContent === t", arg=held, timeout=20000)
        expect(page.is_visible('#hrc3FilesUploadLabel'), 'uploading is still offered, so she is told why it is refused')
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'held.txt', 'mimeType': 'text/plain', 'buffer': b'held for a recovery key'}])
        expect(files_status('0 files were uploaded. held.txt: ' + held), 'an upload is refused until she has a recovery key, & says why')
        found = seals()
        expect('held.txt' not in found and found.get('later.txt') == '', 'nothing is kept, & nothing is sealed with her key while it is held: ' + json.dumps(found))
        with page.expect_download() as download_info:
            row_button('later.txt', 'Download').click()
        expect(open(download_info.value.path(), 'rb').read() == b'added at none', 'what she keeps there still downloads')
        shot(page, '44-choice-held')
        go_to('settings', 'Settings - HRCloud3')
        page.fill("form[data-hrc3-action='recovery-make'] input[name='SignInPassword']", 'correct-horse-battery-staple')
        page.click("form[data-hrc3-action='recovery-make'] button[type='submit']")
        expect(status_text(page, "form[data-hrc3-action='recovery-make'] [data-hrc3-status]") == 'Your recovery key is below.', 'she makes a recovery key')
        expect(not page.is_visible('#hrc3RecoveryRequired') and page.eval_on_selector('#hrc3LevelsCard', "e => e.getAttribute('data-hrc3-needs-recovery')") == '0',
            'the notice that one is required goes')
        go_to('files', 'Files - HRCloud3')
        page.wait_for_function("document.getElementById('hrc3FilesNote').textContent === '1 older file was encrypted with your key.'", timeout=30000)
        expect(seals().get('later.txt') == key_id and namers()[0].get('later.txt') == key_id and namers()[1] == [], 'with a recovery key made, what was added at none is sealed with her key, & so is its name')
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'held.txt', 'mimeType': 'text/plain', 'buffer': b'held for a recovery key'}])
        expect(files_status('1 file was uploaded.'), 'and an upload goes ahead')
        expect(seals().get('held.txt') == key_id and namers()[0].get('held.txt') == key_id, 'sealed with her key, & named with it')

        step['name'] = 'choice-forbidden'
        set_policy('forbidden')
        go_to('settings', 'Settings - HRCloud3')
        expect(page.is_visible('#hrc3RecoveryForbidden') and page.locator("form[data-hrc3-action='recovery-make']").count() == 0
            and page.locator('#hrc3RecoveryBox').count() == 0, 'where recovery keys are forbidden, settings says what a reset loses & offers to make none')
        open(os.path.join(OUT, 'dom-45-settings-forbidden.html'), 'w').write(page.content())
        shot(page, '45-choice-forbidden')
        before = keys_record()
        with page.expect_navigation():
            page.click('#hrc3SignOut')
        page.wait_for_load_state('load')
        sign_in_with('correct-horse-battery-staple', 'Home - HRCloud3')
        after = keys_record()
        expect(before.get('Recovery', '') != '' and after.get('Recovery', 'x') == '' and all(entry.get('Seal') == '' for entry in after.get('Keys', [])),
            'as she signs in again, her recovery key & its seals are let go')
        expect('Recovery keys are turned off here' in open('/tmp/mailbox.txt').read(), 'and she is mailed a notice')
        set_policy('offered')

    # / Compressing what she adds to Drive, from v1.1.1. Settings draws a switch for Drive alone, because Team compresses everything & offers
    # / nothing, & says nothing of levels, because no library offers one. What she uploads once it is on is compressed on the disk, & is
    # / downloaded as it was. Its name ends .log, which no rule of hers organizes.
    def compress_steps():
        step['name'] = 'compress-card'
        go_to('settings', 'Settings - HRCloud3')
        page.wait_for_function("!document.getElementById('hrc3LevelsCard').hidden", timeout=20000)
        page.wait_for_selector('#hrc3Compress0', timeout=20000)
        labels = page.eval_on_selector_all('#hrc3Levels .hrc3-compress-row label', 'l => l.map(x => x.textContent.trim())')
        notes_shown = page.eval_on_selector_all('#hrc3Levels .hrc3-compress-row .hrc3-note', 'l => l.map(x => x.textContent)')
        expect(labels == ['Compress what I add to Drive'] and notes_shown == [COMPRESS_NOTE] and page.locator('#hrc3Levels fieldset').count() == 0
            and page.is_hidden('#hrc3LevelsMore') and not page.is_checked('#hrc3Compress0')
            and page.eval_on_selector('#hrc3Compress0', "e => e.getAttribute('aria-describedby')") == 'hrc3CompressNote0',
            'settings offers to compress what she adds to Drive alone, off, with its note, & says nothing of levels: ' + json.dumps([labels, notes_shown]))
        open(os.path.join(OUT, 'dom-48-settings-compress.html'), 'w').write(page.content())
        shot(page, '48-compress-card')
        page.check('#hrc3Compress0')
        said = status_text(page, '#hrc3Levels .hrc3-compress-row [data-hrc3-status]')
        page.wait_for_function("!document.getElementById('hrc3Compress0').disabled", timeout=20000)
        expect(said == 'Saved.' and page.is_checked('#hrc3Compress0'), 'turning it on says: ' + said)
        expect(open(os.path.join(drive_space(), 'Compression')).read() == 'on\n', 'her choice is kept in her space\'s own folder')
        page.reload()
        page.wait_for_load_state('load')
        page.wait_for_selector('#hrc3Compress0', timeout=20000)
        expect(page.is_checked('#hrc3Compress0'), 'it is still on when settings is drawn again')
        page.set_viewport_size({'width': 390, 'height': 844})
        page.wait_for_timeout(300)
        expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen the switch runs off no side')
        shot(page, '48-compress-card-narrow')
        page.set_viewport_size({'width': 1200, 'height': 800})

        step['name'] = 'compress-upload'
        ledger = b'A report line that says the same thing again, as reports do.\n' * 3000
        go_to('files', 'Files - HRCloud3')
        page.wait_for_selector('#hrc3FilesLibrary option', state='attached', timeout=20000)
        if page.eval_on_selector('#hrc3FilesLibrary', 'e => e.value') != 'Drive':
            page.select_option('#hrc3FilesLibrary', 'Drive')
        page.wait_for_function("() => { const l = document.getElementById('hrc3FilesLibrary'); return l && l.value === 'Drive' && !l.disabled; }", timeout=20000)
        page.wait_for_timeout(500)
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'ledger.log', 'mimeType': 'text/plain', 'buffer': ledger}])
        expect(files_status('1 file was uploaded.'), 'a file she uploads once it is on is uploaded')
        page.wait_for_function("() => Array.from(document.querySelectorAll('#hrc3FilesBody tr td:nth-child(2)')).some(c => (c.querySelector('.hrc3-link-button') || c).textContent.trim() === 'ledger.log')",
                               timeout=20000)
        with page.expect_download() as download_info:
            row_button('ledger.log', 'Download').click()
        expect(open(download_info.value.path(), 'rb').read() == ledger, 'it downloads as it was uploaded')
        packed = []
        for at, names, files in os.walk(os.path.join(drive_space(), 'Files')):
            for name in files:
                with open(os.path.join(at, name), 'rb') as handle:
                    head = handle.read(12)
                if head[:8] == b'HRPCRYPT' and head[8] == 2:
                    packed.append((os.path.getsize(os.path.join(at, name)), head[10:12]))
        expect(len(packed) == 1 and packed[0][0] < len(ledger) // 10 and packed[0][1] == b'\x01\x00',
            'on the disk it is the one file written compressed, at the second version, raw deflate & no dictionary: ' + json.dumps([[size, method.hex()] for size, method in packed]))
        shot(page, '48-compress-upload')

        step['name'] = 'compress-off'
        go_to('settings', 'Settings - HRCloud3')
        page.wait_for_selector('#hrc3Compress0', timeout=20000)
        page.uncheck('#hrc3Compress0')
        said = status_text(page, '#hrc3Levels .hrc3-compress-row [data-hrc3-status]')
        page.wait_for_function("!document.getElementById('hrc3Compress0').disabled", timeout=20000)
        expect(said == 'Saved.' and not page.is_checked('#hrc3Compress0') and open(os.path.join(drive_space(), 'Compression')).read() == 'off\n',
            'turning it off says: ' + said + ', & is kept')

    # / From v1.1.4 the frame of the app page that holds Notes, once Notes is loaded in it, or None.
    def notes_frame():
        for attempt in range(150):
            for frame in page.frames:
                if frame.parent_frame is not None and 'AppFile=notes.html' in frame.url:
                    return frame
            page.wait_for_timeout(100)
        return None

    # / The notes Drive keeps for her, by the name on the disk opened as the page shows it, & every name & plain name beneath Files.
    def notes_kept():
        names, plain, opened = shown(os.path.join(drive_space(), 'Files'), state['password'])
        return {name[len('Apps/Notes/'):]: entry for name, entry in names.items() if name.startswith('Apps/Notes/')}, names, plain

    # / Says whether something in the frame comes to hold, & never throws, so a step that waits in vain is a check that failed.
    def frame_holds(frame, script, argument=None):
        try:
            frame.wait_for_function(script, arg=argument, timeout=20000)
            return True
        except Exception:
            return False

    # / From v1.1.4 Notes runs in a sandboxed frame of the app page, & keeps each note in Apps/Notes in Drive, through the page alone.
    def apps_steps():
        step['name'] = 'apps-open'
        go_to('apps', 'Apps - HRCloud3')
        with page.expect_navigation():
            page.click("#hrc3Launcher [data-hrc3-app='Notes']")
        page.wait_for_load_state('load')
        expect(page.title() == 'Notes - HRCloud3' and page.eval_on_selector(".hrc3-nav [aria-current='page']", 'e => e.textContent.trim()') == 'Apps',
               'the tile opens the app page, titled for Notes, with Apps the page it is on: ' + page.title())
        expect(page.eval_on_selector('#hrc3AppFrame', "f => [f.getAttribute('sandbox'), f.getAttribute('title')]") == ['allow-scripts', 'Notes'],
               "Notes's frame is sandboxed to its scripts alone")
        frame = notes_frame()
        expect(frame is not None and frame_holds(frame, "() => !document.getElementById('notes').hidden && document.getElementById('notesBlocked').hidden"),
               'Notes is told it has storage, & draws its notes, which are none yet')
        if frame is None:
            return
        expect(frame_holds(frame, "() => !document.getElementById('notesWhere').hidden && document.getElementById('notesWhere').textContent === 'Kept in Drive, in Apps/Notes.'"),
               'Notes says it keeps notes in Drive, in Apps/Notes')
        expect(frame.evaluate("self.origin") == 'null' and frame.evaluate("(() => { try { return String(parent.document.title); } catch (thrown) { return 'refused'; } })()") == 'refused'
               and frame.evaluate("(() => { try { return String(parent.name); } catch (thrown) { return 'refused'; } })()") == 'refused',
               'Notes is a page of no site, & cannot read the page around it or the key its tab keeps')
        shot(page, '90-notes-empty')

        step['name'] = 'apps-keep'
        writes, passes = sent_count('write'), sent_count('pass')
        frame.click('#notesNew')
        expect(frame_holds(frame, "() => document.getElementById('notesTitle').value === 'Untitled' && document.activeElement === document.getElementById('notesTitle')"),
               'New note makes Untitled, & chooses its title, so typing renames it')
        frame.fill('#notesTitle', 'Shopping')
        frame.press('#notesTitle', 'Tab')
        expect(frame_holds(frame, "() => [...document.querySelectorAll('.notes-item-title')].map(e => e.textContent).join('|') === 'Shopping'"), 'a title typed renames the note')
        frame.fill('#notesBody', 'eggs & milk')
        asked = page.evaluate(LEAVING_ASKS)
        expect(frame_holds(frame, "() => document.getElementById('notesStatus').textContent === 'Saved.'"), 'what is typed is kept, & Notes says Saved.')
        told = frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false')
        let_go = page.evaluate("() => window.dispatchEvent(new Event('beforeunload', { cancelable: true }))")
        expect(asked == 'asks' and told and let_go is True, 'while Notes holds what was typed & has not kept it, the page asks before it is left, & once it is kept it does not: '
               + json.dumps([asked, told, let_go]))
        kept, names, plain = notes_kept()
        expect(sorted(kept) == ['Shopping.txt'] and sent_count('write') >= writes + 2 and (LEVEL == 'none' or (kept['Shopping.txt']['FileKey'] in drive_namers()
               and kept['Shopping.txt']['NameKey'] in drive_namers() and names.get('Apps', {}).get('NameKey') in drive_namers() and plain == [])),
               "the note is Apps/Notes/Shopping.txt in Drive, through the Storage Core's write action, kept as Drive keeps every file: " + json.dumps(sorted(kept)))
        if LEVEL == 'none':
            expect(open(os.path.join(drive_space(), 'Files', 'Apps', 'Notes', 'Shopping.txt'), encoding='utf-8').read() == 'eggs & milk', 'what it holds is what was typed')
        expect(sent_count('write') > writes and sent_count('pass') - passes >= sent_count('write') - writes,
               'from v1.1.5 each write Notes asks for is sent with a pass the page took for it, as an upload is: ' + json.dumps([sent_count('write') - writes, sent_count('pass') - passes]))
        shot(page, '91-notes-kept')

        step['name'] = 'apps-reload'
        page.reload()
        page.wait_for_load_state('load')
        page.wait_for_function("document.title === 'Notes - HRCloud3'", timeout=30000)
        frame = notes_frame()
        expect(frame is not None and frame_holds(frame, "() => document.getElementById('notesBody').value === 'eggs & milk' && document.getElementById('notesTitle').value === 'Shopping'"),
               'a reload draws the app page again, with Notes, which reads the note back')
        if frame is None:
            return

        step['name'] = 'apps-rename'
        frame.fill('#notesTitle', 'Groceries')
        frame.press('#notesTitle', 'Tab')
        expect(frame_holds(frame, "() => [...document.querySelectorAll('.notes-item-title')].map(e => e.textContent).join('|') === 'Groceries'"), 'a new title renames the note')
        frame.fill('#notesBody', 'eggs & milk & bread')
        expect(frame_holds(frame, "() => document.getElementById('notesStatus').textContent === 'Saved.'"), 'what is typed after is kept under the new name')
        kept, names, plain = notes_kept()
        expect(sorted(kept) == ['Groceries.txt'], 'Apps/Notes holds Groceries.txt, & no Shopping.txt: ' + json.dumps(sorted(kept)))
        if LEVEL == 'none':
            expect(open(os.path.join(drive_space(), 'Files', 'Apps', 'Notes', 'Groceries.txt'), encoding='utf-8').read() == 'eggs & milk & bread', 'what it holds is what was typed last')

        step['name'] = 'apps-asks'
        refused = frame.evaluate(APPS_ASKS)
        expect(refused == {'900': 'folder-invalid', '901': 'name-invalid', '902': 'invalid', '903': 'missing'},
               'the page holds Notes to its own folder: a folder above it, a name that climbs & an operation that is not one are refused, '
               "& Apps names a folder inside Notes's own: " + json.dumps(refused))
        fetched = frame.evaluate("() => fetch('?App=Notes&AppFile=app.json').then(() => 'fetched', () => 'refused')")
        expect(fetched == 'refused', 'Notes cannot connect to anything, even this site: ' + fetched)
        replies = frame.evaluate(APPS_HELLO)
        hello = replies.get('910', {}) if isinstance(replies, dict) else {}
        noted = replies.get('911', {}) if isinstance(replies, dict) else {}
        expect(hello.get('Outcome') == 'hello' and hello.get('Storage') is True and hello.get('Library') == 'Drive' and hello.get('Folder') == 'Apps/Notes'
               and hello.get('StorageProblem') == '' and noted.get('Outcome') == 'noted' and noted.get('Unsaved') is False and page.evaluate('HRC3Apps.unsaved') is False,
               'hello names the library & the folder Notes keeps notes in, & no problem, & unsaved that is neither true nor false is taken as false: '
               + json.dumps([{key: hello.get(key) for key in ('Outcome', 'Storage', 'Library', 'Folder', 'StorageProblem')}, noted]))

        step['name'] = 'apps-direct'
        prober = context.new_page()
        direct = prober.goto(BASE + 'cloudCore.php?App=Notes&AppFile=notes.html')
        expect(direct is not None and direct.status == 403, "Notes's page opened in a tab of its own is refused, 403")
        script = prober.goto(BASE + 'cloudCore.php?App=Notes&AppFile=notes.js')
        policy = script.headers.get('content-security-policy', '') if script is not None else ''
        expect(script is not None and script.status == 200 and script.headers.get('content-type', '').startswith('text/javascript') and 'sandbox' in policy
               and script.headers.get('x-content-type-options', '') == 'nosniff', "Notes's script opened in a tab of its own is sent as a script, in a sandbox: " + policy)
        missing = prober.goto(BASE + 'cloudCore.php?App=Notes&AppFile=../app.json')
        hidden = prober.goto(BASE + 'cloudCore.php?App=Other&AppFile=notes.js')
        expect(missing is not None and missing.status == 404 and hidden is not None and hidden.status == 404, 'a path that climbs, & an app nothing accepts, are 404')
        prober.close()
        page.bring_to_front()

        step['name'] = 'apps-delete'
        trash = os.path.join(drive_space(), 'Trash')
        in_trash = len(os.listdir(trash)) if os.path.isdir(trash) else 0
        frame.click('#notesDelete')
        expect(frame_holds(frame, "() => !document.getElementById('notesConfirm').hidden && document.activeElement === document.getElementById('notesConfirmNo')"),
               'Delete asks first, in the page, with Keep it chosen')
        frame.click('#notesConfirmYes')
        expect(frame_holds(frame, "() => document.getElementById('notesStatus').textContent === 'Moved to the trash.' && document.querySelectorAll('.notes-item').length === 0"),
               'Move to trash deletes it, & Notes says so')
        kept, names, plain = notes_kept()
        expect(kept == {} and os.path.isdir(trash) and len(os.listdir(trash)) == in_trash + 1, 'the note went to the trash, as one the Files page deletes does')
        shot(page, '92-notes-deleted')

        step['name'] = 'apps-escape'
        frame.evaluate("() => { location.href = 'http://elsewhere.invalid/'; }")
        page.wait_for_timeout(1500)
        escaped = [entry for entry in requests if 'elsewhere.invalid' in str(entry[2])]
        expect(escaped == [] and not [entry for entry in problems if entry[0] == 'foreign-request' and 'elsewhere.invalid' in entry[2]],
               'Notes cannot send its frame to another site, because the app page keeps its frames on this site')
        # / What the browser says of what a policy refused is what these steps expect, & is not a problem.
        problems[:] = [entry for entry in problems if not (entry[1] in ('apps-asks', 'apps-escape') and entry[0] in ('console-error', 'requestfailed')
                       and ('Content Security Policy' in entry[2] or 'elsewhere.invalid' in entry[2] or 'net::ERR_BLOCKED' in entry[2]))]
        expect(frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false'), 'nothing Notes holds is unkept when the page is left')
        go_to('apps', 'Apps - HRCloud3')

    # / From v1.1.6 the frame of the app page that holds the app whose page is named, once it is loaded in it, or None.
    def app_frame(entry):
        for attempt in range(150):
            for frame in page.frames:
                if frame.parent_frame is not None and ('AppFile=' + entry) in frame.url:
                    return frame
            page.wait_for_timeout(100)
        return None

    # / The button that is a file's name in the Files page.
    def name_button(name):
        return page.locator('#hrc3FilesBody .hrc3-link-button', has_text=re.compile('^' + re.escape(name) + '$')).first

    # / From v1.1.6 a file of a kind an app opens is opened with it from the Files page, by a form, & the app page frames the app below a bar
    # / that names the file & goes back to its folder. Images shows a picture & Music plays a sound, each the one file the page read for it.
    def open_steps():
        step['name'] = 'open-images'
        go_to('files', 'Files - HRCloud3')
        wait_listed()
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'Day <1>.png', 'mimeType': 'image/png', 'buffer': TINY_PNG}, {'name': 'tone.wav', 'mimeType': 'audio/wav', 'buffer': TINY_WAV}])
        expect(files_status('2 files were uploaded.'), 'a picture & a sound are uploaded')
        named = name_button('Day <1>.png')
        expect(named.get_attribute('aria-label') == 'Open Day <1>.png with Images' and name_button('tone.wav').get_attribute('aria-label') == 'Open tone.wav with Music'
               and page.evaluate("[...document.querySelectorAll('#hrc3FilesBody .hrc3-entry-file')].filter((b) => b.textContent.trim().endsWith('.txt')).every((b) => !b.hasAttribute('aria-label'))"),
               "a picture's name says it opens it with Images, a sound's with Music, & a text file's says nothing, because it downloads: " + str(named.get_attribute('aria-label')))
        with page.expect_navigation():
            named.click()
        page.wait_for_load_state('load')
        expect(page.title() == 'Images - HRCloud3' and 'Day' not in page.url and '.png' not in page.url and page.eval_on_selector(".hrc3-nav [aria-current='page']", 'e => e.textContent.trim()') == 'Apps',
               'its name opens the app page with Images, titled for Images, & no address names the file: ' + page.title() + ' ' + page.url)
        expect(page.eval_on_selector('#hrc3AppFile', 'e => e.textContent') == 'File opened: Day <1>.png' and page.locator('.hrc3-app-file i').count() == 0,
               'the bar names the file, as text')
        frame = app_frame('images.html')
        expect(frame is not None and frame_holds(frame, "() => { const p = document.getElementById('imagesPicture'); return !p.hidden && p.complete && p.naturalWidth === 3 && p.naturalHeight === 2; }"),
               'Images shows the picture the page read for it')
        if frame is None:
            return
        expect(frame_holds(frame, "() => document.getElementById('imagesName').textContent === 'Day <1>.png' && document.getElementById('imagesFacts').textContent.indexOf('3 \u00d7 2') === 0 "
               "&& document.getElementById('imagesZoom').textContent === '100%'"), 'Images names the picture, says how large it is, & shows it at its own size, because it fits')
        frame.click('#imagesZoomIn')
        zoomed = frame.evaluate("document.getElementById('imagesZoom').textContent")
        frame.click('#imagesFit')
        expect(zoomed == '125%' and frame_holds(frame, "() => document.getElementById('imagesZoom').textContent === '100%'"), 'it zooms in, & fits again: ' + str(zoomed))
        replies = frame.evaluate(OPEN_ASKS)
        hello, opened, named_open = replies.get('920', {}), replies.get('921', {}), replies.get('922', {})
        expect(hello.get('Opened') == {'Name': 'Day <1>.png', 'Kind': 'png'} and hello.get('Storage') is False and hello.get('StorageProblem') == 'not-permitted'
               and opened.get('Outcome') == 'opened' and opened.get('Bytes') == len(TINY_PNG) and opened.get('Size') == len(TINY_PNG) and opened.get('Kind') == 'png'
               and named_open.get('Outcome') == 'opened' and named_open.get('Name') == 'Day <1>.png' and named_open.get('Bytes') == len(TINY_PNG)
               and replies.get('923', {}).get('Outcome') == 'not-permitted' and replies.get('924', {}).get('Outcome') == 'not-permitted',
               'hello names the file Images was opened with, open reads it & only it, whatever the app names, & an app that did not ask for storage reads nothing else: '
               + json.dumps({key: {field: value.get(field) for field in ('Outcome', 'Opened', 'Name', 'Bytes', 'StorageProblem')} for key, value in replies.items()}))
        shot(page, '93-images')
        with page.expect_navigation():
            page.click(".hrc3-app-bar [data-hrc3-go='files']")
        page.wait_for_load_state('load')
        page.wait_for_function("document.title === 'Files - HRCloud3'", timeout=20000)
        expect(frame_holds(page.main_frame, "() => [...document.querySelectorAll('#hrc3FilesBody .hrc3-link-button')].some((b) => b.textContent.trim() === 'Day <1>.png')")
               and page.evaluate('window.location.hash') == '#Drive', 'the bar goes back to the folder the picture is in')

        step['name'] = 'open-music'
        with page.expect_navigation():
            name_button('tone.wav').click()
        page.wait_for_load_state('load')
        expect(page.title() == 'Music - HRCloud3' and page.eval_on_selector('#hrc3AppFile', 'e => e.textContent') == 'File opened: tone.wav', 'a sound opens with Music: ' + page.title())
        frame = app_frame('music.html')
        expect(frame is not None and frame_holds(frame, "() => { const a = document.getElementById('musicAudio'); return a.duration > 0.9 && a.duration < 1.1 && !document.getElementById('musicPlay').disabled; }"),
               'Music reads the sound, knows how long it is, & may play it')
        if frame is None:
            return
        expect(frame_holds(frame, "() => document.getElementById('musicTitle').textContent === 'tone' && document.getElementById('musicFacts').textContent.indexOf('WAV') === 0"),
               'Music names it, & says what kind it is')
        frame.evaluate("() => { const a = document.getElementById('musicAudio'); if (!a.paused) a.pause(); }")
        frame.click('#musicPlay')
        expect(frame_holds(frame, "() => !document.getElementById('musicAudio').paused || document.getElementById('musicAudio').ended"), 'Play plays it')
        shot(page, '94-music')

        # / The bar is held to the folder the file is in, two below the top, because a file at the top of Drive is
        # / where Files opens by itself.
        step['name'] = 'open-folder'
        go_to('files', 'Files - HRCloud3')
        wait_listed()
        for made_in, folder_name in (('', 'Trips'), ('Trips', '2026 & on')):
            page.click('#hrc3FilesNewFolder')
            confirm_dialog(value=folder_name)
            page.wait_for_function("(n) => [...document.querySelectorAll('#hrc3FilesBody button.hrc3-entry-folder')].some((b) => b.textContent.trim() === n)", arg=folder_name, timeout=20000)
            page.locator('#hrc3FilesBody button.hrc3-entry-folder', has_text=re.compile('^' + re.escape(folder_name) + '$')).click()
            page.wait_for_function("(n) => document.querySelector('#hrc3FilesTrail li:last-child').textContent.trim() === n && document.querySelectorAll('#hrc3FilesBody tr').length === 0", arg=folder_name, timeout=20000)
        page.set_input_files('#hrc3FilesUpload', files=[{'name': 'pier.png', 'mimeType': 'image/png', 'buffer': TINY_PNG}])
        expect(files_status('1 file was uploaded.') and names_once(['pier.png']) == ['pier.png'], 'a picture is uploaded two folders below the top')
        with page.expect_navigation():
            name_button('pier.png').click()
        page.wait_for_load_state('load')
        frame = app_frame('images.html')
        expect(frame is not None and frame_holds(frame, "() => { const p = document.getElementById('imagesPicture'); return !p.hidden && p.complete && p.naturalWidth === 3; }"), 'Images opens it')
        with page.expect_navigation():
            page.click(".hrc3-app-bar [data-hrc3-go='files']")
        page.wait_for_load_state('load')
        page.wait_for_function("document.title === 'Files - HRCloud3'", timeout=20000)
        expect(names_once(['pier.png']) == ['pier.png'] and page.eval_on_selector_all('#hrc3FilesTrail li', 'items => items.map(i => i.textContent.trim())') == ['Drive', 'Trips', '2026 & on'],
               "the bar goes back to the picture's own folder, & not to the top: " + json.dumps(page.eval_on_selector_all('#hrc3FilesTrail li', 'items => items.map(i => i.textContent.trim())')))

        step['name'] = 'open-launcher'
        go_to('apps', 'Apps - HRCloud3')
        with page.expect_navigation():
            page.click("#hrc3Launcher [data-hrc3-app='Images']")
        page.wait_for_load_state('load')
        frame = app_frame('images.html')
        expect(page.locator('.hrc3-app-bar').count() == 0 and frame is not None
               and frame_holds(frame, "() => !document.getElementById('imagesBlocked').hidden && document.getElementById('imagesBlockedText').textContent === 'Images shows a picture you keep.'"),
               'Images opened from the App Launcher has no bar, & says how to open a picture')
        go_to('apps', 'Apps - HRCloud3')

    # / From v1.1.6 a note changed somewhere else since Notes read it is never written over unseen. The page writes the note as another
    # / place would, & Notes asks which to keep, & does what its user chooses.
    def notes_changed_steps():
        step['name'] = 'notes-changed'
        with page.expect_navigation():
            page.click("#hrc3Launcher [data-hrc3-app='Notes']")
        page.wait_for_load_state('load')
        frame = notes_frame()
        if frame is None:
            expect(False, 'Notes is framed')
            return
        frame.click('#notesNew')
        expect(frame_holds(frame, "() => document.getElementById('notesTitle').value.indexOf('Untitled') === 0"), 'a new note is made')
        frame.fill('#notesTitle', 'Plans')
        frame.press('#notesTitle', 'Tab')
        frame.fill('#notesBody', 'one')
        expect(frame_holds(frame, "() => document.getElementById('notesStatus').textContent === 'Saved.'"), 'Plans is kept')
        expect(page.evaluate(WRITE_ELSEWHERE, ['Plans.txt', 'two']) == 'written', 'Plans is written somewhere else')
        frame.fill('#notesBody', 'one, then three')
        expect(frame_holds(frame, "() => !document.getElementById('notesConflict').hidden && document.getElementById('notesStatus').textContent.indexOf('This note was changed somewhere else') === 0"),
               'what is typed after is not written over it, & Notes asks which to keep')
        expect(frame_holds(page.main_frame, '() => HRC3Apps.unsaved === true') and sent_count('write') > 0, 'while it asks, the page knows what was typed is not kept')
        shot(page, '95-notes-changed')
        frame.click('#notesShowTheirs')
        expect(frame_holds(frame, "() => document.getElementById('notesBody').value === 'two' && document.getElementById('notesConflict').hidden "
               "&& [...document.querySelectorAll('.notes-item-title')].map(e => e.textContent).indexOf('Plans (mine)') >= 0"),
               'Show theirs shows what was written somewhere else, & keeps what was typed as a new note, Plans (mine)')
        kept, names, plain = notes_kept()
        expect(sorted(kept) == ['Plans (mine).txt', 'Plans.txt'], 'both notes are kept: ' + json.dumps(sorted(kept)))
        if LEVEL == 'none':
            expect(open(os.path.join(drive_space(), 'Files', 'Apps', 'Notes', 'Plans.txt'), encoding='utf-8').read() == 'two'
                   and open(os.path.join(drive_space(), 'Files', 'Apps', 'Notes', 'Plans (mine).txt'), encoding='utf-8').read() == 'one, then three',
                   'Plans holds what was written somewhere else, & Plans (mine) what was typed here')
        expect(page.evaluate(WRITE_ELSEWHERE, ['Plans.txt', 'four']) == 'written', 'Plans is written somewhere else again')
        frame.fill('#notesBody', 'two, then five')
        expect(frame_holds(frame, "() => !document.getElementById('notesConflict').hidden"), 'Notes asks again')
        frame.click('#notesKeepMine')
        expect(frame_holds(frame, "() => document.getElementById('notesConflict').hidden && document.getElementById('notesStatus').textContent === 'Saved.'"),
               'Keep mine writes what was typed over what was written somewhere else')
        if LEVEL == 'none':
            expect(open(os.path.join(drive_space(), 'Files', 'Apps', 'Notes', 'Plans.txt'), encoding='utf-8').read() == 'two, then five', 'Plans holds what was typed')
        expect(frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false'), 'nothing Notes holds is unkept')
        for unseen_step in (notes_new_changed, notes_gone_changed, notes_theirs_typing, notes_new_typing):
            try:
                unseen_step(notes_anew())
            except Exception as thrown:
                problems.append(('exception', step['name'], str(thrown).splitlines()[0]))
            finally:
                held_back['storage'] = 0.0
        shot(page, '95-notes-unseen')
        page.evaluate('() => { HRC3Apps.unsaved = false; }')
        go_to('apps', 'Apps - HRCloud3')

    # / From v1.1.6 Notes opened anew from the App Launcher, whatever a step before left in it, with a note of its own to begin with, which
    # / holds one, kept. Each of the four steps below begins so, & one that fails does not keep the next from being tried.
    def notes_anew():
        page.evaluate('() => { if (window.HRC3Apps) HRC3Apps.unsaved = false; }')
        go_to('apps', 'Apps - HRCloud3')
        with page.expect_navigation():
            page.click("#hrc3Launcher [data-hrc3-app='Notes']")
        page.wait_for_load_state('load')
        frame = notes_frame()
        frame.wait_for_function("() => !document.getElementById('notes').hidden && !document.getElementById('notesBody').disabled", timeout=20000)
        return frame

    # / A new note, by the name of its file.
    def new_note(frame):
        frame.click('#notesNew')
        frame.wait_for_function("() => document.getElementById('notesTitle').value.indexOf('Untitled') === 0 && document.getElementById('notesBody').value === '' && document.activeElement === document.getElementById('notesTitle')", timeout=20000)
        return frame.eval_on_selector('#notesTitle', 'e => e.value') + '.txt'

    # / From v1.1.6 what a note holds is read through the page, as somewhere else would read it, so each step is held at every level.
    def note_text(name):
        return page.evaluate('''(name) => new Promise((resolve) => {
          HRC3Apps.send([['StorageAction', 'download'], ['StorageLibrary', 'Drive'], ['StorageFolder', 'Apps/Notes'], ['StorageName', name]], null, true,
            (reply, bytes) => resolve(bytes ? new TextDecoder().decode(bytes) : '<' + (reply ? reply.Outcome : 'no-answer') + '>')); })''', name)

    # / A note comes to hold some text, within twenty seconds. Notes says Saved. of the save before as well, so what it says is not waited for.
    def note_holds(name, wanted):
        for attempt in range(100):
            if note_text(name) == wanted:
                return True
            page.wait_for_timeout(200)
        return False

    # / Notes asks which to keep, & what somewhere else wrote is there still.
    def asks_which(frame, name, theirs, said):
        asked = frame_holds(frame, "() => !document.getElementById('notesConflict').hidden")
        held = note_text(name)
        expect(asked and held == theirs, said + ': ' + json.dumps([asked, held]))
        return asked

    # / Types where the note's text is, as a user would, & hands back what it holds after. A box that takes nothing keeps what it held.
    def type_late(frame, typed):
        frame.evaluate("() => document.getElementById('notesBody').focus()")
        page.keyboard.type(typed)
        page.wait_for_timeout(200)
        return frame.eval_on_selector('#notesBody', 'e => e.value')

    # / A note made here is changed somewhere else before anything is typed in it. Until then Notes had no version of it to name.
    def notes_new_changed(frame):
        step['name'] = 'notes-new-changed'
        made = new_note(frame)
        expect(page.evaluate(WRITE_ELSEWHERE, [made, 'theirs']) == 'written', 'a new note is written somewhere else before anything is typed in it here')
        frame.fill('#notesBody', 'mine')
        if asks_which(frame, made, 'theirs', 'what is typed in it here is not written over that, & Notes asks which to keep'):
            frame.click('#notesKeepMine')
            expect(note_holds(made, 'mine') and frame_holds(frame, "() => document.getElementById('notesConflict').hidden && document.getElementById('notesStatus').textContent === 'Saved.'"),
                   'Keep mine writes it over then, because its user chose to')

    # / A note deleted somewhere else is kept again as a new file, & that one is changed somewhere else before it is written here again.
    def notes_gone_changed(frame):
        step['name'] = 'notes-gone-changed'
        made = new_note(frame)
        frame.fill('#notesBody', 'one')
        expect(note_holds(made, 'one') and page.evaluate(DELETE_ELSEWHERE, made) == 'trashed', 'a note is kept, & deleted somewhere else')
        frame.fill('#notesBody', 'one, kept again')
        expect(note_holds(made, 'one, kept again') and frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false'), 'what is typed is kept again, as a new file')
        expect(page.evaluate(WRITE_ELSEWHERE, [made, 'theirs']) == 'written', 'the new file is written somewhere else')
        frame.fill('#notesBody', 'mine')
        asks_which(frame, made, 'theirs', 'what is typed after is not written over that either, & Notes asks which to keep')

    # / Show theirs, with the server slow to answer, & something typed meanwhile. What the box was last seen to hold as Notes waited is what
    # / the new note must hold, whether the box took what was typed or not.
    def notes_theirs_typing(frame):
        step['name'] = 'notes-theirs-typing'
        made = new_note(frame)
        frame.fill('#notesBody', 'one')
        expect(note_holds(made, 'one') and page.evaluate(WRITE_ELSEWHERE, [made, 'theirs']) == 'written', 'a note is kept, & written somewhere else')
        frame.fill('#notesBody', 'mine')
        asks_which(frame, made, 'theirs', 'Notes asks which to keep')
        held_back['storage'] = 1.5
        frame.click('#notesShowTheirs')
        page.wait_for_timeout(300)
        last_seen = type_late(frame, ' & more')
        told = page.evaluate('HRC3Apps.unsaved')
        shown_theirs = frame_holds(frame, "() => document.getElementById('notesBody').value === 'theirs' && document.getElementById('notesConflict').hidden && !document.getElementById('notesBody').disabled")
        held_back['storage'] = 0.0
        copy = made[:-4] + ' (mine).txt'
        expect(last_seen.startswith('mine') and shown_theirs and note_text(copy) == last_seen and note_text(made) == 'theirs',
               'what is typed after Show theirs is pressed is in the new note, or was never taken, & what was written somewhere else is as it was: ' + json.dumps([last_seen, note_text(copy)]))
        expect(told is True and frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false'), 'while the server is asked the page would ask before it is left, & not after')

    # / New note, with the server slow to answer, & something typed meanwhile in the note that is open.
    def notes_new_typing(frame):
        step['name'] = 'notes-new-typing'
        made = new_note(frame)
        frame.fill('#notesBody', 'one')
        expect(note_holds(made, 'one') and frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false'), 'a note is kept')
        listed = frame.eval_on_selector_all('#notesList li', 'items => items.length')
        held_back['storage'] = 1.5
        frame.click('#notesNew')
        page.wait_for_timeout(300)
        last_seen = type_late(frame, ' & typed late')
        made_new = frame_holds(frame, "(old) => { const t = document.getElementById('notesTitle'); return t.value.indexOf('Untitled') === 0 && t.value + '.txt' !== old && document.getElementById('notesBody').value === '' && document.activeElement === t; }", made)
        held_back['storage'] = 0.0
        expect(made_new and note_holds(made, last_seen), 'what is typed in a note while the next is being made is kept in it, or was never taken, & the new note is ready to be named: '
               + json.dumps([made_new, last_seen, note_text(made)]))
        expect(frame_holds(page.main_frame, '() => HRC3Apps.unsaved === false'), 'nothing Notes holds is unkept after it')
        # / New note keeps the keyboard until the new one is there, so each space typed meanwhile presses it again. Another it made would be
        # / listed by now.
        page.wait_for_timeout(2000)
        now_listed = frame.eval_on_selector_all('#notesList li', 'items => items.length')
        expect(now_listed == listed + 1, '& the spaces typed meanwhile, each of which presses New note again, made no other: ' + json.dumps([listed, now_listed]))

    # / From v1.1.5 an upload too slow to arrive before the page has traded its key twice. The browser's own network conditions hold it to
    # / 40 kilobytes a second, which slow the body & not the request's first line, for as many seconds as two trades & four more. It is
    # / sent with a pass the page took for it, & kept as Drive keeps any upload, sealed with her key at the user level, because the pass
    # / keeps her keys. Each moment is when the stand-in answered a request, so the trades counted are those answered while it arrived.
    def slow_upload_steps():
        step['name'] = 'files-slow-upload'
        go_to('files', 'Files - HRCloud3')
        wait_listed()
        page.wait_for_function('HRC3SignIn.waiting === null', timeout=30000)
        interval = int(page.evaluate('HRC3SignIn.interval'))
        slow_size = 40 * 1024 * (interval * 2 + 4)
        slow_bytes = (b'An upload sent slowly. ' * (slow_size // 23 + 1))[:slow_size]
        cdp = context.new_cdp_session(page)
        cdp.send('Network.enable')
        cdp.send('Network.emulateNetworkConditions', {'offline': False, 'latency': 0, 'downloadThroughput': -1, 'uploadThroughput': 40 * 1024})
        began = time.time()
        # / The wait ends once the page says what became of the upload, or is signed out, so a fault that ends the sign in is seen at once.
        settled = False
        try:
            page.set_input_files('#hrc3FilesUpload', files=[{'name': 'slow.bin', 'mimeType': 'application/octet-stream', 'buffer': slow_bytes}])
            page.wait_for_function("() => { const e = document.getElementById('hrc3FilesStatus'); const t = e ? e.textContent.trim() : ''; return HRC3SignIn.signedIn === false || (!!e && !e.hidden && t !== '' && t.indexOf('Uploading') !== 0); }",
                                   timeout=1000 * (interval * 2 + 4) * 6)
            settled = True
        except Exception:
            settled = False
        finally:
            cdp.send('Network.emulateNetworkConditions', {'offline': False, 'latency': 0, 'downloadThroughput': -1, 'uploadThroughput': -1})
            cdp.detach()
        said = str(settle("(() => { const e = document.getElementById('hrc3FilesStatus'); return e ? e.textContent.trim() : ''; })()", ''))
        passes_given = [moment for moment in moments if moment[0] >= began and moment[1] == 'pass']
        uploads_answered = [moment for moment in moments if moment[0] >= began and moment[2] == 'upload']
        pass_answered = passes_given[0][0] if passes_given else began
        upload_answered = uploads_answered[0][0] if uploads_answered else time.time()
        trades_during = [moment for moment in moments if moment[1] == 'exchange' and pass_answered < moment[0] < upload_answered]
        expect(len(passes_given) == 1 and len(uploads_answered) == 1 and passes_given[0][3] == 200 and pass_answered < upload_answered,
               'the upload asks for a pass, & is sent once it is given: ' + json.dumps([len(passes_given), len(uploads_answered)]))
        expect(upload_answered - pass_answered >= interval * 2 and len(trades_during) >= 2,
               'it took long enough for the page to trade its key twice while it was sent: %.1f seconds, %d trade(s)' % (upload_answered - pass_answered, len(trades_during)))
        expect(settled and said == '1 file was uploaded.' and uploads_answered != [] and uploads_answered[0][3] == 200
               and settle("!!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true", False) is True,
               'it was signed in by its pass & kept, & the page stays signed in: ' + json.dumps([said, settled, uploads_answered[0][3] if uploads_answered else 0]))
        listed = False
        try:
            page.wait_for_function("() => Array.from(document.querySelectorAll('#hrc3FilesBody tr td:nth-child(2)')).some(c => (c.querySelector('.hrc3-link-button') || c).textContent.trim() === 'slow.bin')", timeout=20000)
            listed = True
        except Exception:
            listed = False
        names, plain, opened = shown(os.path.join(drive_space(), 'Files'), state['password'])
        kept = names.get('slow.bin', {})
        on_disk = os.path.join(drive_space(), 'Files', kept.get('Disk', 'slow.bin'))
        expect(listed and kept != {} and ((LEVEL == 'none' and kept.get('FileKey') == '' and open(on_disk, 'rb').read() == slow_bytes)
               or (LEVEL == 'user' and kept.get('FileKey') in drive_namers() and kept.get('NameKey') in drive_namers())),
               "it is listed, & kept in Drive as Drive keeps every file, sealed with her key at the user level: " + json.dumps([kept.get('FileKey', ''), LEVEL]))
        shot(page, '95-files-slow-upload')

    # / From v1.1.5 a trade whose answer is lost, as HRConvert2 v4.4.7's own browser check loses one, by a route of the page's own that sends
    # / each trade on to the stand-in itself & hands the page what it was answered. Once armed it loses the answer to the first trade sent:
    # / the server answers it, & the page is handed a network error in its place, or, with hold, nothing until the step has taken the page
    # / away. lost is the key & the number the lost trade sent, lost_key the key its answer carried, & answers each trade sent after it,
    # / with its key & number, its outcome & its key. Until v1.1.5 the page's next trade presented the key that trade had spent, which ended
    # / the sign in with the warning that somebody else may have held a copy of the key.
    def lose_a_trade(hold):
        record = {'armed': False, 'lost': None, 'lost_key': '', 'answers': [], 'held': None}
        def route_trade(route):
            request = route.request
            fields = urllib.parse.parse_qs(request.post_data or '', keep_blank_values=True) if 'x-www-form-urlencoded' in (request.headers.get('content-type') or '') else {}
            if fields.get('SignInAction', [''])[0] != 'exchange':
                route.fallback()
                return
            sent_pair = (fields.get('SignInKey', [''])[0], fields.get('SignInNonce', [''])[0])
            response = route.fetch()
            reply = sign_in_reply(response.text())
            if record['armed'] and record['lost'] is None:
                record['lost'], record['lost_key'] = sent_pair, str(reply.get('Key', ''))
                if hold:
                    record['held'] = route
                else:
                    route.abort('failed')
                return
            record['answers'].append((sent_pair, str(reply.get('Outcome', '')), str(reply.get('Key', ''))))
            route.fulfill(response=response)
        page.route('**/cloudCore.php*', route_trade)
        return record, route_trade

    def trade_lost_steps():
        step['name'] = 'trade-lost'
        go_to('home', 'Home - HRCloud3')
        page.wait_for_function('HRC3SignIn.waiting === null', timeout=30000)
        expect('SignInNonce' in sent.get('exchange', []), 'each trade is sent with a number of its own: ' + json.dumps(sent.get('exchange', [])))
        interval = int(page.evaluate('HRC3SignIn.interval'))
        record, route_trade = lose_a_trade(False)
        try:
            record['armed'] = True
            traded = settle('new Promise(function (resolve) { HRC3SignIn.exchange(function (done) { resolve(done); }); })')
            name_after_loss = str(settle('window.name', ''))
            held_after_loss = settle('[HRC3SignIn.key, HRC3SignIn.pending]', ['', ''])
            lost_key, lost_nonce = record['lost'] if record['lost'] else ('', '')
            expect(traded is False and record['lost_key'] != '' and re.fullmatch(r'[a-f0-9]{32}', lost_nonce) is not None and name_after_loss == 'HRC3-SIGNIN:' + lost_key + ':T' + lost_nonce
                   and held_after_loss == [lost_key, lost_nonce], 'a trade whose answer is lost leaves the page holding the key & the number it sent, beside each other in the tab')
            again = settle('new Promise(function (resolve) { HRC3SignIn.exchange(function (done) { resolve(done); }); })')
            first_after = record['answers'][0] if record['answers'] else (('', ''), '', '')
            expect(record['lost'] is not None and first_after[0] == (lost_key, lost_nonce), 'the trade is asked again with the same key & the same number')
            expect(again is True and first_after[1] == 'exchanged' and first_after[2] == record['lost_key'] != '', '& is answered with the key the lost answer carried')
            traded_on = False
            try:
                page.wait_for_function('(k) => !!HRC3SignIn.key && HRC3SignIn.key !== k', arg=record['lost_key'], timeout=interval * 3000)
                traded_on = True
            except Exception:
                traded_on = False
            expect(traded_on and settle("!!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true", False) is True
                   and all(answer[1] == 'exchanged' for answer in record['answers']), 'the page keeps that key, trades on from it & stays signed in: '
                   + json.dumps([answer[1] for answer in record['answers']]))
        finally:
            # / From v1.1.6 a trade the route is still handing back is let finish first, because taking its route away ends the step.
            page.unroute_all(behavior='wait')

        step['name'] = 'trade-lost-left'
        # / A page a fault signed out is signed in again first, so this step is held to its own checks alone.
        if settle("!!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true", False) is not True:
            page.goto(BASE + 'cloudCore.php')
            page.wait_for_load_state('load')
            sign_in_with(state['password'], 'Home - HRCloud3')
        page.wait_for_function('HRC3SignIn.waiting === null', timeout=30000)
        record, route_trade = lose_a_trade(True)
        try:
            record['armed'] = True
            settle('HRC3SignIn.exchange(null)')
            for _ in range(40):
                if record['held'] is not None:
                    break
                page.wait_for_timeout(250)
            name_while_held = str(settle('window.name', ''))
            lost_key, lost_nonce = record['lost'] if record['lost'] else ('', '')
            expect(record['held'] is not None and lost_nonce != '' and name_while_held == 'HRC3-SIGNIN:' + lost_key + ':T' + lost_nonce,
                   'a page left while its trade is under way leaves the key & the number in the tab')
            try:
                page.goto(BASE + 'cloudCore.php')
            except Exception:
                pass
            try:
                record['held'].abort('failed')
            except Exception:
                pass
            came_back = False
            for _ in range(60):
                page.wait_for_timeout(250)
                if settle("!!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true", False) is True:
                    came_back = True
                    break
            first_after = record['answers'][0] if record['answers'] else (('', ''), '', '')
            expect(record['lost'] is not None and first_after[0] == (lost_key, lost_nonce) and first_after[1] == 'exchanged' and first_after[2] == record['lost_key'] != '',
                   'the page it went to asks again with them, & is answered with the key the lost answer carried')
            expect(came_back and all(answer[1] == 'exchanged' for answer in record['answers']), '& it comes back signed in, & nothing ended the sign in: '
                   + json.dumps([answer[1] for answer in record['answers']]))
        finally:
            # / From v1.1.6 a trade the route is still handing back is let finish first, because taking its route away ends the step.
            page.unroute_all(behavior='wait')
        # / What the browser says of the trades these steps lost, & of the one a page left, is what they expect, & is not a problem.
        page.wait_for_timeout(500)
        problems[:] = [entry for entry in problems if not (entry[1] in ('trade-lost', 'trade-lost-left') and entry[0] in ('requestfailed', 'console-error')
                       and ('cloudCore.php' in entry[2] or 'net::ERR_' in entry[2]))]
        shot(page, '96-trade-lost')

    # / From v1.1.6 a page that is reloaded, & one left by an address, while the next page is slow to come, as NCR-0045 has it. The old page
    # / goes on running until the next arrives, & here it tries to trade its key a second after it is left, as its timer does. A trade begun then
    # / spends the key the next page finds in the tab, & the server ends the sign in as it does for a copied key. Then a page the browser said was
    # / being left, by an address that answers with nothing to show, is still there, & trades its key before its life is over.
    # / Each begins at Home, signed in again where a fault signed the page out, so each is held to its own checks alone.
    def home_signed_in():
        if settle("!!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true", False) is not True:
            page.goto(BASE + 'cloudCore.php')
            page.wait_for_load_state('load')
            sign_in_with(state['password'], 'Home - HRCloud3')
        else:
            go_to('home', 'Home - HRCloud3')
        page.wait_for_function('HRC3SignIn.waiting === null', timeout=30000)

    def trade_left_steps():
        for way in ('reload', 'address'):
            step['name'] = 'trade-left-' + way
            home_signed_in()
            # / The old page is marked, so nothing read from it as the next one takes its place is ever taken for the next one's.
            page.evaluate("() => { window.hrc3LeftPage = true; window.addEventListener('beforeunload', () => setTimeout(() => HRC3SignIn.exchange(null), 1000)); }")
            left_at = time.time()
            held_back['page'] = 8.0
            try:
                page.wait_for_timeout(50)
                if way == 'reload':
                    page.reload(wait_until='commit', timeout=60000)
                else:
                    page.goto(BASE + 'cloudCore.php', wait_until='commit', timeout=60000)
            finally:
                held_back['page'] = 0.0
            arrived_at = time.time()
            during = [moment for moment in moments if moment[1] == 'exchange' and left_at < moment[0] < arrived_at - 0.5]
            came_back = False
            for _ in range(80):
                page.wait_for_timeout(250)
                if settle("window.hrc3LeftPage !== true && !!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true && document.title === 'Home - HRCloud3'", False) is True:
                    came_back = True
                    break
            expect(arrived_at - left_at > 7 and came_back, 'a page left by ' + ('a reload' if way == 'reload' else 'an address') + ', whose next page is slow to come, comes back signed in, though the old page would trade meanwhile: '
                   + json.dumps([round(arrived_at - left_at, 1), came_back]))
            expect(during == [], '& the old page began no trade once it was left: ' + str(len(during)))

        step['name'] = 'trade-left-stayed'
        home_signed_in()
        life, interval = page.evaluate('[HRC3SignIn.life, HRC3SignIn.interval]')
        page.route('**/nothing-to-show', lambda route: route.fulfill(status=204))
        try:
            page.goto(BASE + 'nothing-to-show')
        except Exception:
            pass
        stayed_at = time.time()
        held = page.evaluate("() => new Promise((resolve) => HRC3SignIn.exchange((traded) => resolve(traded)))")
        traded_at = 0.0
        while traded_at == 0.0 and time.time() < stayed_at + life + 5:
            page.wait_for_timeout(500)
            later = [moment[0] for moment in moments if moment[1] == 'exchange' and moment[0] > stayed_at]
            traded_at = later[0] if later else 0.0
        page.wait_for_timeout(int((interval + 2) * 1000))
        later = [moment for moment in moments if moment[1] == 'exchange' and moment[0] > stayed_at]
        expect(held is False and 0 < traded_at - stayed_at < life, 'a page the browser said was being left, & which was not, holds its trades & then trades its key before its life is over: '
               + json.dumps([held, round(traded_at - stayed_at, 1), life]))
        expect(len(later) >= 2 and settle("!!document.getElementById('hrc3SignOut') && HRC3SignIn.signedIn === true", False) is True,
               '& goes on trading on its timer after, signed in: ' + str(len(later)))
        page.unroute_all(behavior='wait')
        problems[:] = [entry for entry in problems if not (entry[1].startswith('trade-left-') and entry[0] in ('requestfailed', 'console-error')
                       and ('cloudCore.php' in entry[2] or 'nothing-to-show' in entry[2] or 'net::ERR_' in entry[2]))]

    try:
        files_steps()
        if LEVEL in ('install', 'compress'):
            install_level_steps()
        if LEVEL == 'user':
            user_level_steps()
        if LEVEL == 'choice':
            choice_steps()
        organize_steps()
        hrai_steps()
        apps_steps()
        open_steps()
        notes_changed_steps()
        if LEVEL in ('none', 'user'):
            slow_upload_steps()
        if LEVEL == 'none':
            trade_lost_steps()
            trade_left_steps()
        if LEVEL == 'compress':
            compress_steps()
    except Exception as thrown:
        problems.append(('exception', step['name'], str(thrown).splitlines()[0] + ' | ' + ' / '.join(line.strip() for line in traceback.format_exc().splitlines()[-4:-1])))
        shot(page, '29-files-exception')
    try:
        if page.locator('#hrc3SignOut').count() == 1:
            agreement_steps()
    except Exception as thrown:
        problems.append(('exception', step['name'], str(thrown).splitlines()[0] + ' | ' + ' / '.join(line.strip() for line in traceback.format_exc().splitlines()[-4:-1])))
        shot(page, '79-agreement-exception')

    step['name'] = 'signout'
    # / From v1.1.4 signing out waits for a trade of the key under way, as a button that leaves the page does. The step holds the page as a
    # / trade does, once no trade is under way, presses Sign out, & lets the page go once it has seen that nothing was sent.
    try:
        page.evaluate("() => new Promise((resolve) => { const look = () => { if (HRC3SignIn.waiting === null) { HRC3SignIn.waiting = []; resolve(true); } else setTimeout(look, 20); }; look(); })")
        before = sent_count('signout')
        page.click('#hrc3SignOut', timeout=10000)
        page.wait_for_timeout(1500)
        expect(sent_count('signout') == before and page.locator('#hrc3SignOut').count() == 1 and page.evaluate("Array.isArray(HRC3SignIn.waiting) && HRC3SignIn.waiting.length === 1"),
               'signing out waits while a trade of its key is under way, & sends nothing')
        with page.expect_navigation():
            page.evaluate("(() => { const waiters = HRC3SignIn.waiting; HRC3SignIn.waiting = null; waiters.forEach((waiter) => waiter(false)); })()")
        page.wait_for_load_state('load')
        expect(page.title() == 'Sign in - HRCloud3' and page.evaluate('window.name') == '' and sent_count('signout') == before + 1,
               'signing out goes to the sign in page & forgets the key')
    except Exception as thrown:
        problems.append(('exception', step['name'], str(thrown).splitlines()[0]))

    # / From v1.1.2 the Admin page. dana, an administrator, signs in, finds Admin last in her taskbar, reads the page, & changes alice's
    # / account through the page's dialog: a wrong password, a disable, a cancel, an enable, a sign out everywhere & an Escape.
    def admin_rows():
        return page.eval_on_selector_all('#hrc3AdminAccountsTable tbody tr', "rows => rows.map(r => [r.getAttribute('data-hrc3-account'), r.getAttribute('data-hrc3-state'), "
            "r.querySelector('[data-hrc3-state-words]').textContent.trim(), Array.from(r.querySelectorAll('button[data-hrc3-change]')).filter(b => !b.hidden).map(b => b.textContent.trim())])")

    def admin_asks(change, password, cancel=False, username='alice'):
        page.click("tr[data-hrc3-account='%s'] button[data-hrc3-change='%s']" % (username, change))
        page.wait_for_function("document.getElementById('hrc3AdminDialog').open", timeout=10000)
        if cancel:
            return
        page.fill('#hrc3AdminPassword', password)
        page.click('#hrc3AdminDialogConfirm')


    def admin_steps():
        step['name'] = 'admin-signin'
        page.fill("[data-hrc3-page='signin'] input[name='SignInUsername']", 'dana')
        page.fill("[data-hrc3-page='signin'] input[name='SignInPassword']", ADMIN_PASSWORD)
        # / The agreement steps leave the documents required, so she agrees to them first, as alice did.
        page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
        page.wait_for_function("document.title === 'Home - HRCloud3' || (document.querySelector(\"[data-hrc3-page='signin'] [data-hrc3-agreement]\") && !document.querySelector(\"[data-hrc3-page='signin'] [data-hrc3-agreement]\").hidden)", timeout=20000)
        if page.title() != 'Home - HRCloud3':
            page.check("[data-hrc3-page='signin'] input[name='SignInAgreement']")
            with page.expect_navigation():
                page.click("[data-hrc3-page='signin'] form[data-hrc3-signin='signin'] > button[type='submit']")
        page.wait_for_load_state('load')
        expect(page.title() == 'Home - HRCloud3' and page.eval_on_selector_all('.hrc3-nav [data-hrc3-go]', 'b => b.map(x => x.textContent.trim())') == ['Home', 'Apps', 'Files', 'Settings', 'Admin'],
            'an administrator signs in, & her taskbar names Admin last')
        step['name'] = 'admin-page'
        with page.expect_navigation():
            page.click(".hrc3-nav [data-hrc3-go='admin']")
        page.wait_for_load_state('load')
        page.wait_for_timeout(300)
        expect(page.title() == 'Admin - HRCloud3' and page.eval_on_selector('h1', 'e => e.textContent.trim()') == 'Administration'
            and page.eval_on_selector(".hrc3-nav [aria-current='page']", 'e => e.textContent.trim()') == 'Admin', 'the Admin page is drawn, titled ' + page.title())
        rows = admin_rows()
        expect(rows == [['alice', 'active', 'Active', ['Disable', 'Sign out everywhere']], ['bob', 'unconfirmed', 'Not confirmed', ['Confirm', 'Disable']], ['dana', 'active', 'Active', []]],
            'each account is a row, & each offers what its state allows, bob, who registered & was never confirmed, too: ' + json.dumps(rows))
        expect(page.eval_on_selector("tr[data-hrc3-account='dana'] .hrc3-row-actions", 'e => e.textContent.trim()') == 'At the command line'
            and page.locator("tr[data-hrc3-account='dana'] .hrc3-badge").count() == 1, 'her own account is hers, an administrator\'s & changed at the command line')
        quota = page.eval_on_selector("[data-hrc3-bytes='1073741824']", 'e => e.textContent.trim()')
        moments = page.eval_on_selector_all('time[data-hrc3-moment]', 'l => l.map(x => x.textContent.trim())')
        expect(quota == '1 GB' and len(moments) == 2 and all('UTC' not in moment and re.search(r'[0-9]', moment) for moment in moments),
            'sizes & moments are written as the page\'s language writes them: ' + json.dumps([quota, moments]))
        expect(page.locator('#hrc3AdminDialog').count() == 1 and not page.evaluate("document.getElementById('hrc3AdminDialog').open"), 'the dialog is drawn closed')
        regionsSeen = "() => Array.from(document.querySelectorAll('.hrc3-admin [role=region]')).map((region) => [region.tabIndex, (document.getElementById(region.getAttribute('aria-labelledby') || '') || { textContent: '' }).textContent.trim(), region.scrollWidth <= region.clientWidth + 1, Array.from(region.querySelectorAll('thead th')).every((cell) => cell.getBoundingClientRect().width > 0)])"
        regions = page.evaluate(regionsSeen)
        expect(regions == [[0, 'Every account on this server', True, True], [0, 'Every library on this server', True, True]],
            'each table sits in a region a keyboard can reach, named by its caption, & on a wide screen fits it with every column shown: ' + json.dumps(regions))
        heights = page.eval_on_selector_all("tr[data-hrc3-account='alice'] [data-hrc3-change]:not([hidden])", 'l => l.map(x => Math.round(x.getBoundingClientRect().height))')
        expect(len(heights) == 2 and heights[0] == heights[1], "each of an account's actions is written on one line: " + json.dumps(heights))
        shot(page, '90-admin')
        page.set_viewport_size({'width': 390, 'height': 844})
        page.wait_for_timeout(300)
        expect(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'), 'on a narrow screen nothing of the Admin page runs off the side')
        regions = page.evaluate(regionsSeen)
        expect([region[3] for region in regions] == [True, True], 'on a narrow screen each table scrolls in its own region & hides none of its columns: ' + json.dumps(regions))
        heights = page.eval_on_selector_all("tr[data-hrc3-account='alice'] [data-hrc3-change]:not([hidden])", 'l => l.map(x => Math.round(x.getBoundingClientRect().height))')
        expect(len(heights) == 2 and heights[0] == heights[1], "on a narrow screen each of an account's actions is still written on one line: " + json.dumps(heights))
        shot(page, '90-admin-narrow')
        page.set_viewport_size({'width': 1200, 'height': 800})
        step['name'] = 'admin-wrong-password'
        admin_asks('disable', 'not-her-password')
        said = status_text(page, '#hrc3AdminDialogStatus')
        expect(said == 'That password is not right.' and page.evaluate("document.getElementById('hrc3AdminDialog').open") and page.input_value('#hrc3AdminPassword') == ''
            and page.evaluate("document.activeElement && document.activeElement.id") == 'hrc3AdminPassword', 'a wrong password says so in the dialog, which stays open & empty: ' + said)
        expect(page.eval_on_selector('#hrc3AdminDialogMessage', 'e => e.textContent') == 'Disable alice?' and page.eval_on_selector('#hrc3AdminDialogConfirm', 'e => e.textContent') == 'Disable'
            and page.eval_on_selector('#hrc3AdminDialogNote', 'e => e.textContent').startswith('alice is signed out everywhere at once'), 'the dialog names alice & what disabling does')
        expect(sent.get('account-disable') == ['SignInAccount', 'SignInAction', 'SignInKey', 'SignInPassword', 'Token1', 'Token2'],
            'a change sends the account, the password & the key, & not the name drawn for a password manager: ' + json.dumps(sent.get('account-disable')))
        shot(page, '91-admin-wrong-password')
        step['name'] = 'admin-disable'
        page.fill('#hrc3AdminPassword', ADMIN_PASSWORD)
        page.click('#hrc3AdminDialogConfirm')
        said = status_text(page, '#hrc3AdminStatus')
        page.wait_for_function("!document.getElementById('hrc3AdminDialog').open", timeout=10000)
        rows = admin_rows()
        expect(said == 'The account is disabled, and was signed out everywhere.' and rows[0] == ['alice', 'disabled', 'Disabled', ['Enable']]
            and page.evaluate("document.activeElement && document.activeElement.getAttribute('data-hrc3-change')") == 'enable',
            'her password disables alice, the row shows it & offers Enable alone, & the focus is on it: ' + said + ' ' + json.dumps(rows))
        shot(page, '92-admin-disabled')
        step['name'] = 'admin-cancel'
        before = sent_count('account-enable')
        admin_asks('enable', '', cancel=True)
        page.click("#hrc3AdminDialogForm button[value='cancel']")
        page.wait_for_function("!document.getElementById('hrc3AdminDialog').open", timeout=10000)
        expect(sent_count('account-enable') == before and admin_rows()[0][1] == 'disabled'
            and page.evaluate("document.activeElement && document.activeElement.getAttribute('data-hrc3-change')") == 'enable', 'Cancel sends nothing & gives the focus back')
        step['name'] = 'admin-enable'
        admin_asks('enable', ADMIN_PASSWORD)
        # / From v1.1.4 the step waits for what enabling says, because the page still says what disabling said until it is answered.
        try:
            page.wait_for_function("document.getElementById('hrc3AdminStatus').textContent.trim() === 'The account is enabled. It can sign in again.'", timeout=10000)
        except Exception:
            pass
        said = status_text(page, '#hrc3AdminStatus')
        page.wait_for_function("document.querySelector(\"tr[data-hrc3-account='alice']\").getAttribute('data-hrc3-state') === 'active'", timeout=10000)
        expect(said == 'The account is enabled. It can sign in again.' and admin_rows()[0] == ['alice', 'active', 'Active', ['Disable', 'Sign out everywhere']], 'enabling alice shows her active again: ' + said)
        step['name'] = 'admin-signout'
        admin_asks('signout', ADMIN_PASSWORD)
        page.wait_for_function("document.getElementById('hrc3AdminStatus').textContent.trim() === 'The account was signed out everywhere.'", timeout=10000)
        page.wait_for_function("!document.getElementById('hrc3AdminDialog').open", timeout=10000)
        expect(admin_rows()[0] == ['alice', 'active', 'Active', ['Disable', 'Sign out everywhere']], 'signing alice out everywhere leaves her account active')
        step['name'] = 'admin-escape'
        before = sent_count('account-disable')
        admin_asks('disable', '', cancel=True)
        page.keyboard.press('Escape')
        page.wait_for_function("!document.getElementById('hrc3AdminDialog').open", timeout=10000)
        expect(sent_count('account-disable') == before and page.input_value('#hrc3AdminPassword') == '', 'Escape closes the dialog & sends nothing')
        step['name'] = 'admin-confirm'
        admin_asks('confirm', ADMIN_PASSWORD, username='bob')
        page.wait_for_function("document.getElementById('hrc3AdminStatus').textContent.trim() === 'The account is confirmed. It can sign in now.'", timeout=10000)
        page.wait_for_function("!document.getElementById('hrc3AdminDialog').open", timeout=10000)
        rows = admin_rows()
        expect(rows[1] == ['bob', 'active', 'Active', ['Disable', 'Sign out everywhere']] and page.eval_on_selector('#hrc3AdminDialogMessage', 'e => e.textContent') == 'Confirm the address of bob?',
            'confirming bob, who never got his code, shows him active: ' + json.dumps(rows[1]))
        step['name'] = 'admin-refresh'
        with page.expect_navigation():
            page.click(".hrc3-admin-intro [data-hrc3-go='admin']")
        page.wait_for_load_state('load')
        page.wait_for_timeout(300)
        newest = page.eval_on_selector_all('.hrc3-admin-log li .hrc3-admin-text', 'l => l.map(x => x.textContent.trim())')
        expect(page.title() == 'Admin - HRCloud3' and page.locator('#hrc3SignOut').count() == 1 and len(newest) > 0
            and newest[0].endswith(': The account bob was changed by the administrator dana on a page: confirm.')
            and newest[1].endswith(': The account alice was changed by the administrator dana on a page: signout.'),
            'drawn again, signed in, the newest warning is the last change her page made: ' + json.dumps(newest[:3]))
        shot(page, '93-admin-after')
        step['name'] = 'admin-signout-self'
        with page.expect_navigation():
            page.click('#hrc3SignOut', timeout=10000)
        page.wait_for_load_state('load')
        expect(page.title() == 'Sign in - HRCloud3', 'she signs out')

    try:
        if page.locator("[data-hrc3-page='signin']").count() == 1:
            admin_steps()
        else:
            problems.append(('skipped', 'admin', 'the Admin page was not driven, because the sign in page was not drawn'))
    except Exception as thrown:
        problems.append(('exception', step['name'], str(thrown).splitlines()[0] + ' | ' + ' / '.join(line.strip() for line in traceback.format_exc().splitlines()[-4:-1])))
        shot(page, '99-admin-exception')
    browser.close()
    # / From v1.0.5 every form that asks for a password names its account, so Chrome hints nothing of any page's forms.
    step['name'] = 'console'
    hints = sorted(set(entry[1] + ': ' + entry[2][:90] for entry in chatter if entry[0] == 'console-verbose' and entry[2].startswith('[DOM]')))
    expect(hints == [], 'Chrome hints nothing of the forms on any page: ' + json.dumps(hints))

json.dump({'browser': BROWSER, 'problems': problems, 'notes': notes, 'requests': requests, 'pages': pages, 'console': chatter, 'answered': answered},
          open(os.path.join(OUT, 'browsercheck.json'), 'w'), indent=1)
if problems:
    for entry in answered:
        print('  answered %-14s %-8s %s %s' % entry)
for entry in notes:
    print('  ok    %-14s %s' % (entry[1], entry[2]))
for entry in problems:
    print('  %-24s %-14s %s' % (entry[0], entry[1], entry[2]))
print('  browser %s, run from %s' % (BROWSER['version'] or 'not started', BROWSER['executable']))
print('%d check(s) passed, %d problem(s).' % (len(notes), len(problems)))
sys.exit(1 if problems else 0)
