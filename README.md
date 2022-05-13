# WP Docker Local

Docker-based WordPress Development Environment

## Prerequisites

1. Docker / Docker for Mac
2. [DIP](https://github.com/bibendi/dip) - Make sure the `dip` command is available in your Terminal, cmd, etc.
3. [Mutagen](https://mutagen.io/documentation/introduction/installation) and [Mutagen-compose](https://github.com/mutagen-io/mutagen-compose#installation) (optional)

## Installation

1. Clone this repo to your file system.
2. cd into the project and clone wapu

```bash
cd wp-docker-dev-env && git clone git@gitlab.peytz.dk:wp/wapu.git`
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

## To-do

Add a **What's included?** to describe all services.


A few more words about DIP and why it's useful.


Known issues?

---

This is heavily based on the work of JVN (https://gitlab.peytz.dk/wp/toolbox/wp-docker-local)
