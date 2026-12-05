#!/usr/bin/env bash
# Shared SSH transport for the laptop's Mini operations scripts.
garden_mini_ssh() {
  local ssh_options=(-o NumberOfPasswordPrompts=1)
  local ssh_exit

  # The Mini is key-only once harden-mini-ssh.sh has run. A password prompt
  # (for a Mini not yet switched) needs a terminal; batch mode still permits
  # SSH keys, while preventing repeated password failures in a tool runner.
  if [ ! -t 2 ]; then
    ssh_options+=(-o BatchMode=yes)
  fi

  if command ssh "${ssh_options[@]}" "$@"; then
    return 0
  else
    ssh_exit=$?
    if [ "$ssh_exit" -eq 255 ]; then
      echo "SSH could not connect or authenticate. Check Tailscale is on the Mini's network and your key works: ssh jdgs-mac-mini true (see DEPLOYMENT.md, Key-only SSH)." >&2
    fi
    return "$ssh_exit"
  fi
}
