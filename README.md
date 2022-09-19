# WP Docker Local

Docker-based WordPress Development Environment

## Prerequisites

1. Docker / Docker for Mac
2. Ruby
3. WSL2 (Windows only)
    
Check if you have Ruby installed. In your terminal you should be able to execute:

```bash
$ ruby --version
$ gem
```

### Installing Ruby

**Mac**

Ruby should already be installed.

**Linux / Windows (WSL2)**

You can easily install Ruby (if it's not already) using your distribution's package manager:

Ubuntu, Debian

    $ sudo apt install ruby-full

CentOS, Fedora, RHEL

    $ sudo yum install ruby

3. [DIP](https://github.com/bibendi/dip)

DIP is a wrapper of `docker compose` which allows reusing one compose configuration (parent directory) for multiple sub-projects (child directories) while providing us with easy interface to define commands on the host machine that are mapped to docker containers which is very convenient for development purposes. DIP is distributed as a Ruby Gem.



```bash
$ gem install dip
```


Depending how Ruby is installed on you system (Mac/Linux) you might need to prefix the gem command with `sudo` or use the [`--user-install`](https://guides.rubygems.org/faqs/#i-installed-gems-with---user-install-and-their-commands-are-not-available) flag.

Make sure the `dip` command is available in your Terminal, GIT-bash, etc.

5. (DEPRECATED) [Mutagen](https://mutagen.io/documentation/introduction/installation) and [Mutagen-compose](https://github.com/mutagen-io/mutagen-compose#installation)

Follow Mutagen's installation instructions.

### Verify prerequisites

At this point you should be able to execute the following commands in your Terminal/GIT-Bash.

```bash
$ docker compose version
Docker Compose version v2.4.1

$ dip version
7.3.1

# if using mutagen
$ mutagen-compose version
Mutagen version 0.14.0
Compose version v2.4.1
Docker version v20.10.12
```

If this is not the case then your `$PATH` is not up to date.

## Installation

Note for WSL2 users: All that follows implies you are in the WSL2 terminal and not Git-bash or cmd.

First of all, make sure your ssh-agent is up and running and you have your ssh key added at all times.

Start by cloning this repo to your file system.

### .env-file (important!)

Create a `docker/.env` from `docker/.env.example`. 

[Update your GITLAB_TOKEN](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/3272212481/SSH+access+and+permissions#Generate-a-new-Gitlab-token) and `PCO_USER` (your company initials) environmental variables.

Example (for fictional user: `abc@peytz.dk`):

```
PCO_USER=abc
GITLAB_TOKEN=dka-Tsdkdf9FLLaYpLMX
```

### SSH Forwarding on MacOS (Docker for Mac) and Linux using Docker for Desktop

**Docker for Mac** and **Docker for Desktop in Linux** automatically exposes your ssh-agent in `/run/host-services/ssh-auth.sock` but you need to explicitly enable this behavior by uncommenting those lines in your `.env` file.

### DNS mapping for `.test` domains

On Linux (not WSL2)/MacOS we can leverage `dnsmasq` with one-off configuration that will point all `.test` domains to `127.0.0.1` since that's where docker will expose our web service.

#### dnsmasq on MacOS using brew

    brew install dnsmasq
    sudo cp -v $(brew --prefix dnsmasq)/homebrew.mxcl.dnsmasq.plist /Library/LaunchDaemons
    sudo mkdir -vp /etc/resolver
    sudo bash -c 'echo "nameserver 127.0.0.1" > /etc/resolver/test'
    sudo mkdir -p $(brew --prefix)/etc/
    
    cat > $(brew --prefix)/etc/dnsmasq.conf <<-EOF
    listen-address=127.0.0.1
    address=/.test/127.0.0.1
    strict-order
    EOF
    
    sudo launchctl stop homebrew.mxcl.dnsmasq
    sudo killall -HUP mDNSResponder
    sudo launchctl start homebrew.mxcl.dnsmasq

On Windows you can use [Acrylic DNS Proxy](https://mayakron.altervista.org/support/acrylic/Home.htm) to accomplish the same.

In Acrylic config add

    127.0.0.1 *.test
    
#### Manual hosts management

Managing hosts manually requires you to update hosts file for every app. Example for Linux/MacOS

    echo "127.0.0.1 app-id.test" | sudo tee -a /etc/hosts

### (DEPRECATED) Mutagen

If you are using an old intel Mac with MacOS < 12.3 you might benefit from using Mutagen as it offers better performance on the shared volumes and overall less CPU load. MacOS >= 12.3 users should enable **VirtioFS accelerated directory sharing** instead. This can be done in *Docker for Mac > Settings > Experimental features*.

1. Follow [Mutagen's installation instructions](https://github.com/mutagen-io/mutagen-compose).
2. You need to add `WP_DOCKER_USER_COMPOSE` and `DIP_COMPOSE_COMMAND` env variables to your system to let WP Docker Local aware of presence of Mutagen.

For instance in recent MacOS versions you need to update your `.zshrc` file by adding:

```bash
export WP_DOCKER_USER_COMPOSE=mutagen
export DIP_COMPOSE_COMMAND=mutagen-compose
```
## Usage
    

### First-time image build

Before using the environment for the first time you need to build our base image.

    $ dip build
    
This needs to be done once or after applying updates to dockerfile.

### Provision tooling

Next we need to install some additional tools like wapu, coding-standards and phpcs

    $ dip provision

You can re-run the provision command periodically to keep them up to date.
### File structure

At this point you should have the following structure:

    wp-docker-dev-env
    ├── coding-standards
    ├── docker
    │   ├── .env
    │   ├── etc
    │   ├── Dockerfile
    │   ├── compose.mutagen.yml
    │   └── compose.yml
    ├── wapu
    ├── www
    │   └── example
    ├── README.md
    └── dip.yml

### Box-deploying and running an APP

If you have used the vagrant wp-dev-box before then you should be familiar the the `box-deploy` command. It has been ported to this docker setup.
Before proceeding ensure your SSH agent has started and that your key is added.

```bash
$ ssh-add -l
```

The command above should show your key(s). If this is not the case please setup your ssh-agent. It will be shared with all services that need authorization for gitlab, pcotool, etc.

1. Within `wp-docker-dev-env` folder execute `$ dip box-deploy APP_ID` and wait for the "box-deploy complete" message
2. cd into your app directory.
3. run `$ dip up -d` command and wait for all containers to start.

If everything worked you should have a working local copy of the APP at http://app-id.test.

## Using the CLI commands

DIP has built-in commands. We will cover only the most used ones. To list all DIP commands use `dip --help` or just `dip`.

```sh
dip compose
```

This is a wrapper of `docker compose` (previously `docker-compose`). Think of it as drop-in replacement of `docker compose` within our setup.

Here are some examples you will end up using more frequently:

```sh
dip compose up -d
```

Brings up the docker stack for active app.

```sh
dip compose --profile es up -d
```

Bring up the docker stack and enables the `es` (ElasticSearch) profile to also fire the ElasticSearch and Kibana services.

```sh
dip compose down
```

Shuts down the whole docker stack.

`dip compose up` and `dip compose down` are also available as the shorter `dip up` and `dip down` but you can't use them to provide additional compose flags and options like `--profile` for example.

### DIP Interactions

All common `composer`, `wp`, `wapu` and `make` commands are available as DIP interactions. Use `dip ls` to list all interactions and how they should be used.

Here are some of them:
    
    $ dip composer update
    $ dip composer require wpackagist-plugin/wordpress-seo
    
    $ dip wp --info
    $ dip wp plugin list --status=active
    
    $ dip wapu list
    $ dip wapu db:update:local
    $ dip wapu app:deploy -e stage --current-branch
    $ dip sniff .
    $ dip sniff fix .
    

```sh
dip ls
```

Lists all interactions.

## Enable ElasticSearch in an app

If you need ElasticSearch and Kibana in an app you are working on you need to
add the `COMPOSE_PROFILES` env var to the `dip.override.yml` file in app's so
so it looks like this:

```yml
environment:
  APP_ID: 'theappid'
  COMPOSE_PROFILES: 'es'
```

You need to do `$ dip up` for this to take effect.
Chances are you won't need to do this ever since fellow developer should have already done it and commited to app's repository.

Furthermore, you will need to add the following, in your `wp-config.php` under the section `if ( $env == 'dev' ) {`, for it to set the correct hostname.

```php
if ( getenv('WP_DOCKER_DEV') ) {
	define( 'EP_HOST', 'http://elasticsearch:9200' );
}
```

## Change PHP version for an APP

You are able to change the default PHP version on a per-app basis. To do that simply add `PHP_VERSION` to the `environment` list in app's `dip.override.yml` file.

```yml
environment:
  APP_ID: 'example'
  PHP_VERSION: 8.1
```

All recent php versions are supported as long as a docker image exists for it. To ensure the desired version can be used just try to pull the image on the CLI.

```sh
docker image pull php:8.0.13-apache
```

If the above command succeeds you should be able to use `8.0.13` for `PHP_VERSION`.

After adding `PHP_VERSION` make sure you run `dip build` once in app's directory to compile the new image. Switching to other apps will effectively restore the default PHP version after a `$ dip up`.

## Troubleshooting

Some common errors and what they mean.

    ERROR: The Compose file wp-docker-box/docker/compose.yml is invalid...

    Invalid top-level property "x-web-block". Valid top-level sections for this Compose file are: version, services, networks, volumes, and extensions starting with "x-".

You are using unsupported (old) `docker compose` version. Make sure your docker compose version is >= 2.0.

    'exec': No such file or directory - docker-compose --file wp-docker-dev-env/docker/compose.yml --project-name wp-dev-env build (Errno::ENOENT)

DIP will first try to use `docker compose` first, then `docker-compose`. If you are seeing this error then neither is available in your `$PATH`.


    WARN[0000] The "PWD" variable is not set. Defaulting to a blank string.
    
We rely on `$PWD` shell variable a lot but it could be lost if sudo is used to run the `dip` command (`$ sudo dip ...`). Don't use sudo.

---

## References

https://github.com/bibendi/dip

https://evilmartians.com/chronicles/ruby-on-whales-docker-for-ruby-rails-development

https://evilmartians.com/chronicles/reusable-development-containers-with-docker-compose-and-dip

https://github.com/bibendi/twinkle.js

https://github.com/bibendi/yt-graphql-react-event-booking-api

https://github.com/lewagon/rails-k8s-demo

https://github.com/bibendi/dip-example-rails

https://github.com/evilmartians/evil_chat

https://github.com/bibendi/schked

## To-do

Add a **What's included?** to describe all services.

---

This is heavily based on the work of JVN (https://gitlab.peytz.dk/wp/toolbox/wp-docker-local)
