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

if [ -e "{!! $name !!}" ]; then
    echo "The directory '{!! $name !!}' already exists. Remove it or choose another name."
    exit 1
fi

# Ensure that Docker is running...
if ! docker info > /dev/null 2>&1; then
    echo "Docker is not running."
    echo "Please start Docker and try again."

    exit 1
fi

@if($isCustomStarterKit)
NODE_VOLUME="charter-node-$$"

cleanup() {
    docker volume rm "$NODE_VOLUME" > /dev/null 2>&1 || true
}

trap cleanup EXIT INT TERM

# Extract Node.js from the official Node image (needed for custom starter kits via npx)...
docker volume create "$NODE_VOLUME" >/dev/null 2>&1
docker run --rm -v "$NODE_VOLUME":/out node:24-slim cp -a /usr/local/bin /usr/local/lib /out/
@endif

docker run --rm \
    --pull=always \
    --user root \
    -e SHOW_WELCOME_MESSAGE=false \
    -e PHP_OPCACHE_ENABLE=1 \
    -e OPENCODE=1 \
    -e LARAVEL_CLI_NO_MODIFY_PATH=1 \
@if($isCustomStarterKit)
    -v "$NODE_VOLUME":/usr/local/node:ro \
@endif
    -v "$(pwd)":/opt \
    -w /opt \
    serversideup/php:8.5-cli \
    bash -c " \
@if($isCustomStarterKit)
        export PATH=/usr/local/node/bin:\$PATH && \
@endif
        install-php-extensions gd >/dev/null 2>&1 && \
        docker-php-serversideup-dep-install-debian git >/dev/null 2>&1 && \
        curl -fsSL https://laravel.com/install.sh | sh && \
        \$HOME/.laravel/bin/laravel new {!! $name !!} {!! $options !!} ; \
        cd {!! $name !!} && \
        ([ -f vendor/autoload.php ] || composer install --no-interaction --ignore-platform-reqs) && \
        php ./artisan sail:install --with={!! $with !!} --php={!! $php !!} {!! $devcontainer !!}"

if [ ! -d "{!! $name !!}" ]; then
    echo ""
    echo -e "${BOLD}Project could not be created.${NC}"
    echo "The application may not be supported and installation may fail unexpectedly."
    echo ""
    exit 1
fi

if [ ! -f "{!! $name !!}/artisan" ]; then
    echo ""
    echo -e "${BOLD}Project may not have been created properly.${NC}"
    echo "The application may not be supported and installation may fail unexpectedly."
    echo ""
fi

cd {!! $name !!}

# Allow build with no additional services..
if [ "{!! $services !!}" == "none" ]; then
    ./vendor/bin/sail build
else
    ./vendor/bin/sail pull {!! $services !!}
    ./vendor/bin/sail build
fi

echo ""

if command -v doas &>/dev/null; then
    SUDO="doas"
elif command -v sudo &>/dev/null; then
    SUDO="sudo"
else
    echo "Neither sudo nor doas is available. Exiting."
    exit 1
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

if $SUDO -n true 2>/dev/null; then
    $SUDO chown -R $USER: .
else
    echo -e "${BOLD}Please provide your password so we can make some final adjustments to your application's permissions.${NC}"
    echo ""
    $SUDO chown -R $USER: .
fi

echo ""
echo -e "${LIGHT_CYAN}Thank you! We hope you build something incredible."
echo ""
echo -e "${LIGHT_CYAN}Get started with:${NC} cd {!! $name !!} && ./vendor/bin/sail up -d && ./vendor/bin/sail {!! $installCmd !!} && ./vendor/bin/sail {!! $devCmd !!}"
