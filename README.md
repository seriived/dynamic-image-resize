# WP Docker Local

Docker-based WordPress Development Environment

## Prerequisites

1. Docker / Docker for Mac
2. Ruby
    
Check if you have Ruby installed. In your terminal you should be able to execute:

```bash
$ ruby --version
$ gem
```

### Installing Ruby

**Mac**

Ruby should already be installed.

**Windows**

You can use [winget](https://github.com/microsoft/winget-cli) (official package manager for Windows). Check if you have it on your system:

    $ winget --version

To use `winget` in GIT-Bash you need to create the following alias in your `~/.bash_profile`. Otherwise you might be getting `"Permission denied"` errors.


```bash
alias winget="winpty winget"
```

```bash
$ winget install -e --id RubyInstallerTeam.Ruby
```

Alternatively you could just go to [ruby installer website](https://rubyinstaller.org/), download the Windows Installer and install it manually.

Make sure `gem` is in your `$PATH`. If it's not try restaring your PC.

If for some reason you still don't have the `gem` executable in your `$PATH` you can try adding it manually. First you need to figure what Ruby install dir is. Default install dir looks like that:

    C:\Ruby31-x64\bin

Within `$PATH` variable it should be present in the following format `/c/Ruby31-x64/bin`. Add the following line to your `~/.bashrc`

    export PATH="/c/Ruby31-x64/bin:$PATH"

**Linux**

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

Depending how Ruby is installed on you system (Mac/Linux) you might need to prefix the gem command with `sudo`.

Make sure the `dip` command is available in your Terminal, GIT-bash, etc.

4. Add `GITLAB_TOKEN` env variable

```bash
# Bash/GIT-Bash
echo 'export GITLAB_TOKEN="<token>"' >> ~/.bashrc

# Zsh
echo 'export GITLAB_TOKEN="<token>"' >> ~/.zshrc
```

Restart your terminal/GIT-Bash

5. [Mutagen](https://mutagen.io/documentation/introduction/installation) and [Mutagen-compose](https://github.com/mutagen-io/mutagen-compose#installation) (optional)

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

If this is not the case then your `$PATH` is not up to date. On Windows try logging in and out or even restaring your PC.

## Installation

1. Clone this repo to your file system.
2. cd into the project and clone wapu

```bash
cd wp-docker-dev-env && git clone git@gitlab.peytz.dk:wp/wapu.git
chmod +x ./wapu/wapu
```


### Mutagen (optional)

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
    
This needs to be done once or after applying updates.

### File structure

At this point you should have the following structure:

    wp-docker-dev-env
    ├── docker
    │   ├── etc
    │   ├── Dockerfile
    │   ├── compose.mutagen.yml
    │   └── compose.yml
    ├── wapu
    ├── www
    │   └── example
    ├── README.md
    └── dip.yml

### Running an APP

1. cd into the `www` folder
2. Clone your app.
3. (Temp) Copy `www/example/dip.override.yml` to the newly cloned app's folder and update `APP_ID` to match the actual app's ID.
4. (Temp) Update app's `DB_HOST` constant in `frontend/wp-config.php` file to look this this (inside the Local section)

```php
  	define( 'DB_HOST',     getenv('WP_DOCKER_DEV') ? 'mysql.localhost' : 'localhost' );
```

You are ready to fire the docker dev stack. Ensure your SSH agent has started and that your key is added.

```bash
$ ssh-add -l
```
The command above should show your key(s). If this is not the case please setup your ssh-agent. It will be shared with all services that need authorization for gitlab, pcotool, etc.

1. cd into your app directory.
2. run `$ dip up -d` command and wait for all containers to start.
3. run `$ dip composer update` to install all composer dependencies

At this point you should be able to access your app at http://app-id.test and see an "Can’t select database" error.

4. Create app's database using wp-cli

```bash
$ dip wp db create
```

5. Use wapu to "refresh" your local app from production (or stage)

```bash
$ dip wapu app:refresh
```

If everything worked you should have a working local copy of the APP at http://app-id.test.

## Using the CLI commands:

All common `composer`, `wp` and `wapu` commands should work when prefixed with `dip`

    
    $ dip composer update
    $ dip composer require wpackagist-plugin/wordpress-seo
    
    $ dip wp --info
    $ dip wp plugin list --status=active
    
    $ dip wapu list
    $ dip wapu db:update:local
    $ dip wapu app:deploy -e stage --current-branch


Additionally box-deploy command is recreated:

    $ dip box-deploy mosaik
    
This will clone the repo into the `www` folder, create the `dip.override.yml` file, update the `DB_HOST` constant in `wp-config.php`, create and will pull fresh database from production using WAPU. 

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

## To-do

Add a **What's included?** to describe all services.


A few more words about DIP and why it's useful.


Known issues?

---

This is heavily based on the work of JVN (https://gitlab.peytz.dk/wp/toolbox/wp-docker-local)
