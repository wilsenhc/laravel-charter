CYAN='\033[0;36m'
LIGHT_CYAN='\033[1;36m'
BOLD='\033[1m'
NC='\033[0m'

echo ""
echo -e "${LIGHT_CYAN}  ____ _   _    _    ____ _____ _____ ____   ${NC}"
echo -e "${LIGHT_CYAN} / ___| | | |  / \  |  _ \_   _| ____|  _ \  ${NC}"
echo -e "${LIGHT_CYAN}| |   | |_| | / _ \ | |_) || | |  _| | |_) | ${NC}"
echo -e "${LIGHT_CYAN}| |___|  _  |/ ___ \|  _ < | | | |___|  _ <  ${NC}"
echo -e "${LIGHT_CYAN} \____|_| |_/_/   \_\_| \_\|_| |_____|_| \_\ ${NC}"
echo ""

set -eu

if ! command -v lerd >/dev/null 2>&1; then
    echo "Lerd 2.0 or newer is required. Install it from https://lerd.sh and try again."
    exit 1
fi

lerd_version="$(lerd --version 2>/dev/null | awk 'NR==1 {print $3}')"
lerd_major="${lerd_version%%.*}"

case "$lerd_major" in
    ''|*[!0-9]*)
        echo "Could not determine the Lerd version (found '${lerd_version:-unknown}'). Update Lerd with: lerd update"
        exit 1
        ;;
esac

if [ "$lerd_major" -lt 2 ]; then
    echo "Lerd 2.0 or newer is required (found ${lerd_version}). Update with: lerd update"
    exit 1
fi

lerd status >/dev/null 2>&1 || lerd start

# The Laravel CLI runs inside Lerd's PHP container through a Composer-global shim.
if ! command -v laravel >/dev/null 2>&1; then
    lerd composer global require laravel/installer --no-interaction < /dev/null
fi

if [ -e "{!! $name !!}" ]; then
    echo "The directory '{!! $name !!}' already exists. Remove it or choose another name."
    exit 1
fi

# Pin the PHP version the scaffold runs under, without touching the current directory.
scaffold_dir="$(mktemp -d "$PWD/.charter-scaffold.XXXXXX")"
trap 'rm -rf "$scaffold_dir"' EXIT INT TERM
printf '%s\n' "{!! $php !!}" > "$scaffold_dir/.php-version"

(
    cd "$scaffold_dir"
    set -- {!! $nameArg !!}
@if($featureFlags)
    set -- "$@" {!! $featureFlags !!}
@endif
@if($authorNameArg)
    set -- "$@" --author-name={!! $authorNameArg !!}
@endif
@if($authorEmailArg)
    set -- "$@" --author-email={!! $authorEmailArg !!}
@endif
@if($packageNameArg)
    set -- "$@" --package-name={!! $packageNameArg !!}
@endif
@if($packageNameHumanArg)
    set -- "$@" --package-name-human={!! $packageNameHumanArg !!}
@endif
@if($packageDescriptionArg)
    set -- "$@" --package-description={!! $packageDescriptionArg !!}
@endif
@if($vendorNamespaceArg)
    set -- "$@" --vendor-namespace={!! $vendorNamespaceArg !!}
@endif
@if($classNameArg)
    set -- "$@" --class-name={!! $classNameArg !!}
@endif
    laravel package "$@" --no-interaction < /dev/null
)

if [ ! -d "$scaffold_dir/{!! $name !!}" ]; then
    trap - EXIT INT TERM
    rm -rf "$scaffold_dir"
    echo ""
    echo -e "${BOLD}Package could not be created.${NC}"
    echo ""
    exit 1
fi

mv "$scaffold_dir/{!! $name !!}" "$PWD/{!! $name !!}"
trap - EXIT INT TERM
rm -rf "$scaffold_dir"
cd "{!! $name !!}"

if [ ! -f composer.json ]; then
    echo ""
    echo -e "${BOLD}Package may not have been created properly.${NC}"
    echo ""
fi

echo ""
echo -e "${LIGHT_CYAN}  ____ _   _    _    ____ _____ _____ ____   ${NC}"
echo -e "${LIGHT_CYAN} / ___| | | |  / \  |  _ \_   _| ____|  _ \  ${NC}"
echo -e "${LIGHT_CYAN}| |   | |_| | / _ \ | |_) || | |  _| | |_) | ${NC}"
echo -e "${LIGHT_CYAN}| |___|  _  |/ ___ \|  _ < | | | |___|  _ <  ${NC}"
echo -e "${LIGHT_CYAN} \____|_| |_/_/   \_\_| \_\|_| |_____|_| \_\ ${NC}"
echo ""
echo -e "${CYAN}Enjoying Charter for Laravel? Consider supporting development:${NC}"
echo -e "${BOLD}https://paypal.me/wilsenjhc${NC}"
echo ""
echo -e "${LIGHT_CYAN}Thank you! We hope you build something incredible."
echo ""
echo -e "${LIGHT_CYAN}Get started with:${NC} cd {!! $name !!}"
