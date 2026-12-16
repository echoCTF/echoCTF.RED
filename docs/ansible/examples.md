# Examples

## Build target images
```sh
ansible-playbook playbooks/build-images.yml -i inventories/targets
# or
ansible-playbook playbooks/build-squash.yml -i inventories/targets
```

## Run target images locally
```sh
ansible-playbook playbooks/run-images.yml -i inventories/targets
```

## Feed mUI
**Feed Challenges**
```sh
ansible-playbook playbooks/feed-challenges.yml -i inventories/challenges
```

**Feed targets**
```sh
ansible-playbook playbooks/feed-targets.yml -i inventories/targets
```

## Maintenance
```sh
ansible-playbook maintenance/backup.yml -i inventories/servers --limit db
ansible-playbook maintenance/sync-github.yml -i inventories/servers --limit web
ansible-playbook maintenance/reboot.yml -i inventories/servers
ansible-playbook maintenance/authorized_keys.yml -i inventories/servers -e ssh_keys_source=~/.ssh/id_ed25519.pub
```

## Generators
```sh
ansible-playbook generators/sshkey_scan.yml -i inventories/servers
ansible-playbook generators/target-dns2sql.yml -i inventories/targets
```

See [PLAYBOOKS.md](PLAYBOOKS.md), [MAINTENANCE.md](MAINTENANCE.md) and [GENERATORS.md](GENERATORS.md) for details.
