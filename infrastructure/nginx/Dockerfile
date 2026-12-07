# ─── PUPVerify – Nginx Load Balancer ────────────────────────────────────────
# Official Nginx Alpine image – minimal footprint, no bundled extras.
# This container acts as the public entry point and distributes traffic
# between two Apache-hosted Laravel application instances over Railway's
# private network.
# ─────────────────────────────────────────────────────────────────────────────

FROM nginx:1.27-alpine

# Remove the default server configuration shipped with the image.
RUN rm /etc/nginx/conf.d/default.conf

# Copy the main Nginx configuration (global settings, log format, etc.)
COPY nginx.conf /etc/nginx/nginx.conf

# Copy the virtual-host and upstream configuration.
COPY conf.d/ /etc/nginx/conf.d/

# Validate configuration syntax at build time.
#
# nginx -t resolves upstream hostnames during validation. The upstream servers
# (app-01, app-02) only exist on the Docker Compose / Railway private network
# and are not resolvable at image build time. The step below substitutes a
# loopback address temporarily so nginx can check syntax without needing the
# actual upstream hosts, then restores the original upstream.conf.
#
# This catches config file syntax errors (missing semicolons, invalid
# directives, unmatched braces) at build time. DNS resolution is verified
# at container startup when the upstreams are reachable.
RUN cp /etc/nginx/conf.d/upstream.conf /tmp/upstream.conf.orig \
    && sed -i \
         's/server app-01:[0-9]*/server 127.0.0.1:8081/g; s/server app-02:[0-9]*/server 127.0.0.1:8082/g' \
         /etc/nginx/conf.d/upstream.conf \
    && nginx -t \
    && cp /tmp/upstream.conf.orig /etc/nginx/conf.d/upstream.conf

# Nginx listens on port 80 internally.
# Railway maps this to its own public HTTPS endpoint automatically.
EXPOSE 80

# nginx:alpine's default CMD is correct; no override needed.
# The image already runs: nginx -g "daemon off;"
