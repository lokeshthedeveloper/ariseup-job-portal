FROM nginx:1.27-alpine

RUN apk add --no-cache openssl curl gettext \
    && mkdir -p /etc/nginx/ssl /etc/nginx/snippets /etc/nginx/conf.d/tenants /var/www/certbot /var/www/html/public /var/www/html/storage/app/public \
    && chown -R nginx:nginx /var/log/nginx /var/cache/nginx /etc/nginx/conf.d/tenants

COPY nginx.conf /etc/nginx/nginx.conf
COPY conf.d/laravel.conf /etc/nginx/conf.d/laravel.conf
COPY conf.d/default.conf.template /etc/nginx/templates/default.conf.template
COPY conf.d/ssl-params.conf /etc/nginx/conf.d/ssl-params.conf
COPY snippets/laravel-fastcgi.conf /etc/nginx/snippets/laravel-fastcgi.conf
COPY snippets/tenant-locations.conf /etc/nginx/snippets/tenant-locations.conf
COPY snippets/security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY docker-entrypoint.sh /usr/local/bin/nginx-entrypoint.sh

RUN chmod +x /usr/local/bin/nginx-entrypoint.sh

EXPOSE 80 443

HEALTHCHECK --interval=15s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS http://127.0.0.1/nginx-health >/dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/nginx-entrypoint.sh"]
CMD ["nginx", "-g", "daemon off;"]
