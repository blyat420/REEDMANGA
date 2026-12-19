"""Upload a build made by deploy/infinityfree/build.php to InfinityFree over FTPS.

    python deploy/infinityfree/upload.py <build-folder> --user if0_12345678 [--host ftpupload.net]

The password is read from the REED_FTP_PASSWORD environment variable, or asked for if it is not set;
it is never written to disk. Uploaded files are recorded in <build-folder>/uploaded.txt, so an
interrupted upload continues where it stopped. InfinityFree drops an FTP session after a few hundred
commands, so the script reconnects as needed. The root .htaccess goes first, so no application file
is reachable from the web while the upload runs; the installer goes last.
"""
import argparse
import ftplib
import getpass
import os
import sys
import time

p = argparse.ArgumentParser()
p.add_argument('build')
p.add_argument('--user', required=True)
p.add_argument('--host', default='ftpupload.net')
p.add_argument('--remote', default='/htdocs')
p.add_argument('--plain', action='store_true', help='plain FTP instead of FTPS')
a = p.parse_args()

local_root = os.path.join(a.build, 'htdocs')
if not os.path.isdir(local_root):
    sys.exit(f'{local_root} not found: pass the folder build.php made')
password = os.environ.get('REED_FTP_PASSWORD') or getpass.getpass(f'FTP password for {a.user}: ')

files, dirs = [], []
for here, subdirs, names in os.walk(local_root):
    subdirs.sort()
    rel_dir = os.path.relpath(here, local_root).replace('\\', '/')
    if rel_dir != '.':
        dirs.append(rel_dir)
    for n in sorted(names):
        files.append((rel_dir + '/' + n) if rel_dir != '.' else n)
installers = [f for f in files if f.startswith('public/install-')]
files = ['.htaccess'] + [f for f in files if f != '.htaccess' and f not in installers] + installers

log_path = os.path.join(a.build, 'uploaded.txt')
done = set()
if os.path.exists(log_path):
    with open(log_path, encoding='utf-8') as fh:
        done = {line.rstrip('\n') for line in fh}
todo = [f for f in files if f not in done]
print(f'{len(files)} files, {len(done)} already uploaded, {len(todo)} to go', flush=True)

ftp = None
made = set()


def connect():
    global ftp
    for attempt in range(1, 8):
        try:
            ftp = ftplib.FTP(timeout=60) if a.plain else ftplib.FTP_TLS(timeout=60)
            ftp.connect(a.host, 21)
            ftp.login(a.user, password)
            if not a.plain:
                ftp.prot_p()
            ftp.set_pasv(True)
            return
        except ftplib.error_perm as e:
            sys.exit(f'FTP login refused: {e}')
        except Exception as e:
            print(f'  connect failed ({e}), retry {attempt}', flush=True)
            time.sleep(min(30, 3 * attempt))
    sys.exit('could not connect to the FTP server')


def mkdirs(rel_dir):
    parts = [x for x in rel_dir.split('/') if x and x != '.']
    path = a.remote.rstrip('/')
    for part in parts:
        path += '/' + part
        if path in made:
            continue
        try:
            ftp.mkd(path)
        except ftplib.error_perm as e:
            if not str(e).startswith('550'):
                raise
        made.add(path)


connect()
for d in dirs:  # also creates the empty folders Laravel needs
    for attempt in range(5):
        try:
            mkdirs(d)
            break
        except Exception as e:
            print(f'  mkdir {d} failed ({e}), reconnecting', flush=True)
            connect()

sent = 0
started = time.time()
with open(log_path, 'a', encoding='utf-8') as log:
    for rel in todo:
        for attempt in range(1, 7):
            try:
                rel_dir = os.path.dirname(rel)
                if rel_dir:
                    mkdirs(rel_dir)
                with open(os.path.join(local_root, rel), 'rb') as fh:
                    ftp.storbinary(f'STOR {a.remote.rstrip("/")}/{rel}', fh)
                break
            except Exception as e:
                if attempt == 6:
                    sys.exit(f'giving up on {rel}: {e}')
                print(f'  {rel}: {e}; reconnecting (try {attempt})', flush=True)
                try:
                    ftp.close()
                except Exception:
                    pass
                time.sleep(2 * attempt)
                connect()
        log.write(rel + '\n')
        log.flush()
        sent += 1
        if sent % 100 == 0 or sent == len(todo):
            mins = (time.time() - started) / 60
            print(f'{sent}/{len(todo)} uploaded ({mins:.1f} min)', flush=True)

try:
    ftp.quit()
except Exception:
    pass
print('upload complete', flush=True)
