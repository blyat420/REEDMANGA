"""Upload a build made by deploy/infinityfree/build.php to InfinityFree over FTPS.

    python deploy/infinityfree/upload.py <build-folder> --user if0_12345678 [--bundle]

--bundle (recommended): packs the app into a few zip parts (each under InfinityFree's 10 MB file limit)
and uploads those plus the two .htaccess files and the installer. The installer unpacks the parts when
it is opened. Without --bundle every file is uploaded on its own, which takes hours on InfinityFree
(each file needs a new encrypted data connection).

The password is read from the REED_FTP_PASSWORD environment variable, or asked for if it is not set;
it is never written to disk. Finished uploads are recorded in <build-folder>/uploaded.txt, so an
interrupted upload continues where it stopped. The root .htaccess goes first, so no application file
is reachable from the web while the upload runs; the installer goes last.
"""
import argparse
import ftplib
import getpass
import os
import ssl
import sys
import time
import zipfile

p = argparse.ArgumentParser()
p.add_argument('build')
p.add_argument('--user', required=True)
p.add_argument('--host', default='ftpupload.net')
p.add_argument('--remote', default='/htdocs')
p.add_argument('--bundle', action='store_true', help='upload zip parts that the installer unpacks')
p.add_argument('--plain', action='store_true', help='plain FTP instead of FTPS')
a = p.parse_args()

local_root = os.path.join(a.build, 'htdocs')
if not os.path.isdir(local_root):
    sys.exit(f'{local_root} not found: pass the folder build.php made')
password = os.environ.get('REED_FTP_PASSWORD') or getpass.getpass(f'FTP password for {a.user}: ')
remote_root = a.remote.rstrip('/')

files, dirs = [], []
for here, subdirs, names in os.walk(local_root):
    subdirs.sort()
    rel_dir = os.path.relpath(here, local_root).replace('\\', '/')
    if rel_dir != '.':
        dirs.append(rel_dir)
    for n in sorted(names):
        files.append((rel_dir + '/' + n) if rel_dir != '.' else n)
installers = [f for f in files if f.startswith('public/install-')]
if len(installers) != 1:
    sys.exit('expected exactly one public/install-*.php in the build')

# (local path, remote path, label) in upload order
jobs = []
if a.bundle:
    loose = ['.htaccess', 'public/.htaccess']
    bundle_dir = os.path.join(a.build, 'bundle')
    if not os.path.isdir(bundle_dir):
        os.makedirs(bundle_dir)
        limit, part, size, zf = 7 * 1024 * 1024, 0, 0, None
        for rel in dirs + [f for f in files if f not in loose and f not in installers]:
            path = os.path.join(local_root, rel)
            is_dir = os.path.isdir(path)
            est = 0 if is_dir else os.path.getsize(path)
            if zf is None or (size + est * 0.6 > limit and size > 0):
                if zf:
                    zf.close()
                part += 1
                zf = zipfile.ZipFile(os.path.join(bundle_dir, f'reed-bundle-{part}.zip'), 'w', zipfile.ZIP_DEFLATED, compresslevel=9)
                size = 0
            if is_dir:
                zf.writestr(rel + '/', b'')  # keeps empty folders Laravel needs
            else:
                zf.write(path, rel)
            size = sum(i.compress_size + 100 + 2 * len(i.filename) for i in zf.infolist())  # data + zip headers
        zf.close()
    parts = sorted(os.listdir(bundle_dir), key=lambda n: int(n.split('-')[-1].split('.')[0]))
    for n in parts:
        mb = os.path.getsize(os.path.join(bundle_dir, n)) / 1048576
        if mb > 9.5:
            sys.exit(f'{n} is {mb:.1f} MB, above InfinityFree\'s 10 MB limit; delete {bundle_dir} and lower the limit')
        print(f'{n}: {mb:.1f} MB', flush=True)
    jobs += [(os.path.join(local_root, r), r, r) for r in loose]
    jobs += [(os.path.join(bundle_dir, n), n, 'bundle:' + n) for n in parts]
    jobs += [(os.path.join(local_root, installers[0]), installers[0], installers[0])]
    dirs = ['public']
else:
    order = ['.htaccess'] + [f for f in files if f != '.htaccess' and f not in installers] + installers
    jobs = [(os.path.join(local_root, r), r, r) for r in order]

log_path = os.path.join(a.build, 'uploaded.txt')
done = set()
if os.path.exists(log_path):
    with open(log_path, encoding='utf-8') as fh:
        done = {line.rstrip('\n') for line in fh}
todo = [j for j in jobs if j[2] not in done]
print(f'{len(jobs)} uploads, {len(jobs) - len(todo)} already done, {len(todo)} to go', flush=True)

ftp = None
made = set()


def connect():
    global ftp
    for attempt in range(1, 8):
        try:
            ftp = ftplib.FTP(timeout=90) if a.plain else ftplib.FTP_TLS(timeout=90)
            ftp.connect(a.host, 21)
            ftp.login(a.user, password)
            if not a.plain:
                ftp.prot_p()
            ftp.set_pasv(True)
            ftp.voidcmd('TYPE I')
            return
        except ftplib.error_perm as e:
            sys.exit(f'FTP login refused: {e}')
        except Exception as e:
            print(f'  connect failed ({e}), retry {attempt}', flush=True)
            time.sleep(min(30, 3 * attempt))
    sys.exit('could not connect to the FTP server')


def mkdirs(rel_dir):
    path = remote_root
    for part in [x for x in rel_dir.split('/') if x and x != '.']:
        path += '/' + part
        if path in made:
            continue
        try:
            ftp.mkd(path)
        except ftplib.error_perm as e:
            if not str(e).startswith('550'):
                raise
        made.add(path)


def stor(local, remote):
    # Like storbinary, but tolerates servers that close the encrypted data connection without the TLS
    # goodbye: success is decided by the server's 226 reply, not by the socket shutdown.
    with open(local, 'rb') as fh, ftp.transfercmd(f'STOR {remote}') as conn:
        while True:
            buf = fh.read(65536)
            if not buf:
                break
            conn.sendall(buf)
        if isinstance(conn, ssl.SSLSocket):
            try:
                conn.unwrap()
            except OSError:
                pass
    ftp.voidresp()


connect()
for d in dirs:  # also creates the empty folders Laravel needs
    for attempt in range(5):
        try:
            mkdirs(d)
            break
        except Exception as e:
            print(f'  mkdir {d} failed ({e or type(e).__name__}), reconnecting', flush=True)
            connect()

sent = 0
started = time.time()
with open(log_path, 'a', encoding='utf-8') as log:
    for local, rel, label in todo:
        for attempt in range(1, 7):
            try:
                if os.path.dirname(rel):
                    mkdirs(os.path.dirname(rel))
                stor(local, f'{remote_root}/{rel}')
                if a.bundle and ftp.size(f'{remote_root}/{rel}') != os.path.getsize(local):
                    raise IOError('size on the server differs')
                break
            except Exception as e:
                if attempt == 6:
                    sys.exit(f'giving up on {rel}: {e}')
                print(f'  {rel}: {e or type(e).__name__}; reconnecting (try {attempt})', flush=True)
                try:
                    ftp.close()
                except Exception:
                    pass
                time.sleep(2 * attempt)
                connect()
        log.write(label + '\n')
        log.flush()
        sent += 1
        if a.bundle or sent % 100 == 0 or sent == len(todo):
            print(f'{sent}/{len(todo)} uploaded ({(time.time() - started) / 60:.1f} min): {rel}', flush=True)

try:
    ftp.quit()
except Exception:
    pass
print('upload complete', flush=True)
