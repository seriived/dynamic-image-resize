# WP Docker Local

Docker-based WordPress Development Environment

## Prerequisites

1. Docker / Docker for Mac
2. [DIP](https://github.com/bibendi/dip)
3. [Mutagen](https://mutagen.io/documentation/introduction/installation) (optional)

## Installation

1. Clone this repo to your file system.
2. cd into the project and clone wapu

   `cd wp-docker-local && git clone git@gitlab.peytz.dk:wp/wapu.git`

## Usage

### First-time image build

Before using the environment for the first time you need to build our base image.

    dip build
    
### Using Mutagen (optional)

If you are using an old intel Mac with MacOS < 12.3 you might benefit from using Mutagen as it offers better performance on the shared volumes and overall less CPU load.

1. Follow [Mutagen's installation instructions](https://github.com/mutagen-io/mutagen-compose).
2. You need to add `WP_DOCKER_USER_COMPOSE` and `DIP_COMPOSE_COMMAND` env variables to your system to let WP Docker Local aware of presence of Mutagen.
