# Maintenance (ansible/maintenance/)

Playbooks for day to day operations. Run them from the `ansible/` folder and
select the systems with `-i` and `--limit`.

## Servers

* `authorized_keys.yml` Adds public keys to the `authorized_keys` of a user
* `backup.yml` Creates and fetches the backups defined for each host
* `etchosts.yml` Writes `/etc/hosts` from the `etchosts` variable
* `growfs.yml` Grows the root partition and filesystem of virtual machines
* `openbsd-kernel.yml` Switches between the `bsd.sp` and `bsd.mp` kernels
* `reboot.yml` Reboots the inventory hosts one by one
* `shutdown.yml` Powers off the inventory hosts one by one
* `sync-github.yml` Updates the deployed application from git
* `unbound.yml` Configures `unbound` with static entries for the inventory hosts
* `vpnsync.yml` Syncs `/etc/hosts` and the `registry_clients` PF table

## Docker servers

* `clean-dockers.yml` Removes all containers and images
* `containerd.yml` Sets the default registry mirror for containerd and dockerd

## Targets and platform

* `conductor-targets.yml` Writes the SNMP targets of the conductor
* `count-treasures.yml` Prints the number of treasures per target
* `targets_vultr_dns.yml` Creates Vultr DNS `A` records for the targets
* `password-change.yml` Changes the password of user `pi` on Raspberry Pi systems

## authorized_keys.yml

```sh
ansible-playbook maintenance/authorized_keys.yml -i inventories/servers -e ssh_keys_source=~/.ssh/id_ed25519.pub
ansible-playbook maintenance/authorized_keys.yml -i inventories/servers -e ssh_keys_source=https://github.com/USER.keys -e target_user=sysadmin
```

* `ssh_keys_source` Required. A file path or an `http(s)` URL
* `target_user` User that receives the keys (default `root`)
* Keys are added to the existing ones. To replace them, uncomment `exclusive: true` in the playbook

## backup.yml

```sh
ansible-playbook maintenance/backup.yml -i inventories/servers --limit db
```

Per host variables (see `inventories/servers/host_vars/db.yml`):

* `pre_backups` Commands to run first, for example a database dump
* `backups` List of `{ tgz: <archive>, src: <path> }`. Entries without `src` are fetched only

Archives are created with `tar zcpf`, fetched to `backups/<host>-<YYYYMMDD>-<archive>` and removed from the host.

## etchosts.yml

```sh
ansible-playbook maintenance/etchosts.yml -i inventories/servers
```

Replaces `/etc/hosts` with the `etchosts` variable (see `inventories/servers/group_vars/dockers.yml`). Hosts without it are skipped.

## growfs.yml

Grows the first partition of `/dev/vda` to fill the disk, keeps the swap
partition at the end and runs `resize2fs`.

```sh
ANSIBLE_CALLBACKS_ENABLED=community.general.log_plays ANSIBLE_LOG_FOLDER=logs/grow-root-$(date +%F-%H%M) \
  ansible-playbook maintenance/growfs.yml -i inventories/servers
```

* Hosts: group `int`
* Saves the partition table to `/root/vda.sfdisk.bak` on the host and to `backups/`
* Skips the host when the partition is already at the wanted size
* Restores the old table when applying the new one fails
* On failure writes `/root/grow-root.FAILED` on the host

## reboot.yml

```sh
ansible-playbook maintenance/reboot.yml -i inventories/servers
ansible-playbook maintenance/reboot.yml -i inventories/servers -e SKIP_REBOOT=1
```

* Reboots in inventory order, one host at a time
* `SKIP_REBOOT` Skips the reboot task
* Waits 50 seconds after each host, up to 80 seconds for the host to return

## shutdown.yml

```sh
ansible-playbook maintenance/shutdown.yml -i inventories/servers
```

Runs `halt -p` in inventory order, one host at a time. Unreachable hosts are ignored.

## sync-github.yml

```sh
ansible-playbook maintenance/sync-github.yml -i inventories/servers --limit web
```

Variables (see `inventories/servers/group_vars/all.yml` and `host_vars/mui.yml`):

* `GITHUB_REPO` Repository URL
* `GITHUB_REPO_BRANCH` Branch to deploy
* `REPO` Folder of the checkout
* `PRESERVE_PATHS` Untracked paths to keep when `git clean -fd` runs after an update
* `SERVICES` Services restarted with `rcctl restart` when the checkout changed

## unbound.yml

Writes `/var/unbound/etc/local-data.conf` and `unbound.conf`, validates them,
enables and restarts `unbound`. Run it against the host that runs unbound.

```sh
ansible-playbook maintenance/unbound.yml -i inventories/servers -i inventories/targets --limit vpn.mydomain
```

* Adds an `A` record for every host with `interconnect_interface_ip`
* Reads the `int` group of `../inventories/dockers/` with `ansible-inventory` (path set inside the playbook) and adds the `ipv4` and `fqdn` of each docker host
* Forwards all other queries to `8.8.8.8`

## vpnsync.yml

```sh
ansible-playbook maintenance/vpnsync.yml -i inventories/servers --limit vpn
```

Writes `/etc/hosts` from `etchosts`, writes `PF_TABLES.registry_clients` to `/etc/registry_clients.conf` and loads it into the `registry_clients` PF table.

## clean-dockers.yml

```sh
ansible-playbook maintenance/clean-dockers.yml -i inventories/servers --limit dockers
```

Connects as `sysadmin` with `sudo` and force removes all containers and images.

## containerd.yml

```sh
ansible-playbook maintenance/containerd.yml -i inventories/servers --limit dockers
```

When `DOCKER_REGISTRY` is defined, writes `certs.d/_default/hosts.toml` under `/etc/containerd` and `/etc/dockerd` pointing to `https://` followed by `DOCKER_REGISTRY[0]`.

## conductor-targets.yml

```sh
ansible-playbook maintenance/conductor-targets.yml -i inventories/servers
```

Writes `/etc/prometheus/targets/snmp.yml` on the `conductor` host with the
IPs of the groups `vpn`, `web`, `db` and `registry`. The IP is
`interconnect_interface_ip`, or the address of `registry_targets_cidr`.
Hosts that are in the current play are left out.

## count-treasures.yml

```sh
ansible-playbook maintenance/count-treasures.yml -i inventories/targets
```

Prints `<fqdn>:<number of ETSCTF_TREASURES>` for each target.

## targets_vultr_dns.yml

```sh
ansible-playbook maintenance/targets_vultr_dns.yml -i inventories/targets -e APIKEY=... -e DOMAIN=example.com
```

Creates an `A` record (TTL 300) per target, from the lower cased `hostname` to `ansible_host`. Requires the `vultr_dns_record` module.

## password-change.yml

Connects as `pi` and sets a new password for `pi`. Edit the `PASSWORD`
placeholder in the playbook first.

```sh
ansible-playbook maintenance/password-change.yml -i inventories/targets
```

## openbsd-kernel.yml

```sh
ansible-playbook maintenance/openbsd-kernel.yml -i inventories/servers --limit vpn
ansible-playbook maintenance/openbsd-kernel.yml -i inventories/servers --limit vpn -e kernel=sp
```

Stages the `mp` kernel (default) or the `sp` kernel with `-e kernel=sp`. A reboot is needed to use it.

## Task includes (maintenance/tasks/)

Task files meant to be included from other playbooks. They are not playbooks.

* `letsencrypt-lexicon.yml` Installs `lexicon`, a renewal post hook that copies the certificate to `/etc/nginx`, a sample Vultr DNS hook and the renewal policy. Needs `domain_name`, optionally `VULTR_TOKEN`
* `mariadb-connector-c.yml` Downloads and builds MariaDB Connector C. Runs only when `build_from_sources` is defined. Needs `versions.MARIADB_CONNECTOR`
* `memcached_functions_mysql.yml` Clones, builds and installs `memcached_functions_mysql`. Runs only when `build_from_sources` is defined. Needs `versions.AUTOCONF` and `versions.AUTOMAKE`
