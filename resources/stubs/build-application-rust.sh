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

# Lerd is the development environment this script targets.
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

if ! command -v npx >/dev/null 2>&1; then
    echo "Node.js is required to scaffold a Laravel Rust application."
    echo "Lerd manages Node: run 'lerd node:install' or install Node and try again."
    exit 1
fi

if [ -e "{!! $name !!}" ]; then
    echo "The directory '{!! $name !!}' already exists. Remove it or choose another name."
    exit 1
fi

npx --yes giget@2 gh:laravel/rust#0.x "{!! $name !!}" < /dev/null

if [ ! -f "{!! $name !!}/Cargo.toml" ]; then
    echo ""
    echo -e "${BOLD}Rust application could not be created.${NC}"
    echo "The application may not be supported and installation may fail unexpectedly."
    echo ""
    exit 1
fi

cd "{!! $name !!}"

# laravel-rust 0.2 expected AnyTransaction while the skeleton still declared
# Transaction. The 0.3 skeleton and crate agree again, so patch only 0.2.
laravel_rust_version="$(grep -E '^laravel-rust *=' Cargo.toml | sed -E 's/.*version *= *"([^"]+)".*/\1/; s/.*"([^"]+)".*/\1/' | head -n1)"

case "$laravel_rust_version" in
    0.2*)
        for migration in database/migrations/*.rs; do
            [ -f "$migration" ] || continue

            if grep -q 'laravel::db::Transaction' "$migration"; then
                sed 's/Transaction/AnyTransaction/g' "$migration" > "$migration.tmp" && mv "$migration.tmp" "$migration"
            fi
        done
        ;;
esac

cat > .lerd.yaml <<'YAML'
framework: {!! $framework !!}
secured: true
services:
@foreach($services as $service)
  - {!! $service !!}
@endforeach
proxy:
  command: {!! $proxyCommand !!}
  port: {!! $proxyPort !!}
YAML

lerd link --yes < /dev/null
lerd restart < /dev/null

@if($javascript !== 'npm')
if ! command -v {!! $javascript !!} >/dev/null 2>&1; then
    echo "{!! $javascript !!} is required for the selected JavaScript runtime. Install it or choose npm."
    exit 1
fi
node -e 'const fs=require("fs");const p=JSON.parse(fs.readFileSync("package.json","utf8"));delete p.packageManager;fs.writeFileSync("package.json",JSON.stringify(p,null,2)+"\n");' 2>/dev/null || true
rm -f package-lock.json
{!! $installCmd !!} < /dev/null
@endif

lerd setup --skip-open < /dev/null
{!! $migrateCommand !!} < /dev/null

# Start every worker the framework exposes for this project (queue, schedule,
# Vite, Reverb, ...). Workers whose check does not pass are hidden.
lerd worker list 2>/dev/null | awk '/^  [a-zA-Z0-9_-]+[[:space:]]/ {print $1}' | while read -r worker; do
    [ -n "$worker" ] || continue
    lerd worker start "$worker" < /dev/null || echo "Could not start worker: $worker"
done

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
echo -e "${LIGHT_CYAN}{!! $runtimeLabel !!} and Node.js are required on your machine.${NC}"
echo -e "${LIGHT_CYAN}Get started with:${NC} cd {!! $name !!} && lerd open"
