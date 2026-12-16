# Playbooks (ansible/playbooks/)

Run all playbooks from the `ansible/` folder. `build-images.yml`,
`build-squash.yml` and `run-images.yml` build their paths from the current
folder (`$PWD`).

All of them run with `connection: local` and one host at a time (`serial: 1`).

## Variables used

Defined in `inventories/targets/group_vars/all.yml` and the target `host_vars`.

* `DOCKER_REGISTRY` Registry host and port, for example `registry.example.com:5000`
* `DOCKER_REPOSITORY` Repository name under the registry
* `BUILDER` Host that runs the docker build. Not set in the shipped inventories, `build-squash.yml` defaults to `localhost`
* `TOKEN` Backend user access token used by the feed playbooks
* `mui.URL` Base URL of the backend. Set it with the `MUI_URL` variable, for example `-e MUI_URL=https://mui.example.com`
* `container` The target container definition (`image`, `tag`, `build`, `buildargs`, `networks`, `dns_servers`, `env`, `volumes`, `hostname`, `domainname`, `dns`)

## build-images.yml

Builds, tags and pushes the target images to the registry.

```sh
ansible-playbook playbooks/build-images.yml -i inventories/targets
```

* Hosts: `targets`
* Builds only hosts that define `container.build` (the folder name under `Dockerfiles/`)
* Image name: `{{DOCKER_REGISTRY}}/{{DOCKER_REPOSITORY}}/{{container.image|lower}}:{{container.tag|default('latest')}}`
* Runs on `BUILDER` through `delegate_to`
* Always builds with `nocache: yes` and `pull: no`

Optional variables:

* `force_push` Push after build (default `yes`)
* `force_build` Rebuild an existing image (default `no`)
* `dockerfiles_path` Folder holding the target folders (default `Dockerfiles`)

```sh
ansible-playbook playbooks/build-images.yml -i inventories/targets -e force_build=yes --limit example
```

## build-squash.yml

Builds a squashed image with the `docker` command, pushes it and removes the
local image.

```sh
ansible-playbook playbooks/build-squash.yml -i inventories/targets
```

* Hosts: `all`
* Runs `docker build --rm --force-rm --squash -q --no-cache` in the target folder, with every `container.buildargs` entry passed as `--build-arg`
* Runs on `BUILDER` (default `localhost`)

Tags, to run one stage only:

* `build` Build the image
* `push` Push to the registry
* `rmi` Remove the local image

```sh
ansible-playbook playbooks/build-squash.yml -i inventories/targets --tags push
```

## run-images.yml

Starts the target containers locally from the images in the registry.

```sh
ansible-playbook playbooks/run-images.yml -i inventories/targets
```

* Hosts: `targets`
* Container name is the target `hostname`, image is `{{DOCKER_REGISTRY}}/{{DOCKER_REPOSITORY}}/{{container.name|lower}}`
* Restart policy `unless-stopped`
* Passes `container.volumes`, `hostname`, `domainname`, `dns` and `env` when defined

## feed-challenges.yml

Submits challenges (question and answer format) to the backend.

```sh
ansible-playbook playbooks/feed-challenges.yml -i inventories/challenges
```

* Hosts: `all`
* Calls `restapi/challenge/create-bundle` (expects HTTP 201)
* Required host variables: `name`, `category`, `difficulty`, `player_type`, `description`, `questions`
* Optional host variables: `author`, `icon`, `public` (default 1), `active` (default 1), `timer` (default 1), `filename`
* When the challenge defines `filename`, the file is uploaded with `restapi/challenge/upload` (tag `upload`)

See `examples/simple-challenge.yml` and `examples/advanced-challenge.yml` for
the host variable format.

## feed-targets.yml

Submits the targets and all their related data to the backend.

```sh
ansible-playbook playbooks/feed-targets.yml -i inventories/targets
```

* Hosts: `all`
* Looks up the target by IP (`restapi/target/get-by-ip`), and creates it only when it does not exist
* Set `-e DEBUG=1` to print the lookup result

For each target the playbook creates, when the matching variable is defined:

* The target (`restapi/target/create`). Targets with `scheduled_at` are created inactive in `powerup` status
* The target without a container (when `container` is not defined)
* Network membership (`network`)
* Metadata (`metadata`)
* On demand settings (`TargetOndemand`)
* Network target schedule (`NetworkTargetSchedule`)
* Target variables (`container.env`)
* Findings (`ETSCTF_FINDINGS`)
* Treasures with hints (`ETSCTF_TREASURES`)

Every request task carries the tag `UI`.
