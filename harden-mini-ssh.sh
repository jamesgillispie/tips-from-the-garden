#!/usr/bin/env bash
# Switch the Mac mini's SSH to key-only login. Run once from the laptop, in
# macOS Terminal, while Tailscale is connected to the Mini's network.
#
# Lockout safeguards:
#   1. Nothing on the Mini changes until key login is proven to work.
#   2. The change is a single drop-in file, validated with `sshd -t` and
#      checked with `sshd -T` before anything else happens.
#   3. A root timer on the Mini deletes the drop-in after ROLLBACK_SECS unless
#      this script confirms, over a fresh key-only connection, that keys still
#      work and passwords are refused.
#
# macOS starts a fresh sshd for every connection (launchd), so the change
# applies to new connections without a restart, and open sessions are unaffected.
set -euo pipefail

HOST=${MINI:-jdgs-mac-mini}
KEY="$HOME/.ssh/id_ed25519"
DROPIN=/etc/ssh/sshd_config.d/000-garden-key-only.conf
ROLLBACK_SECS=180
TOKEN="/tmp/garden-key-only-ok-$(openssl rand -hex 8)"

KEY_ONLY=(-o IdentitiesOnly=yes -i "$KEY" -o PubkeyAuthentication=yes
  -o PasswordAuthentication=no -o KbdInteractiveAuthentication=no
  -o PreferredAuthentications=publickey -o ConnectTimeout=10)
PASSWORD_PROBE=(-o PubkeyAuthentication=no
  -o PreferredAuthentications=password,keyboard-interactive
  -o BatchMode=yes -o ConnectTimeout=10)

say() { printf '\n==> %s\n' "$*"; }
die() { printf '\nSTOPPED: %s\n' "$*" >&2; exit 1; }

key_login_works() { ssh "${KEY_ONLY[@]}" -o BatchMode=yes "$HOST" true 2>/dev/null; }

[ -t 0 ] || die "run this in macOS Terminal (it needs your Mini password and sudo)."
[ -f "$KEY" ] && [ -f "$KEY.pub" ] || die "no key at $KEY. Create one with: ssh-keygen -t ed25519"

addr=$(ssh -G "$HOST" | awk '$1 == "hostname" {print $2}')
port=$(ssh -G "$HOST" | awk '$1 == "port" {print $2}')
say "Checking the Mini is reachable at $HOST ($addr:$port)"
nc -z -G 5 "$addr" "$port" 2>/dev/null \
  || die "can't reach $addr:$port. Switch Tailscale to the Mini's network and retry."

# --- 1. Make sure key login works before touching the server -----------------
if key_login_works; then
  say "Key login already works"
else
  say "Installing $KEY.pub on the Mini (enter the Mini password once)"
  ssh-copy-id -i "$KEY.pub" -o PubkeyAuthentication=no "$HOST"
  key_login_works || die "key login still fails after installing the key. Nothing on the Mini was changed."
  say "Key login works"
fi

# --- 2. Apply the drop-in, arm the rollback timer ----------------------------
remote=$(cat <<REMOTE
set -euo pipefail
grep -Eq '^[[:space:]]*Include[[:space:]]+/etc/ssh/sshd_config\.d/\*' /etc/ssh/sshd_config \
  || { echo "sshd_config does not include sshd_config.d; nothing changed."; exit 3; }
mkdir -p /etc/ssh/sshd_config.d
printf '%s\n' '# Key-only login. Added by harden-mini-ssh.sh; delete this file to restore passwords.' \
  'PasswordAuthentication no' 'KbdInteractiveAuthentication no' 'PubkeyAuthentication yes' \
  > "$DROPIN.new"
chmod 644 "$DROPIN.new"
mv "$DROPIN.new" "$DROPIN"
if ! /usr/sbin/sshd -t; then rm -f "$DROPIN"; echo "sshd -t rejected the config; removed it."; exit 4; fi
effective=\$(/usr/sbin/sshd -T 2>/dev/null | grep -Ec '^(passwordauthentication|kbdinteractiveauthentication) no\$' || true)
if [ "\$effective" != 2 ]; then rm -f "$DROPIN"; echo "Drop-in did not take effect (another setting wins); removed it."; exit 5; fi
( nohup /bin/sh -c 'sleep $ROLLBACK_SECS; if [ -f "$TOKEN" ]; then rm -f "$TOKEN"; else rm -f "$DROPIN"; logger "harden-mini-ssh: not confirmed, password login restored"; fi' </dev/null >/dev/null 2>&1 & )
echo "Drop-in applied; auto-rollback in $ROLLBACK_SECS s unless confirmed."
REMOTE
)
say "Applying key-only config on the Mini (sudo will ask for the Mini password)"
encoded=$(printf '%s' "$remote" | base64 | tr -d '\n')
ssh -t "${KEY_ONLY[@]}" "$HOST" "echo $encoded | base64 -D | sudo /bin/bash -s" \
  || die "the Mini rejected the change (see message above). Password login is unchanged."

# --- 3. Verify with fresh connections, then confirm --------------------------
say "Verifying with new connections"
key_login_works || die "key login failed after the change. The Mini restores password login within $ROLLBACK_SECS seconds; wait, then investigate."

probe=$(ssh "${PASSWORD_PROBE[@]}" "$HOST" true 2>&1 || true)
offered=$(printf '%s' "$probe" | sed -n 's/.*Permission denied (\(.*\)).*/\1/p')
case "$offered" in
  *password*|*keyboard-interactive*|"")
    die "the Mini still offers: '${offered:-unknown}'. Not confirming, so it rolls back within $ROLLBACK_SECS seconds." ;;
esac
ssh "${KEY_ONLY[@]}" -o BatchMode=yes "$HOST" "touch '$TOKEN'" \
  || die "couldn't confirm the change. The Mini rolls back within $ROLLBACK_SECS seconds."
say "Confirmed: the Mini now offers only '$offered'. The rollback timer will stand down."

# --- 4. Point the laptop's SSH alias at the key ------------------------------
cfg="$HOME/.ssh/config"
if grep -q "^Host $HOST\$" "$cfg" 2>/dev/null; then
  cp "$cfg" "$cfg.bak-$(date +%Y%m%d%H%M%S)"
  HOST="$HOST" KEY="$KEY" perl -0pi -e '
    s{(^Host \Q$ENV{HOST}\E\n)((?:[ \t]+\S.*(?:\n|\z))*)}{
      my ($h, $b) = ($1, $2);
      $b =~ s/^[ \t]+(PubkeyAuthentication|PreferredAuthentications|PasswordAuthentication|IdentityFile)\b.*(?:\n|\z)//mig;
      $b .= "\n" if length($b) && $b !~ /\n\z/;
      "$h$b    IdentityFile $ENV{KEY}\n    PubkeyAuthentication yes\n    PasswordAuthentication no\n"
    }me' "$cfg"
  ssh -o BatchMode=yes "$HOST" true \
    || die "updated $cfg but 'ssh $HOST' fails with it; restore the .bak copy next to it."
  say "Updated the $HOST entry in $cfg (backup saved alongside)"
fi

say "Done. To restore password login later: ssh $HOST 'sudo rm $DROPIN'"
