#!/usr/bin/env bash
# Shared SSH transport for the laptop's Mini operations scripts.
garden_mini_ssh() {
  local ssh_options=(-o NumberOfPasswordPrompts=1)
  local ssh_exit

  # A password prompt needs a terminal. Batch mode still permits configured
  # SSH keys, while preventing repeated password failures in a tool runner.
  if [ ! -t 2 ]; then
    ssh_options+=(-o BatchMode=yes)
  fi

  if command ssh "${ssh_options[@]}" "$@"; then
    return 0
  else
    ssh_exit=$?
    if [ "$ssh_exit" -eq 255 ]; then
      echo "SSH could not connect or authenticate. For password login, run this command in macOS Terminal from the laptop project folder." >&2
    fi
    return "$ssh_exit"
  fi
}
