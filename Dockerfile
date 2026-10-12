FROM nginx:alpine AS web

COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY src/ /usr/share/nginx/html/

FROM php:8.2-fpm-alpine AS php

COPY src/ /usr/share/nginx/html/
