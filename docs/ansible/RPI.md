# Raspberry Pi playbooks

Two playbooks configure Raspberry Pi systems. Both connect as user `pi` and use
`sudo`. Run them from the `ansible/` folder.

Common steps of both playbooks:

* Set the timezone to UTC
* Set the hostname to `fqdn`
* Write `/etc/network/interfaces` from a template
* Update the apt cache and upgrade all packages
* Install the packages in `apt` (entries with `stage` first, the rest later, `localapt` is added to the first set)
* Run `raspi-config nonint` for each `raspiconfig` entry
* Install the `pip3` packages
* Create the `paths.files` and `paths.node/lib/flows` directories
* Install `node-red` and the `npm` packages, and run the node-red service as `root`
* Enable the `sysdservices` systemd services

## playbooks/rpi-targets.yml

Configures a Raspberry Pi to act as a target without docker.

```sh
ansible-playbook playbooks/rpi-targets.yml -i inventories/targets
```

* Hosts: group `rpi`
* Network template: `templates/etc_network_interfaces.j2`
* Adds apt keys (`aptKeys`) and repositories (`aptRepos`)
* Runs `files/update-nodejs-and-nodered` when `NODERED` is defined. The script is not part of the repository
* Creates the groups and users from `DETAILS` (entries with `module: user`)
* Copies `synchronize` entries with rsync and sets their ownership (tag `synchronize`)
* Creates the treasure files from `ETSCTF_TREASURES` (tag `treasures`): `path` + `code`, or `fullpath` with `content`, and replaces the `replace` placeholders in `file` with `ETSCTF_<code>`
* Writes `RAW_CONFS` files, `INI_FILES` entries (tag `ini`) and `templates`
* Applies `BUILD_COMMANDS` (`replace`, `lineinfile`, `exec`, tag `exec`)
* Sets `sshkeys` as authorized keys

Tags: `upgrade`, `node-red`, `synchronize`, `treasures`, `ini`, `exec`.

## runonce/rpi-model.yml

Configures a Raspberry Pi to act as the electronics controller of a model (for
example a smart city model).

```sh
ansible-playbook runonce/rpi-model.yml -i inventories/targets
```

* Hosts: group `rpi-model`
* Network template: `templates/rpi_etc_network_interfaces.j2`. The template is not part of the repository
* Reboots the system when the package upgrade changed something and waits for it to return
* Installs `pip` and the `pip` packages
* Copies the electronics control scripts and the custom node packages, installs the `npm`, `npmglobalunsaferoot` and `npmtgz` packages
* Patches `Pi7SegPy`
* Copies the node-red `settings.js`, `package.json` and flows
* Reboots at the end to bring up all services
