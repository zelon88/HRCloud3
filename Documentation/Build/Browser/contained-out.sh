#!/bin/bash
# HRCloud3 v1.1.3. The contained runner for a whole installation that leaves what it saw behind. HRCloud3's own, from v1.1.3.
#
#   sudo HRC3_OUT=/path/to/an/empty/folder bash Documentation/Build/Browser/contained-out.sh COMMAND [ARGUMENT ...]
#
# It is the Engine's Documentation/Build/Tests/contained-install.sh, line for line, with one folder of this machine bound writable at
# /mnt/out inside. HRC3_OUT names that folder. The browser check saves every page it was sent, a picture of every step, its log & what
# the server logged there, so they are still there once the sandbox is gone, for vnu to validate & for a person to look at.
# Everything else is as contained-install.sh says:
#   - /DATA & /var/www/html are new & in memory, so an application is installed, run & forgotten there.
#     An installation this machine already has is hidden beneath them & cannot be reached;
#   - /var/lib/clamav is new & in memory where this machine has one, so a test's signature is the only one ClamAV knows;
#   - every PHP configuration folder is a copy in memory, so -fp can write its file there & PHP reads it;
#   - /tmp is open to every account, as a real one is, because an application run by another account makes a folder there;
#   - /proc is mounted by the first step inside, & not by bubblewrap, so the Engine's own sandbox can mount one of its own.
# Everything else this machine has mounted is bound read only, & there is no network.
#
# HRC3_OUT must be a folder that already exists, that is not a link, & that is not / or a folder of the system. It is the one thing
# here a command can change. Hand it a new, empty folder of its own, because whatever the command writes there stays.
#
# This script makes nothing on this machine. /DATA & /var/www/html must already be there to be mounted over, & it says so & runs
# nothing where one is not. It removes nothing. It holds no rm, rmdir, unlink or mv.
# The first step inside copies each PHP configuration folder with cp, into memory.
#
# Keep the tree under test & this folder out of /mnt, /tmp, /sys, /run, /DATA & /var/www/html.
# See Documentation/Build/Tests/README.txt.

set -u

if [ "$#" -lt 1 ]; then
  echo "Usage: sudo HRC3_OUT=<folder> bash Documentation/Build/Browser/contained-out.sh COMMAND [ARGUMENT ...]" >&2
  exit 64
fi

if [ "$(id -u)" != "0" ]; then
  echo "contained-out.sh: this must be run as root, & nothing was run. An installation is root's to make." >&2
  exit 64
fi

if ! command -v bwrap >/dev/null 2>&1; then
  echo "contained-out.sh: bubblewrap is not installed, & nothing was run. It is one of the Engine's own dependencies: apt install bubblewrap" >&2
  exit 69
fi

for needed in /DATA /var/www/html; do
  if [ ! -d "$needed" ] || [ -L "$needed" ]; then
    echo "contained-out.sh: $needed is not a folder on this machine, so there is nothing to mount over, & nothing was run." >&2
    echo "An empty one is enough, & nothing is ever written to it: mkdir -p /DATA /var/www/html" >&2
    exit 66
  fi
done

# The folder the command may write, which must be one of its own & never the system's.
OUT="${HRC3_OUT:-}"
if [ -z "$OUT" ] || [ ! -d "$OUT" ] || [ -L "$OUT" ]; then
  echo "contained-out.sh: HRC3_OUT names no folder that is not a link, so the command would have nowhere to leave what it saw, & nothing was run." >&2
  exit 66
fi
OUT="$(cd "$OUT" && pwd -P)"
case "$OUT" in
  /|/bin|/bin/*|/boot|/boot/*|/dev|/dev/*|/etc|/etc/*|/lib|/lib/*|/lib32|/lib32/*|/lib64|/lib64/*|/proc|/proc/*|/run|/run/*|/sbin|/sbin/*|/sys|/sys/*|/usr|/usr/*|/var|/var/lib|/var/lib/*|/var/www|/var/www/*|/DATA|/DATA/*|/mnt|/mnt/*|/tmp|/root|/home)
    echo "contained-out.sh: HRC3_OUT names $OUT, which is the system's or is laid over inside, & nothing was run. Name a new, empty folder of its own." >&2
    exit 66
    ;;
esac

EXTRA=()
if [ -d /var/lib/clamav ] && [ ! -L /var/lib/clamav ]; then EXTRA+=(--tmpfs /var/lib/clamav); fi

# The first step inside. It is handed the command & its arguments, & becomes the command once it has done three things.
INSIDE='mount -t proc proc /proc || { echo "contained-out.sh: /proc could not be mounted inside, & nothing was run." >&2; exit 70; }
chmod 1777 /tmp || exit 70
count=0
for folder in /etc/php/*/*/conf.d /usr/local/etc/php/conf.d; do
  [ -d "$folder" ] || continue
  count=$((count + 1))
  cp -a "$folder" "/tmp/php-configuration.$count" && mount -t tmpfs -o mode=0755 tmpfs "$folder" && cp -a "/tmp/php-configuration.$count/." "$folder/" || { echo "contained-out.sh: $folder could not be copied into memory, & nothing was run." >&2; exit 70; }
done
exec "$@"'

exec bwrap \
  --die-with-parent \
  --unshare-pid \
  --unshare-ipc \
  --unshare-uts \
  --unshare-net \
  --cap-add ALL \
  --ro-bind / / \
  --dev /dev \
  --tmpfs /sys \
  --tmpfs /run \
  --tmpfs /tmp \
  --tmpfs /mnt \
  --dir /mnt/scratch \
  --tmpfs /mnt/other \
  --dir /mnt/out \
  --bind "$OUT" /mnt/out \
  --tmpfs /DATA \
  --tmpfs /var/www/html \
  ${EXTRA[@]+"${EXTRA[@]}"} \
  --setenv HRP_CONTAINED 1 \
  --setenv HRP_INSTALL 1 \
  --setenv HRP_SCRATCH /mnt/scratch \
  --setenv HRP_OTHER /mnt/other \
  -- /bin/bash -c "$INSIDE" contained-out "$@"
