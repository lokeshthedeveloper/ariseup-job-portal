#!/bin/sh
set -e

mkdir -p /etc/nginx/ssl /etc/nginx/conf.d/tenants /etc/nginx/snippets /var/www/certbot

# Ensure fallback self-signed certificate exists when Let's Encrypt certs are not mounted yet
if [ ! -f /etc/nginx/ssl/default.crt ] || [ ! -f /etc/nginx/ssl/default.key ]; then
    openssl req -x509 -nodes -days 3650 -newkey rsa:2048 \
        -keyout /etc/nginx/ssl/default.key \
        -out /etc/nginx/ssl/default.crt \
        -subj "/C=US/ST=CA/L=SanFrancisco/O=JobPortal/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,DNS:*.local,DNS:*.localhost,IP:127.0.0.1" >/dev/null 2>&1
fi

# Initialize dynamic verified tenant allowlist map & custom SSL configs if absent
if [ ! -f /etc/nginx/conf.d/tenants/allowed-hosts.map ]; then
    cat > /etc/nginx/conf.d/tenants/allowed-hosts.map <<'EOF'
# Managed dynamically by `php artisan domains:provision-ssl`
EOF
fi

if [ ! -f /etc/nginx/conf.d/tenants/ssl-tenants.conf ]; then
    cat > /etc/nginx/conf.d/tenants/ssl-tenants.conf <<'EOF'
# Managed dynamically by `php artisan domains:provision-ssl`
EOF
fi

# Render platform domains & optional tenant wildcard allowlist entries cleanly
PLATFORM_HOSTS="${PLATFORM_DOMAINS:-localhost 127.0.0.1}"
export PLATFORM_SERVER_NAMES="${PLATFORM_HOSTS}"

: > /etc/nginx/conf.d/tenants/platform-hosts.map
for h in ${PLATFORM_HOSTS}; do
    clean_h=$(printf "%s" "$h" | tr '[:upper:]' '[:lower:]' | sed 's/[:/].*$//')
    if [ -n "$clean_h" ] && [ "$clean_h" != "localhost" ] && [ "$clean_h" != "127.0.0.1" ]; then
        if ! grep -qxF "${clean_h} 1;" /etc/nginx/conf.d/tenants/platform-hosts.map 2>/dev/null; then
            printf "%s 1;\n" "$clean_h" >> /etc/nginx/conf.d/tenants/platform-hosts.map
        fi
    fi
done

if [ -n "${TENANT_BASE_DOMAIN:-}" ] && [ "${TENANT_BASE_DOMAIN}" != "ariseup.in" ]; then
    escaped_base=$(printf "%s" "${TENANT_BASE_DOMAIN}" | sed 's/\./\\./g')
    printf "\"~*^([a-z0-9-]+\\\\.)?%s$\" 1;\n" "$escaped_base" >> /etc/nginx/conf.d/tenants/platform-hosts.map
fi

# Configure optional HTTP -> HTTPS redirect (disabled in local HTTP testing unless FORCE_HTTPS=true)
if [ "${FORCE_HTTPS:-false}" = "true" ]; then
    cat > /etc/nginx/snippets/https-redirect.conf <<'EOF'
if ($forwarded_proto != "https") {
    return 301 https://$http_host$request_uri;
}
EOF
else
    cat > /etc/nginx/snippets/https-redirect.conf <<'EOF'
# FORCE_HTTPS is false: serving both HTTP and HTTPS cleanly
EOF
fi

# Configure strict host allowlist enforcement (default: true)
if [ "${TENANT_STRICT_HOST_ALLOWLIST:-true}" = "true" ]; then
    cat > /etc/nginx/snippets/host-allowlist-check.conf <<'EOF'
if ($allowed_tenant_host = 0) {
    return 444;
}
EOF
else
    cat > /etc/nginx/snippets/host-allowlist-check.conf <<'EOF'
# Strict Nginx host allowlist bypassed; Laravel CompanyResolver enforces tenant DB status
EOF
fi

# Expose internal secret solely via template variable used ONLY in internal SSR server block
INTERNAL_SECRET_ESCAPED=$(printf "%s" "${INTERNAL_PROXY_SECRET:-}" | sed 's/[\\";$]/\\&/g')
cat > /etc/nginx/snippets/set-internal-secret.conf <<EOF
set \$effective_internal_secret "${INTERNAL_SECRET_ESCAPED}";
EOF

# Toggle Nuxt /_nuxt/* cache headers between production immutable assets and dev hot-reload
if [ "${NUXT_DEV_MODE:-false}" = "true" ]; then
    cat > /etc/nginx/snippets/nuxt-cache.conf <<'EOF'
expires -1;
add_header Cache-Control "no-store, no-cache, must-revalidate" always;
EOF
else
    cat > /etc/nginx/snippets/nuxt-cache.conf <<'EOF'
expires 1y;
add_header Cache-Control "public, max-age=31536000, immutable" always;
EOF
fi

# Render default.conf using strictly selected placeholder variable
envsubst '${PLATFORM_SERVER_NAMES}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

nginx -t
exec "$@"
