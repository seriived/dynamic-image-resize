#!/bin/sh
touch $HOME/.profile
touch .test

grep -qxF '#wp-docker-dev-env-start' $HOME/.profile || sed -i '1s/^/#wp-docker-dev-env-start\n #wp-docker-dev-env-end\n/' $HOME/.profile


sed -i '/#wp-docker-dev-env-start/,/#wp-docker-dev-env-end/c\
#wp-docker-dev-env-start\
if [ -e $HOME/wp-docker-dev-env/.shared_bash_aliases ]; then\
    source $HOME/wp-docker-dev-env/.shared_bash_aliases\
fi \
#wp-docker-dev-env-end' $HOME/.profile

source $HOME/wp-docker-dev-env/.shared_bash_aliases
source $HOME/.profile