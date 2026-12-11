# HRCloud3 v1.1.3. The fault planter, which plants each fault a declared list names, one at a time, runs the tool that must catch it, &
# says whether it did. HRCloud3's own, from v1.0.2, & in the repository from v1.1.3.
#
#   cd /path/to/a/copy/of/HRCloud3
#   sudo python3 -I -B Documentation/Build/Faults/plant.py <tree> <declared list> <results folder> [fault id ...]
#
# Run it as root, on a copy of the tree, never on the tree a person works in, with a new, empty results folder. Each fault is written into
# a file of the tree it is handed, & put back once its tool has run, even where the tool fails or is stopped, & the file is held to the
# fingerprint it had before.
# A declared list is a JSON file, as v1.1.3.json beside this one is. Each fault names:
#   Id        what the fault is called, as F113-01.
#   File      the file it is planted in, relative to the tree.
#   Find      text the file holds exactly once, which the fault replaces.
#   Replace   what replaces it.
#   Tool      what must catch it, run as each tool's own runner runs it, so the runner is held to its word too:
#               <suite>          a suite, named as its file is without test_ & -cli.php, as pages names test_pages-cli.php, which
#                                Tests/run-suites.sh runs.
#               browser:<mode>   the browser check in a mode run-browsers.sh names, which Browser/run-browsers.sh runs.
#               pages:<mode>     the pages the browser check saves in that mode, which Browser/validate-pages.sh validates with vnu.
#               upgrade          Upgrade/upgrade-cli.php, from the older tree HRC3_OLD_TREE names to the tree the fault is planted in.
#             Only a name with a colon names the browser check or vnu, so pages alone names the suite.
#   Fails     the words of the check that must fail, as the tool prints them after FAIL, or after FAILED for the browser check, or
#             the words after STOPPED where the tool must stop, or the words of an error vnu reports. A planted fault is KILLED only
#             where that check fails.
#   Expect    kill, or survive for a control: a fault that changes nothing a tool can see, as a comment, which every tool must pass,
#             so a planter or a runner that would call anything a failure is seen to.
#   Why       what the fault breaks, in a sentence.
# A suite runs with HRP_STOP_AT_FIRST_FAILURE=1, so it ends at the first check that fails. The browser check runs whole.
# For each fault it prints one line: KILLED where the check named failed, KILLED ELSEWHERE where the tool failed & the check named did not,
# SURVIVED where the tool passed, NOT PLANTED where the file does not hold the text exactly once, & what the tool said last. A control
# is SURVIVED as it should be, or CAUGHT where a tool failed on it. What each tool said is written into the results folder, which must
# exist, as <id>.txt, & what each runner wrote into <id>/. A summary ends the run, & is written into summary.txt there.
# It exits 0 only where every fault was KILLED & every control SURVIVED, 1 where any was not, & 64 where it could not begin.
# It removes nothing. It holds no rm, unlink or rmdir, & a file it changed is written back as it was.
# See Documentation/Build/Tests/README.txt.
import hashlib, json, os, subprocess, sys


def fingerprint(path):
    with open(path, 'rb') as handle:
        return hashlib.sha256(handle.read()).hexdigest()


def stop(reason):
    print('STOPPED. ' + reason, flush=True)
    sys.exit(64)


def read_text(path):
    try:
        with open(path, encoding='utf-8', errors='replace') as handle:
            return handle.read()
    except OSError:
        return ''


def run_command(command, tree, environment, limit):
    """Runs one command from the root of the tree, & hands back its exit status & everything it said."""
    try:
        done = subprocess.run(command, cwd=tree, env=environment, capture_output=True, timeout=limit)
        return done.returncode, (done.stdout + done.stderr).decode('utf-8', 'replace')
    except subprocess.TimeoutExpired as expired:
        said = ((expired.stdout or b'') + (expired.stderr or b'')).decode('utf-8', 'replace')
        return 124, said + '\nThe tool ran past ' + str(limit) + ' seconds, & was stopped.'


def run_tool(tree, fault, results):
    """Runs the tool a fault names against the tree, as its own runner runs it, & hands back its exit status & everything it said."""
    tool = str(fault['Tool'])
    environment = dict(os.environ)
    out = os.path.join(results, fault['Id'])
    os.makedirs(out, exist_ok=True)
    # / Only a name with a colon names the browser check or vnu, so pages names the suite & pages:none names vnu over that mode's pages.
    if ':' in tool and tool.split(':', 1)[0] in ('browser', 'pages'):
        kind, mode = tool.split(':', 1)
        if mode not in ('none', 'install', 'user', 'choice', 'compress', 'mark'):
            return 66, 'no such browser mode as ' + mode
        status, said = run_command(['bash', 'Documentation/Build/Browser/run-browsers.sh', out, mode], tree, environment, 1900)
        said = said + read_text(os.path.join(out, 'browser-' + mode + '.txt')) + read_text(os.path.join(out, 'browsers.txt'))
        if kind == 'pages':
            status, checked = run_command(['bash', 'Documentation/Build/Browser/validate-pages.sh', out], tree, environment, 900)
            said = said + checked + read_text(os.path.join(out, 'vnu.txt'))
        return status, said
    if tool == 'upgrade':
        older = os.environ.get('HRC3_OLD_TREE', '')
        if not os.path.isfile(os.path.join(older, 'cloudCore.php')):
            return 66, 'HRC3_OLD_TREE names no tree of the release before, so the upgrade test cannot run'
        return run_command(['bash', 'Documentation/Build/Tests/contained-install.sh', 'php', 'Documentation/Build/Upgrade/upgrade-cli.php', older, tree], tree, environment, 1200)
    if not tool.replace('_', '').isalnum() or not os.path.isfile(os.path.join(tree, 'Documentation/Build/Tests', 'test_' + tool + '-cli.php')):
        return 66, 'no such suite as ' + tool
    environment['HRP_STOP_AT_FIRST_FAILURE'] = '1'
    status, said = run_command(['bash', 'Documentation/Build/Tests/run-suites.sh', out, tool], tree, environment, 2500)
    return status, said + read_text(os.path.join(out, tool + '.log')) + read_text(os.path.join(out, 'summary.txt'))


def failures_in(said, tool):
    """Hands back each line in which a tool says a check failed, or that it stopped."""
    lines = said.splitlines()
    if str(tool).startswith('pages:'):
        return [line for line in lines if ': error: ' in line or line.startswith('Error:')]
    if str(tool).startswith('browser:'):
        return [line for line in lines if line.lstrip().startswith(('FAILED', 'exception', 'pageerror', 'console-', 'requestfailed', 'php-stderr', 'foreign-request', 'skipped'))]
    return [line for line in lines if line.lstrip().startswith('FAIL  ') or line.startswith('STOPPED.')]


def judge(fault, status, said):
    """Says what became of a fault, & the line that shows it."""
    failed_lines = failures_in(said, fault['Tool'])
    named = [line for line in failed_lines if str(fault.get('Fails', '')) != '' and str(fault['Fails']) in line]
    last = (failed_lines[:1] or [line for line in said.splitlines() if line.strip()][-1:] or [''])[0].strip()
    if fault.get('Expect', 'kill') == 'survive':
        return ('SURVIVED', last) if status == 0 else ('CAUGHT', last)
    if status == 0:
        return 'SURVIVED', last
    if named:
        return 'KILLED', named[0].strip()
    return 'KILLED ELSEWHERE', last


def main():
    if len(sys.argv) < 4:
        stop('Usage: sudo python3 -I -B Documentation/Build/Faults/plant.py <tree> <declared list> <results folder> [fault id ...]')
    if os.geteuid() != 0:
        stop('Every tool a fault is planted for runs as root, inside bubblewrap. Run this as root.')
    tree = os.path.realpath(sys.argv[1])
    listing = os.path.realpath(sys.argv[2])
    results = os.path.realpath(sys.argv[3])
    chosen = sys.argv[4:]
    if not os.path.isfile(os.path.join(tree, 'cloudCore.php')) or not os.path.isfile(os.path.join(tree, 'Documentation/Build/Tests/testlib-cli.php')):
        stop(tree + ' is not the root of an HRCloud3 tree.')
    if not os.path.isdir(results) or os.path.islink(sys.argv[3]):
        stop(results + ' is not a folder. Make it first.')
    if os.listdir(results):
        stop(results + " already holds something from another run. Name a new, empty folder, so nothing it holds is read as this run's.")
    with open(listing, encoding='utf-8') as handle:
        declared = json.load(handle)
    faults = declared.get('Faults', []) if isinstance(declared, dict) else []
    names = [str(fault.get('Id', '')) for fault in faults]
    if not faults or len(set(names)) != len(names) or any(not name or not name.replace('-', '').isalnum() for name in names):
        stop(listing + ' declares no faults, or two by one name, or a name that is not letters, digits & dashes.')
    for fault in faults:
        if any(not isinstance(fault.get(field), str) for field in ('File', 'Find', 'Replace', 'Tool')) or fault.get('Expect', 'kill') not in ('kill', 'survive'):
            stop('The fault ' + fault['Id'] + ' does not name a file, the text it finds & replaces, & a tool, or expects neither kill nor survive.')
        target = os.path.realpath(os.path.join(tree, fault['File']))
        if not target.startswith(tree + os.sep):
            stop('The fault ' + fault['Id'] + ' names a file outside the tree.')
    unknown = [name for name in chosen if name not in names]
    if unknown:
        stop('The list declares no fault named ' + ', '.join(unknown) + '.')
    print('Planting ' + str(len(chosen) or len(faults)) + ' fault(s) from ' + listing + ' in ' + tree + '.', flush=True)
    outcomes = []
    for fault in faults:
        if chosen and fault['Id'] not in chosen:
            continue
        target = os.path.join(tree, fault['File'])
        if not os.path.isfile(target):
            outcomes.append((fault, 'NOT PLANTED', 'there is no such file'))
            print('%-17s %-9s %s' % ('NOT PLANTED', fault['Id'], 'there is no such file'), flush=True)
            continue
        with open(target, 'rb') as handle:
            original = handle.read()
        before = fingerprint(target)
        found = original.count(fault['Find'].encode('utf-8'))
        if found != 1:
            outcomes.append((fault, 'NOT PLANTED', 'the text was found ' + str(found) + ' times'))
            print('%-17s %-9s %s' % ('NOT PLANTED', fault['Id'], 'the text was found ' + str(found) + ' times'), flush=True)
            continue
        try:
            with open(target, 'wb') as handle:
                handle.write(original.replace(fault['Find'].encode('utf-8'), fault['Replace'].encode('utf-8')))
            status, said = run_tool(tree, fault, results)
        finally:
            with open(target, 'wb') as handle:
                handle.write(original)
        if fingerprint(target) != before:
            stop(fault['File'] + ' could not be put back as it was after ' + fault['Id'] + '. Look at it before anything else runs.')
        with open(os.path.join(results, fault['Id'] + '.txt'), 'w', encoding='utf-8') as handle:
            handle.write(said)
        verdict, line = judge(fault, status, said)
        outcomes.append((fault, verdict, line))
        print('%-17s %-9s %s :: %s' % (verdict, fault['Id'], fault['Tool'], line[:220]), flush=True)
    good = [entry for entry in outcomes if (entry[0].get('Expect', 'kill') == 'kill' and entry[1] == 'KILLED') or (entry[0].get('Expect') == 'survive' and entry[1] == 'SURVIVED')]
    # / A fault that could not be planted is counted as declared & not as planted, so the summary never says a fault was tried that was not.
    summary = '%d declared, %d planted. %d as declared: %d killed by the check named, %d controls survived. %d not as declared.' % (
        len(outcomes), len([entry for entry in outcomes if entry[1] != 'NOT PLANTED']), len(good), len([entry for entry in good if entry[1] == 'KILLED']),
        len([entry for entry in good if entry[1] == 'SURVIVED']), len(outcomes) - len(good))
    with open(os.path.join(results, 'summary.txt'), 'w', encoding='utf-8') as handle:
        for fault, verdict, line in outcomes:
            handle.write('%-17s %-9s %s :: %s\n' % (verdict, fault['Id'], fault['Tool'], line[:220]))
        handle.write(summary + '\n')
    print(summary, flush=True)
    sys.exit(0 if len(good) == len(outcomes) else 1)


main()
