#!/bin/bash
# HRCloud3 v1.1.3. The browser check's first half. HRCloud3's own, from v0.9.9, & in the repository from v1.1.3.
#
#   sudo HRC3_OUT=<empty folder> [HRC3_ENCRYPT=<mode>] bash Documentation/Build/Browser/contained-out.sh bash Documentation/Build/Browser/browsercheck.sh <tree> [mark]
#
# Run it from the root of the tree, inside contained-out.sh, which binds HRC3_OUT at /mnt/out. run-browsers.sh runs it once for each
# mode named, & is the easier way to run it.
# It copies the tree named into /var/www/html/HRProprietary/HRCloud3, where HRCloud3's contract installs it, writes config.php with
# --config --repair, turns --Enhanced Logging Verbosity-- on, & with mark turns --Mark Page Components-- on too. It keeps Drive & a
# shared library, Team, at the level HRC3_ENCRYPT names, installs HRCloud3 with -fp, puts a file in Team as another program would, &
# adds alice, a user, & dana, whom --account --admin makes an administrator, each with the password --account --add shows once.
# Mail is handed to a stand-in that keeps every message in /tmp/mailbox.txt, inside the sandbox, so nothing leaves the machine.
# Then browsercheck.py, beside this file, drives the pages in headless Chrome, & this file counts what Drive keeps on the disk.
#
# HRC3_ENCRYPT is one of these, & none where it is not set:
#   1          Drive & Team at the install level, from v1.0.2.
#   user       Drive at the user level, & Team, which is shared & so cannot be, at the install level, from v1.0.3.
#   choice     Drive at none & lets its users raise it to user, & Team at the install level, from v1.0.4.
#   compress   Drive at the install level & offers its users to compress what they add to it, & Team at the install level,
#              where everything is compressed, from v1.1.1.
#
# It writes repair.txt, fp.txt, what the server logged, Logs/, & every message mailed, mailbox.txt, into /mnt/out, & browsercheck.py
# writes the rest. It exits 0 only where every check passed, & what Drive keeps on the disk is as its level says it must be.
# It removes nothing. Everything it makes is in the memory the sandbox gives /DATA, /var/www/html & /tmp, & is gone when it ends.
# See Documentation/Build/Tests/README.txt.
set -u
if [ "${HRP_INSTALL:-0}" != "1" ] || [ ! -d /mnt/out ]; then
  echo "browsercheck.sh: run this inside contained-out.sh, which gives it an installation of its own & /mnt/out. Nothing was run." >&2
  exit 64
fi
if [ "$#" -lt 1 ] || [ ! -f "$1/cloudCore.php" ]; then
  echo "Usage: browsercheck.sh <tree> [mark], where the tree holds cloudCore.php. Nothing was run." >&2
  exit 64
fi
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
SRC="$1"
MARK="${2:-}"
H=/var/www/html/HRProprietary/HRCloud3
mkdir -p $H && cp -a "$SRC/." $H/ && cd $H
php cloudCore.php --config --repair > /mnt/out/repair.txt 2>&1 || { echo "repair failed"; tail -20 /mnt/out/repair.txt; exit 1; }
sed -i "s/^\$Verbose = FALSE;/\$Verbose = TRUE;/" $H/Resources/config.php
if [ "$MARK" = "mark" ]; then sed -i "s/^\$MarkPageComponents = FALSE;/\$MarkPageComponents = TRUE;/" $H/Resources/config.php; fi
LEVEL=none
if [ "${HRC3_ENCRYPT:-0}" = "1" ]; then LEVEL=install; fi
if [ "${HRC3_ENCRYPT:-0}" = "user" ]; then LEVEL=user; fi
if [ "${HRC3_ENCRYPT:-0}" = "choice" ]; then LEVEL=choice; fi
if [ "${HRC3_ENCRYPT:-0}" = "compress" ]; then LEVEL=compress; fi
TEAMLEVEL=$LEVEL
if [ "$LEVEL" = "user" ] || [ "$LEVEL" = "choice" ] || [ "$LEVEL" = "compress" ]; then TEAMLEVEL=install; fi
DRIVESETTINGS="'Encryption' => '$LEVEL'"
if [ "$LEVEL" = "choice" ]; then DRIVESETTINGS="'Encryption' => 'none', 'EncryptionUpTo' => 'user'"; fi
if [ "$LEVEL" = "compress" ]; then DRIVESETTINGS="'Encryption' => 'install', 'Compression' => 'offered'"; fi
TEAMSETTINGS="'Encryption' => '$TEAMLEVEL'"
if [ "$LEVEL" = "compress" ]; then TEAMSETTINGS="'Encryption' => 'install', 'Compression' => 'on'"; fi
sed -i "s/'Writers' => 'admins', 'Encryption' => 'none'));/'Writers' => 'admins', 'Encryption' => 'none'),\n  'Team' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', $TEAMSETTINGS));/" $H/Resources/config.php
sed -i "s/'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none')/'Drive' => array('Kind' => 'personal', 'Location' => '', $DRIVESETTINGS)/" $H/Resources/config.php
grep -q "'Team' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', $TEAMSETTINGS)" $H/Resources/config.php || { echo "Team was not added"; exit 1; }
grep -q "'Drive' => array('Kind' => 'personal', 'Location' => '', $DRIVESETTINGS)" $H/Resources/config.php || { echo "Drive was not set to $LEVEL"; exit 1; }
php cloudCore.php -fp > /mnt/out/fp.txt 2>&1 || { echo "fp failed"; tail -20 /mnt/out/fp.txt; exit 1; }
mkdir -p /DATA/HRCloud3/Libraries/Team && printf 'from another program' > /DATA/HRCloud3/Libraries/Team/other.txt
chown -R www-data:www-data /DATA/HRCloud3/Libraries/Team && chmod 0700 /DATA/HRCloud3/Libraries/Team && chmod 0600 /DATA/HRCloud3/Libraries/Team/other.txt
cd /DATA/HRCloud3/Application
php cloudCore.php --account --add alice alice@example.com > /tmp/add.txt 2>&1
grep -oE '\b[A-Za-z0-9]{20}\b' /tmp/add.txt | head -1 > /tmp/alice.txt
# From v1.1.2 dana is an administrator, who opens the Admin page & changes alice's account through it.
php cloudCore.php --account --add dana dana@example.com > /tmp/add-dana.txt 2>&1
grep -oE '\b[A-Za-z0-9]{20}\b' /tmp/add-dana.txt | head -1 > /tmp/dana.txt
php cloudCore.php --account --admin dana > /tmp/admin-dana.txt 2>&1 || { echo "dana was not made an administrator"; exit 1; }
cat > /tmp/sendmail.sh <<'EOS'
#!/bin/bash
cat >> /tmp/mailbox.txt
echo "----END----" >> /tmp/mailbox.txt
EOS
chmod 755 /tmp/sendmail.sh; touch /tmp/mailbox.txt; chmod 666 /tmp/mailbox.txt
mkdir -p /tmp/chromehome
HOME=/tmp/chromehome python3 -I "$HERE/browsercheck.py" "$MARK" "$LEVEL"
STATUS=$?
# Every file the Files page left in Drive is encrypted on the disk where Drive is at the install level, & none where it is not.
# From v1.1.0 each folder of a space above none keeps the IV its names are sealed under in a file of its own, which is not a user's file.
# From v1.1.1 each is counted at the version of the format it is written at too, & only a file she uploaded once she chose to compress Drive,
# & that shrinks, is at the second, which is compressed.
PLAIN=0; SEALED=0; PACKED=0
while IFS= read -r -d '' FOUND; do
  if [ "$(head -c 8 "$FOUND" 2>/dev/null)" = "HRPCRYPT" ]; then SEALED=$((SEALED+1)); else PLAIN=$((PLAIN+1)); echo "  plain on the disk: $FOUND"; fi
  if [ "$(head -c 9 "$FOUND" 2>/dev/null | tail -c 1 | od -An -tu1 | tr -d ' ')" = "2" ] && [ "$(head -c 8 "$FOUND" 2>/dev/null)" = "HRPCRYPT" ]; then PACKED=$((PACKED+1)); fi
done < <(find /DATA/HRCloud3/Libraries/Drive -mindepth 3 -type f \( -path '*/Files/*' -o -path '*/Trash/*/Item*' \) ! -name ' .hrcloud3-iv' -print0)
echo "Drive at $LEVEL holds $SEALED encrypted file(s), $PACKED of them compressed, & $PLAIN plain one(s) on the disk."
if [ "$LEVEL" != "none" ] && [ "$LEVEL" != "choice" ] && { [ $PLAIN -ne 0 ] || [ $SEALED -eq 0 ]; }; then STATUS=1; fi
if [ "$LEVEL" = "compress" ] && [ $PACKED -ne 1 ]; then STATUS=1; fi
if [ "$LEVEL" != "compress" ] && [ $PACKED -ne 0 ]; then STATUS=1; fi
if [ "$LEVEL" = "none" ] && [ $SEALED -ne 0 ]; then STATUS=1; fi
if [ "$TEAMLEVEL" = "install" ]; then echo "Team records: $(cat /DATA/HRCloud3/Libraries/Team/.hrcloud3/Encryption 2>/dev/null | tr '\n' ' ')"; fi
if [ "$LEVEL" = "user" ] || [ "$LEVEL" = "choice" ]; then for SPACE in /DATA/HRCloud3/Libraries/Drive/*/; do echo "Space records: $(cat "$SPACE/Encryption" 2>/dev/null | tr '\n' ' ')"; done; fi
cp -a /DATA/HRCloud3/Logs /mnt/out/Logs 2>/dev/null
cp /tmp/mailbox.txt /mnt/out/mailbox.txt
exit $STATUS
