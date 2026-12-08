# ─── PUPVerify – Nginx Load Balancer ────────────────────────────────────────
# Official Nginx Alpine image – minimal footprint, no bundled extras.
# This container is the public entry point for all PUPVerify traffic.
# It serves the compiled Vue 3 SPA and reverse-proxies /api/* to two
# Apache + Laravel instances over Railway's private network.
# ─────────────────────────────────────────────────────────────────────────────

FROM nginx:1.27-alpine

# Remove the default server block shipped with the base image.
RUN rm /etc/nginx/conf.d/default.conf

# Copy global Nginx settings (worker processes, log format, gzip, etc.)
COPY nginx.conf /etc/nginx/nginx.conf

# Copy virtual-host, upstream pool, and routing configuration.
COPY conf.d/ /etc/nginx/conf.d/

# ── Build-time configuration syntax validation ────────────────────────────────
# `nginx -t` resolves upstream hostnames at startup.  The upstream servers
# (app-01, app-02 or *.railway.internal) are only reachable on the runtime
# network, not at image-build time.
#
# Strategy: temporarily replace upstream server addresses with 127.0.0.1 so
# nginx can validate every directive, brace, and semicolon without needing the
# actual hosts.  The original upstream.conf is restored afterwards so the
# runtime container uses the real addresses.
#
# This catches config mistakes at build time rather than at deploy time.
RUN cp /etc/nginx/conf.d/upstream.conf /tmp/upstream.conf.orig \
    && sed -i \
        -e 's/server app-01:[0-9]*/server 127.0.0.1:8081/g' \
        -e 's/server app-02:[0-9]*/server 127.0.0.1:8082/g' \
        -e 's/server app-01\.railway\.internal:[0-9]*/server 127.0.0.1:8081/g' \
        -e 's/server app-02\.railway\.internal:[0-9]*/server 127.0.0.1:8082/g' \
        /etc/nginx/conf.d/upstream.conf \
    && nginx -t \
    && cp /tmp/upstream.conf.orig /etc/nginx/conf.d/upstream.conf

# Nginx listens on port 80 internally.
# Railway terminates HTTPS at its edge and forwards plain HTTP here.
EXPOSE 80

# The official nginx:alpine image already runs: nginx -g "daemon off;"
# No CMD override needed.
