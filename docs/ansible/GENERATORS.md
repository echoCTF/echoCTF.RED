# Generators (ansible/generators/)

Playbooks that generate files from the target, docker and challenge inventory
data. Run them from the `ansible/` folder.

## gensql.yml

Renders `templates/target.sql.j2` for every host to `/tmp/<hostname>.sql`.

```sh
ansible-playbook generators/gensql.yml -i inventories/targets
```

* Hosts: `all`, local, one host at a time, sorted
* The template `templates/target.sql.j2` is not part of the repository, create it before running

## passwords-challenge.yml

Renders `templates/passwords_challenge.yml` to `passwords_challenge.yml` in the
`ansible/` folder, once for the whole run (`run_once`). Use it to build a
password cracking challenge from the users defined in the targets.

```sh
ansible-playbook generators/passwords-challenge.yml -i inventories/targets
```

* Hosts: `targets`
* The template `templates/passwords_challenge.yml` is not part of the repository, create it before running

## sshkey_scan.yml

Appends the RSA host key of every inventory host to `~/.ssh/echoctf_known_hosts`.

```sh
ansible-playbook generators/sshkey_scan.yml -i inventories/servers
```

* Hosts: `all`, local
* Uses `ssh-keyscan -trsa` on `ansible_ssh_port` (default 22)

## target-dns2sql.yml

Generates the DNS records of the targets as SQL `INSERT` statements into
`files/dns-zones.sql`.

```sh
ansible-playbook generators/target-dns2sql.yml -i inventories/targets
```

* Hosts: `all`, local
* Forward zone (`domain_id` 1): an `A` record from `fqdn` to `ansible_host` and an `MX` record
* Reverse zone (`domain_id` 2, tag `REV`): a `PTR` record from the reverse IP to `fqdn`
* The `MX` content is the fixed value `mail.echocity-f.com`, edit the playbook to change it
* Uses the `ipaddr` filter
