FROM dunglas/frankenphp:latest

WORKDIR /app

COPY . /app

# examples/vendor/kuiper/kuiper 在宿主机上是指向仓库根目录的相对软链接，
# 容器内 examples 被复制到 /app 后需要重新指向 /app。
RUN rm -f /app/vendor/kuiper/kuiper \
    && ln -s /app /app/vendor/kuiper/kuiper \
    && mkdir -p /app/logs \
    && chown -R www-data:www-data /app/logs

ENV APP_ENV=prod

EXPOSE 8080

CMD ["frankenphp", "run", "--config", "/app/Caddyfile"]
