# WP Docker Local

Docker-based WordPress Development Environment.

## Documentation

See [Docker in the WordPress-space in Confluence](https://peytzco.atlassian.net/wiki/spaces/WORDPRESS/pages/75366816/Docker).

## Prerequisites

- Docker / Docker for Mac
- Ruby
- WSL2 (Windows only)
    

**Check if Ruby is installed (run in terminal)**

```bash
ruby --version      # Should output a version number
$ gem               # Should output the "Help"-screen: "RubyGems is a ..."
```

### Installing Ruby

**Mac**

Ruby should already be installed.

**Linux / Windows (WSL2)**

You can easily install Ruby (if it's not already) using your distribution's package manager:

```
## On Ubuntu, Debian
sudo apt-get update
sudo apt install ruby-full

## CentOS, Fedora, RHEL
sudo yum install ruby
```


### Install DIP

[DIP](https://github.com/bibendi/dip) is a wrapper of `docker compose` which allows reusing compose configuration (parent directory) for multiple sub-projects (child directories) while providing an easy interface for defining commands on the host machine that are mapped to docker containers.  
This is very convenient for development purposes. DIP is distributed as a Ruby Gem.

**Install DIP**

```bash
gem install dip
```

*Note:* Depending how Ruby is installed on you system (Mac/Linux) you might need to prefix the gem command with `sudo` or use the [`--user-install`](https://guides.rubygems.org/faqs/#i-installed-gems-with---user-install-and-their-commands-are-not-available) flag.

**Ensure DIP is installed**

Just write the command: `dip` in the terminal, and it should output a help-screen.


### Verify prerequisites

At this point you should be able to execute the following commands in your Terminal/GIT-Bash.

```bash
## Docker compose version
docker-compose version
# Should oupt at least: Docker Compose version v2.4.1

## DIP version
dip version
# Should output at least: 7.3.1

## Mutagen version(s)
mutagen-compose version
# Should output something like this: 
# Mutagen version 0.14.0
# Compose version v2.4.1
# Docker version v20.10.12
```

---------------------

## Installation

**Note for WSL2 users:** All that follows implies you are in the WSL2 terminal (and not Git-bash or cmd).

### Ensure SSH-agent

Make sure [your ssh-agent is up and running](https://stackoverflow.com/questions/40549332/how-to-check-if-ssh-agent-is-already-running-in-bash) and you have your ssh key added at all times (with the `ssh-add`-command).

### Clone this repo

There is no requirement to where you put this. So just clone it to a place that makes sense in your local setup.

```
cd /the/directory/where/you/want/this/to/be (unless windows/wsl, then it should be wsl user-folder, eg cd ~ )
git clone git@gitlab.peytz.dk:wp/toolbox/wp-docker-dev-env.git
```

### .env-file

Copy `docker/.env.example`:

```
cp docker/.env.example docker/.env
```

Read the entire `docker/.env` and follow the comments.

### DNS mapping for `.test` domains

On Linux (not WSL2)/MacOS we can use `dnsmasq` with one-off configuration that will point all `.test` domains to `127.0.0.1` since that's where docker will expose our web service.

#### On MacOS (dnsmasq)

Run these lines in the terminal, one line after the next:

```
## Installing dnsmasq and configuring it
brew install dnsmasq
sudo cp -v $(brew --prefix dnsmasq)/homebrew.mxcl.dnsmasq.plist /Library/LaunchDaemons
sudo mkdir -vp /etc/resolver
sudo bash -c 'echo "nameserver 127.0.0.1" > /etc/resolver/test'
sudo mkdir -p $(brew --prefix)/etc/

## Making a dnsmasq.conf-file
# Note that between each of these lines, it'll say 'heredocd'. That's normal. This is just 
# a method to add several lines to one file in one go. 
cat > $(brew --prefix)/etc/dnsmasq.conf <<-EOF
listen-address=127.0.0.1
address=/.test/127.0.0.1
strict-order
EOF
# You can confirm that you did this right, by opening the file: `vim $(brew --prefix)/etc/dnsmasq.conf`
# And check that it looks right (the lines you added above are there).

# Stop and start the dnsmasq-service
sudo launchctl stop homebrew.mxcl.dnsmasq
sudo killall -HUP mDNSResponder
sudo launchctl start homebrew.mxcl.dnsmasq
```

#### On Windows (Acrylic)

On Windows you can use [Acrylic DNS Proxy](https://mayakron.altervista.org/support/acrylic/Home.htm) to accomplish the same.

In Acrylic config add:

```
127.0.0.1 *.test
```

#### Manual host management (just an option / FYI) 

In case that you can't get automatic DNS-management regarding these `.test`-domains to work, then you can also simply handling it yourself manually, for each project/app you're working on. 

You do this by adding the IP and the URL to your host file, like so:

```
echo "127.0.0.1 app-id.test" | sudo tee -a /etc/hosts
```

---------------------

## Usage
    

### Build the image

This is just required before the first-time use of the environment. It builds the base image.

```
dip build
```

This needs to be done:
 - Before first-time use
 - After applying updates to dockerfile.

### Provision tooling

Install additional tools (like wapu, coding-standards and phpcs):

```
dip provision
```

You can re-run the provision command periodically to keep them up to date.

### File structure

You should now have the following structure:

```
wp-docker-dev-env
├── coding-standards
├── docker
│   ├── .env
│   ├── etc
│   ├── Dockerfile
│   ├── compose.mutagen.yml
│   └── compose.yml
├── wapu
├── www
│   └── example
├── README.md
└── dip.yml
```

### Prepare for use

**Ensure SSH-agent**

Ensure your SSH agent has started and that your key is added.

```bash
ssh-add         
# You can check if you've already done it with the command: 
# ssh-add -l       
# ... It outputs your added keys.
```

### Get a project (box-deploy)

For this box-deploy, we'll use `mosaik`, which by default is a good project to play with.

#### Pull files, DB and everything for a project (`box-deploy`)

In the root of this project, execute this command: 

```
dip box-deploy mosaik 
```

and wait for the "box-deploy complete" message

#### Spin up Docker-containers for the project (`dip up -d`)

Run these commands one after the other.

```
cd www/mosaik        
dip up -d
```

#### Visit local version of the project

You should have a working local copy of mosaik here: <http://mosaik.test>

---

## CLI commands

DIP has built-in commands. We will cover only the most used ones. To list all DIP commands use `dip --help` or just `dip`.

```
dip compose                       # Wrapper for docker compose
dip compose up -d                 # Brings up the docker stack for active app.
dip compose --profile es up -d    # Bring up the docker stack and enables the `es` (ElasticSearch) profile to also fire the ElasticSearch and Kibana services.
dip compose down                  # Shuts down the whole docker stack.

```

`dip compose up` and `dip compose down` are also available as the shorter `dip up` and `dip down`. But you can't use them to provide additional compose flags and options, such as `--profile` for example.

### DIP Interactions

All common `composer`, `wp`, `wapu` and `make` commands are available as DIP interactions. Use `dip ls` to list all interactions and how they should be used.

**Examples**

```
dip ls                                                 # List all interactions

dip composer update
dip composer require wpackagist-plugin/wordpress-seo

dip wp --info
dip wp plugin list --status=active

dip wapu list
dip wapu db:update:local
dip wapu app:deploy -e stage --current-branch
dip sniff .
dip sniff fix .
```

## Enable ElasticSearch in an app

If you need ElasticSearch and Kibana in an app you are working on you need to
add the `COMPOSE_PROFILES` env var to the `dip.override.yml` file in app's so
so it looks like this:

```yml
environment:
  APP_ID: '<appname>'
  COMPOSE_PROFILES: 'es' # for multiple use commaseperated list without spaces. 'es,redis,imgproxy,blackfire'
```

You need to do `dip up` for this to take effect.  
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

 - <https://github.com/bibendi/dip>
 - <https://evilmartians.com/chronicles/ruby-on-whales-docker-for-ruby-rails-development>
 - <https://evilmartians.com/chronicles/reusable-development-containers-with-docker-compose-and-dip>
 - <https://github.com/bibendi/twinkle.js>
 - <https://github.com/bibendi/yt-graphql-react-event-booking-api>
 - <https://github.com/lewagon/rails-k8s-demo>
 - <https://github.com/bibendi/dip-example-rails>
 - <https://github.com/evilmartians/evil_chat>
 - <https://github.com/bibendi/schked>

---

## Origin

This is heavily based on the work of JVN (https://gitlab.peytz.dk/wp/toolbox/wp-docker-local)
