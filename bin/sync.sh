#!/usr/bin/env bash

set -euo pipefail

RELEASE_HOST=github.com
RELEASE_REPOSITORY=git@${RELEASE_HOST}:Twint-AG/twint-magento-extension.git

# Internal-only paths that must never reach the public GitHub mirror. These are
# also `export-ignore`d in .gitattributes (so they're absent from Composer dist
# archives), but a plain `git push` ignores export-ignore — hence the scrub below.
EXCLUDE_PATHS=(devbox docs zinfra infra Test)

# 'latest' stays on the 1.x line, as before the mirror had a branch per major.
# Only a 1.x release may move it. Every major gets its own branch.
if [[ ! "${CI_COMMIT_TAG}" =~ ^([0-9]+)\.[0-9]+\.[0-9]+ ]]; then
  echo "Cannot derive the major version from tag '${CI_COMMIT_TAG}'" >&2
  exit 1
fi
RELEASE_MAJOR="${BASH_REMATCH[1]}"
RELEASE_BRANCHES=("${RELEASE_MAJOR}.x")
if [[ "${RELEASE_MAJOR}" == "1" ]]; then
  RELEASE_BRANCHES+=("latest")
fi

echo "Syncing release ${CI_COMMIT_TAG}"

export GIT_COMMITTER_NAME="TWINT Release Bot"
export GIT_COMMITTER_EMAIL="plugin@twint.ch"
export GIT_AUTHOR_NAME="TWINT Release Bot"
export GIT_AUTHOR_EMAIL="plugin@twint.ch"

mkdir -p ~/.ssh
chmod 400 "${TWINT_GITHUB_DEPLOY_KEY}"
ssh-keyscan ${RELEASE_HOST} >> ~/.ssh/known_hosts

# Build a scrubbed commit to mirror: take HEAD's tree, drop the internal paths,
# and wrap it in a *parentless* commit. Parentless (orphan) is important — a
# commit that kept HEAD as a parent would still carry the internal files in the
# reachable history that gets pushed. A throwaway index keeps the real index/
# working tree untouched.
echo "Stripping internal paths from the GitHub mirror: ${EXCLUDE_PATHS[*]}"
TMP_INDEX="$(mktemp)"
GIT_INDEX_FILE="$TMP_INDEX" git read-tree HEAD
GIT_INDEX_FILE="$TMP_INDEX" git rm -r --cached --quiet --ignore-unmatch "${EXCLUDE_PATHS[@]}"
SCRUBBED_TREE="$(GIT_INDEX_FILE="$TMP_INDEX" git write-tree)"
rm -f "$TMP_INDEX"
SCRUBBED_COMMIT="$(git commit-tree "$SCRUBBED_TREE" -m "Release ${CI_COMMIT_TAG}")"

RELEASE_REFSPECS=()
for RELEASE_BRANCH in "${RELEASE_BRANCHES[@]}"; do
  RELEASE_REFSPECS+=("${SCRUBBED_COMMIT}:refs/heads/${RELEASE_BRANCH}")
done

# --atomic: if GitHub rejects one ref, no ref moves. A partial push could move
# a release branch to a commit without its tag.
GIT_SSH_COMMAND="ssh -i ${TWINT_GITHUB_DEPLOY_KEY}" \
  git push --atomic --force "${RELEASE_REPOSITORY}" \
    "${RELEASE_REFSPECS[@]}" "${SCRUBBED_COMMIT}:refs/tags/${CI_COMMIT_TAG}"
