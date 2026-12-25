FROM haproxy:3.2-alpine
# Refresh distribution fixes between HAProxy point releases.
USER root
RUN apk upgrade --no-cache busybox libcrypto3 libssl3
USER haproxy
