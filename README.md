# WP Docker Local

Docker-based WordPress Development Environment. Read more about [dip](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3934912514/Dip) and [local development in the WordPress department](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/75366816).

## Setup / Install our wp-docker-dev-env

### Prerequisites

- Docker / Docker for Mac
- WSL2 (Windows only)
- [Your ssh-agent is up and running](https://stackoverflow.com/questions/40549332/how-to-check-if-ssh-agent-is-already-running-in-bash). Remember to run `ssh-add`.

### Install DIP

[Ruby needs to be installed](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3934781443/Setup+ruby+to+install+dip) for this step.

```bash
gem install dip
```

_Note:_ Depending how Ruby is installed on you system (Mac/Linux) you might need to prefix the gem command with `sudo` or use the [`--user-install`](https://guides.rubygems.org/faqs/#i-installed-gems-with---user-install-and-their-commands-are-not-available) flag.

**Check that `dip` is installed**

`cd` into your `wp-docker-dev-env`-folder and write the command: `dip` in the terminal. That should output a help-screen.

### Clone this repo

There is no requirement to where you put this. Just clone it to a place that makes sense in your local setup.

```
cd /the/directory/where/you/want/this/to/be
git clone git@gitlab.peytz.dk:wp/toolbox/wp-docker-dev-env.git
```

### .env-file

Copy `docker/.env.example`: `cp docker/.env.example docker/.env`

Read the entire `docker/.env` and follow the comments.

### DNS mapping for `.test` domains

In order to get `.test`-domains to work, we recommend you to [setup dnsmasq](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3935207427/Dnsmasq+for+.test+domains). But you could also [just handle it manually](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3935207427/Dnsmasq+for+.test+domains#Alternative), by adding the domains to your hosts file manually.

### Build the WP-dev image

```bash
dip build         # Needs be to done before first-time use or after changing dockerfile
dip provision     # Install additional tools (like wapu, coding-standards and phpcs). Re-run periodically to keep updated
```

### File structure

You should now have the following structure:

```
wp-docker-dev-env
├── coding-standards
├── docker
│   ├── .env
│   ├── etc
│   ├── Dockerfile
│   └── compose.yml
├── wapu
├── www
│   └── example
├── README.md
└── dip.yml
```

## Usage

Now your setup is done. Here is an overview of the most commonly used command (read more details further down):

- `dip up -d` -> Starts the docker setup for a project. Do this in the root of the project!!
- `dip box-deploy` -> Read below. It does A LOT of things.
- `dip wapu` -> Runs `wapu` in a docker-container. Pretty smart!
- `dip composer update` -> Installs composer-dependencies in the docker-setup (ensuring the PHP-version is right).

Ensure you have run: [`ssh-add` and added your ssh-keys](https://gitlab.peytz.dk/wp/toolbox/wp-docker-dev-env), before doing anything that involves Gitlab.

## `box-deploy` -> Get a project

This will 'box-deploy' the application called: [mosaik](https://gitlab.peytz.dk/wp/apps/mosaik). [Read what mosaik is here](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/224919553/Mosaik).

```
dip box-deploy mosaik
```

**What this does:**

- Pulls files from Gitlab
- Get the latest database from product
- Runs the local-setup make-target (runs search-replaces and all that).

... This command may take a LOOONG time (5-10-30 minutes).

#### `dip up -d` -> Start the docker-setup (like `docker-compose up -d`)

Run these commands one after the other.

```
cd www/mosaik
dip up -d
```

You should have a working local copy of mosaik here: <http://mosaik.test>

## CLI commands

DIP has many built-in commands. Read about them in either of these places:

- [Our dip documentation](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3934912514/Dip)
- By writing: `dip --help`
- [Or in dip's own documentation]()

### DIP Interactions

All common `composer`, `wp`, `wapu` and `make` commands are available as DIP interactions.  
Use `dip ls` to list all interactions and how they should be used.

Read more about this in [Peytz' dip documentation](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3934912514/Dip).

## Change PHP version for an APP

You are able to change the default PHP version on a per-app basis.  
You do this by adding: `PHP_VERSION` to the `environment` list in app's `dip.override.yml` file.

```yml
environment:
  APP_ID: "example"
  PHP_VERSION: 8.1
```

All recent php versions are supported as long as a docker image exists for it. To ensure the desired version can be used just try to pull the image on the CLI.

```sh
docker image pull php:8.0.13-apache
```

After adding `PHP_VERSION`, you have to run: `dip build` once in app's directory to compile the new image.  
Switching to other apps will effectively restore the default PHP version after a `dip up`.

## Other Peytz dip-guides

- [Enable ElasticSearch in an app](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3935174658/Enable+Elastic+Search+on+an+app+in+dip)

## References

- <https://github.com/bibendi/dip>
- <https://evilmartians.com/chronicles/ruby-on-whales-docker-for-ruby-rails-development>
- <https://evilmartians.com/chronicles/reusable-development-containers-with-docker-compose-and-dip>
- <https://github.com/bibendi/twinkle.js>
- <https://github.com/bibendi/yt-graphql-react-event-booking-api>
- <https://github.com/lewagon/rails-k8s-demo>
- <https://github.com/bibendi/dip-example-rails>
- <https://github.com/evilmartians/evil_chat>
- <https://github.com/bibendi/schked>

..
