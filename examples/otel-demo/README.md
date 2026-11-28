# OpenTelemetry 端到端示例

一次 HTTP 请求里依次触发 **DB 查询、Redis 读写、HTTP 出站调用**，
验证三类 CLIENT span（挂在 HTTP SERVER span 之下）与对应指标都能落到
本地可观测性栈（OTel Collector → VictoriaMetrics / VictoriaTraces）。

## 1. 启动本地栈与依赖

```bash
# collector + VictoriaMetrics + VictoriaTraces + (profile: deps) MySQL/Redis
docker compose -f deploy/otel/docker-compose.yml --profile deps up -d

# 建演示表（等待 mysql 健康后执行）
docker run --rm --network kuiper-otel_default mysql:8.4 \
  mysql -h mysql -ukuiper -pkuiper-demo kuiper_demo \
  -e "CREATE TABLE IF NOT EXISTS otel_demo (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(64) NOT NULL)"
```

## 2. 启动示例服务

仓库根目录执行（`php -S` 需要显式打开 `variables_order=EGPCS`，
否则进程环境变量进不了 `$_ENV`）：

```bash
OTEL_ENABLED=true \
OTEL_SERVICE_NAME=otel-demo \
OTEL_EXPORTER_OTLP_ENDPOINT=http://127.0.0.1:4318 \
DB_HOST=127.0.0.1 DB_PORT=13306 DB_NAME=kuiper_demo DB_USER=kuiper DB_PASSWORD=kuiper-demo \
REDIS_HOST=127.0.0.1 REDIS_PORT=16379 \
php -d variables_order=EGPCS -S 127.0.0.1:8090 examples/otel-demo/server.php
```

## 3. 触发请求

```bash
curl -s http://127.0.0.1:8090/
# {"db_rows":1,"redis_cached":"{\"at\":\"...\",\"rows\":1}","redis_hits":1,"outbound_status":200}
```

## 4. 验证 trace 落到 VictoriaTraces（9428）

```bash
# 服务列表
curl -s "http://127.0.0.1:9428/select/jaeger/api/services"
# {"data":["otel-demo"],"errors":null,"limit":0,"offset":0,"total":1}

# span 名称分布（SELECT on mysql / SETEX / GET / INCR / GET 127.0.0.1 / GET /）
NOW=$(date +%s)
curl -s "http://127.0.0.1:9428/select/logsql/stats_query" \
  --get --data-urlencode 'query=* | stats by (name) count() as spans' \
  --data-urlencode "start=$((NOW-600))" --data-urlencode "end=$NOW"

# Web UI：http://127.0.0.1:9428/select/vmui/
```

## 5. 验证 metrics 落到 VictoriaMetrics（8428）

```bash
curl -s "http://127.0.0.1:8428/api/v1/query" \
  --get --data-urlencode 'query=db_client_operations_total' | jq .
curl -s "http://127.0.0.1:8428/api/v1/query" \
  --get --data-urlencode 'query=http_server_requests_total' | jq .
curl -s "http://127.0.0.1:8428/api/v1/query" \
  --get --data-urlencode 'query=http_client_requests_total' | jq .
curl -s "http://127.0.0.1:8428/api/v1/query" \
  --get --data-urlencode 'query=db_client_operation_duration_seconds_count' | jq .
```

采集链路是否正常也可以从 collector 日志观察：

```bash
docker compose -f deploy/otel/docker-compose.yml logs collector --tail=50
# 出现 `Exporting failed` 说明写入端有问题；无 error 即为正常
```
