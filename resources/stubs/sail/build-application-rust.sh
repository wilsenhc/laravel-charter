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

NODE_VOLUME="charter-node-$$"

cleanup() {
    docker volume rm "$NODE_VOLUME" > /dev/null 2>&1 || true
}

trap cleanup EXIT INT TERM

docker volume create "$NODE_VOLUME" > /dev/null 2>&1
docker run --rm -v "$NODE_VOLUME":/out node:24-bookworm cp -a /usr/local/bin /usr/local/lib /out/
docker run --rm -v "$NODE_VOLUME":/out node:24-bookworm bash -c "rm -f /out/bin/yarn /out/bin/yarnpkg /out/bin/nodejs && npm install -g --prefix /out yarn@1.22.22 pnpm@latest" > /dev/null 2>&1

docker run --rm \
    --pull=always \
    --user root \
    -e OPENCODE=1 \
    -e LARAVEL_CLI_NO_MODIFY_PATH=1 \
    -v "$NODE_VOLUME":/usr/local/node:ro \
    -v "$(pwd)":/opt \
    -w /opt \
    rust:1-bookworm \
    bash -c " \
        set -e && \
        export PATH=/usr/local/node/bin:\$PATH && \
        apt-get update > /dev/null && \
        apt-get install -y --no-install-recommends git curl unzip pkg-config libssl-dev libpq-dev build-essential ca-certificates > /dev/null && \
        curl -fsSL https://bun.sh/install | bash > /dev/null && \
        export PATH=/root/.bun/bin:\$PATH && \
        curl -fsSL https://laravel.com/install.sh | sh && \
        \$HOME/.laravel/bin/laravel new {!! $name !!} --rust ; \
        cd {!! $name !!} && \
        if [ ! -f Cargo.toml ]; then \
            echo 'Rust application could not be created.'; \
            exit 1; \
        fi && \
        if [ '{!! $javascript !!}' != 'npm' ]; then \
            rm -rf node_modules package-lock.json pnpm-lock.yaml yarn.lock bun.lock bun.lockb && \
            {!! $installCmd !!} && \
            {!! $buildCmd !!}; \
        fi"

if [ ! -d "{!! $name !!}" ]; then
    echo ""
    echo -e "${BOLD}Rust application could not be created.${NC}"
    echo "The application may not be supported and installation may fail unexpectedly."
    echo ""
    exit 1
fi

if [ ! -f "{!! $name !!}/Cargo.toml" ]; then
    echo ""
    echo -e "${BOLD}Application may not have been created properly.${NC}"
    echo "The application may not be supported and installation may fail unexpectedly."
    echo ""
    exit 1
fi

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
@if($javascript === 'bun')
echo -e "${LIGHT_CYAN}Rust 1.99+ and Bun are required on your machine.${NC}"
@else
echo -e "${LIGHT_CYAN}Rust 1.99+ and Node.js 24+ (with {!! $javascript !!}) are required on your machine.${NC}"
@endif
echo -e "${LIGHT_CYAN}Get started with:${NC} cd {!! $name !!} && {!! $devCmd !!}"
