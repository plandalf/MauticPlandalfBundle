#!/bin/sh
set -eu
cd "$(dirname "$0")"
mkdir -p .sandbox dist
dir=$(mktemp -d .sandbox/package.XXXXXX)
trap 'rm -rf "$dir"' EXIT
mkdir "$dir/MauticPlandalfBundle"
cp -R Assets Config DependencyInjection EventSubscriber Form Translations *.php composer.json README.md LICENSE CHANGELOG.md logo.png "$dir/MauticPlandalfBundle/"
(cd "$dir" && zip -Xqr release.zip MauticPlandalfBundle)
mv "$dir/release.zip" dist/MauticPlandalfBundle-1.0.0.zip
