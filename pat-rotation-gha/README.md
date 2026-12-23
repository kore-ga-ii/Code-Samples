# GitHub Personal Access Token Rotation

The specifics of how this is setup is [documented here](redacted).

## General Usage
* Make a branch and clone repo
* Create a yml file for your repository in the configuration directory
  * Make certain the secret name follows standards: A-Z a-z 0-9 and _'s only
* Push and create a PR
* Once merged your configured secret will be created or updated at next scheduled runtime. (approximately every 15 minutes)

### See Wiki for up to date details
