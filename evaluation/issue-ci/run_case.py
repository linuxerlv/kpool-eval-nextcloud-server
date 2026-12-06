"""Run the independent reproduction against the frozen baseline and one PR."""

from difflib import unified_diff
from hashlib import sha1
from pathlib import Path
import shutil
import subprocess
import sys
from tempfile import TemporaryDirectory

HERE = Path(__file__).resolve().parent
BASE = 'a03ba7d43dde156461f0a24a92c848216fc14c66'
RAW = 'https://raw.githubusercontent.com/linuxerlv/kpool-eval-nextcloud-server'
HEADS = {
    '67390': '84e3af6490be8851bd91cc04b4c6527f735f4b2e',
    '67455': 'b28448eb157c8ae2e7d44afba18ac36312d3175d',
    '60775': 'b4561df81aedca77b4e3510ad904911153ccf485',
}

# Each entry lists the repository path and Git blob identifiers at base and head.
FILES = {
    '67390': [
        ('lib/private/AppFramework/Http/Dispatcher.php', '21999c0cc77c52b281f774226f3e09de6649ac74', 'ad7a73293e608a5aac8598b5a2c016fe40dbaa35'),
        ('lib/public/AppFramework/Http/InvalidEnumParameterException.php', '92d00aab31966ed95cd0b1257e654ae95aa9d99e', '92d00aab31966ed95cd0b1257e654ae95aa9d99e'),
    ],
    '67455': [
        ('apps/theming/lib/ImageManager.php', 'e41a547e1dc753a8f282676407b4c689f3b6d187', 'a4a2ea54981d5d10466c4b6cdee3e1ff1c238649'),
    ],
    '60775': [
        ('apps/user_ldap/lib/Access.php', 'a28437966559b99540aca191122c95e4d21a09e2', '3eae3c0effc2800c19d608b5537c36ad0957e9a7'),
        ('apps/user_ldap/lib/LDAPUtility.php', '967dd25234f17d716fa2b921588aa247ffa2f72d', '967dd25234f17d716fa2b921588aa247ffa2f72d'),
    ],
}
PHP = 'php@sha256:b9d7db51a2b83c41420ba04de0b90e6078d4b6440e5cc480fc4dc51b18e0b6db'
NEXTCLOUD = 'nextcloud@sha256:8b59ac6b521409e84ae084429f1cc9e4b381aa39d836ac38f7a03e9fb913fd9f'
LDAP = 'osixia/openldap@sha256:18742e9c449c9c1afe129d3f2f3ee15fb34cc43e5f940a20f3399728f41d7c28'
FIXTURES = {
    '67390': ['dispatcher-probe.php', 'SortDirection.php'],
    '67455': ['repro-67455.php'],
    '60775': ['repro-60775.php', 'ldap-fixture.conf', 'ldap-search.sh', 'directory.ldif'],
}

def verify(issue, fixed, work):
    commit = HEADS[issue] if fixed else BASE
    phase = 'after' if fixed else 'before'
    print(f'{issue} {phase} {commit}', flush=True)
    for fixture in FIXTURES[issue]:
        shutil.copyfile(HERE / fixture, work / fixture)
    for path, base_blob, head_blob in FILES[issue]:
        blob = head_blob if fixed else base_blob
        data = subprocess.run(['curl', '--silent', '--show-error', '--fail', '--location', '--retry', '3',
                               f'{RAW}/{commit}/{path}'], check=True, stdout=subprocess.PIPE).stdout
        if sha1(f'blob {len(data)}\0'.encode() + data).hexdigest() != blob:
            raise RuntimeError(f'Git blob mismatch for {path}')
        destination = work / (path if issue == '67390' else Path(path).name)
        destination.parent.mkdir(parents=True, exist_ok=True)
        destination.write_bytes(data)
        print(f'{path} {blob}', flush=True)

    docker = ['docker', 'run', '--rm', '--network', 'none', '--mount',
              f'type=bind,source={work},target=/case,readonly']
    if issue == '67390':
        cmd = docker + [PHP, 'php', '/case/dispatcher-probe.php', '/case']
    elif issue == '67455':
        cmd = docker + ['--entrypoint', 'php', NEXTCLOUD, '/case/repro-67455.php']
    else:
        filters = subprocess.run(docker + [PHP, 'php', '/case/repro-60775.php'], check=True, stdout=subprocess.PIPE)
        (work / 'filters.txt').write_bytes(filters.stdout)
        cmd = docker + ['--entrypoint', 'sh', LDAP, '/case/ldap-search.sh']
    observed = subprocess.run(cmd, text=True, stdout=subprocess.PIPE)
    print(observed.stdout, end='', flush=True)
    expected = (HERE / f'{issue}.{phase}.txt').read_text().splitlines()
    actual = observed.stdout.splitlines()
    if actual != expected or observed.returncode != (0 if fixed else 1):
        diff = '\n'.join(unified_diff(expected, actual, lineterm=''))
        raise RuntimeError(f'Unexpected behavior for {phase} (exit {observed.returncode})\n{diff}')
    print(f'{phase}: exit status and all {len(expected)} observations match', flush=True)

if __name__ == '__main__':
    for fixed in (False, True):
        with TemporaryDirectory() as folder:
            verify(sys.argv[1], fixed, Path(folder))
