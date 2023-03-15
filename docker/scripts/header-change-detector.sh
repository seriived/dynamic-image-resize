#!/bin/bash
#
# Author: [Your Name Here]
# Description: This script monitors a given URL header every 10 seconds and returns success if the header changes.
#

# Check that the URL argument was provided
if [ $# -lt 1 ]; then
  echo "Usage: $0 <url> [header]"
  exit 1
fi

# Get the URL and header to monitor from the command-line arguments
URL=$1
HEADER=${2:-x-app-release}

# Store the initial header value
last_header="$(curl -sI $URL | grep $HEADER | tr -d '\r')"

# Set the maximum number of checks to 20
MAX_CHECKS=60
WAITTIME=10
TOTAL_TIME=$MAX_CHECKS*$WAITTIME/60

# Initialize the counter to zero
count=0

# Check the header value every 10 seconds, up to 20 times
while [ $count -lt $MAX_CHECKS ]; do
  # Get the current header value
  current_header="$(curl -sI -H 'Cache-Control: no-cache' -H 'Pragma: no-cache' $URL | grep $HEADER | tr -d '\r')"
  echo "current value of $HEADER: $current_header"
  # If the header value has changed, return success
  if [ "$last_header" != "$current_header" ]; then
    echo "Header has changed: $current_header"
    exit 0
  fi

  # Increment the counter
  count=$((count+1))

  # Wait for 10 seconds before checking again
  sleep 10

done

# If the script reaches this point, the header has not changed after 20 checks

echo "Header has not changed after $TOTAL_TIME minutes"
exit 1
