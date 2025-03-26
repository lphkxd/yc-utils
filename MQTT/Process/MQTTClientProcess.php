<?php

namespace YC\Utils\MQTT\Process;


use Hyperf\Process\AbstractProcess;
use Hyperf\Process\Annotation\Process;
use RuntimeException;
use Simps\MQTT\Config\ClientConfig;
use Simps\MQTT\Protocol\ProtocolInterface;
use Simps\MQTT\Protocol\Types;
use Simps\MQTT\WebSocketClient;
use Swoole\Coroutine;
use Swoole\Coroutine\Socket;
use Throwable;
use function Hyperf\Config\config;
use function Hyperf\Support\env;

#[Process(name: "mqtt-client")]
class MQTTClientProcess extends AbstractProcess
{
    protected WebSocketClient $client;
    protected bool $shouldRestart = true;
    protected Socket $unixServer;
    protected array $pendingMessages = [];
    protected ClientConfig $mqttConfig;
    private int $lastPing = 0;

    public function handle(): void
    {
        $this->initConfig();
        $this->startUnixServer();

        while ($this->shouldRestart) {
            try {
                $this->initClient();
                $this->runClient();
            } catch (Throwable $e) {
                p($e->getTraceAsString(), 'MQTT重启客户端报错');
                p($e->getMessage(), 'MQTT重启客户端报错');
                sleep(5);
            } finally {
                $this->onShutdown();
            }
        }
    }

    protected function initConfig(): void
    {
        $config = config('mqtt');
        $config = $config['servers'][$config['default']] ?? throw new RuntimeException("mqtt未配置");

        $this->mqttConfig = new ClientConfig();
        $this->mqttConfig->setKeepAlive(3600)
            ->setClientId($config['client_id'])
            ->setPassword($config['password'])
            ->setUserName($config['username'])
            ->setProtocolLevel(ProtocolInterface::MQTT_PROTOCOL_LEVEL_5_0);
    }

    protected function initClient(): void
    {
        $config = config('mqtt.servers.' . config('mqtt.default'));

        // 初始化MQTT客户端
        $this->client = new WebSocketClient(
            $config['host'],
            $config['port'],
            $this->mqttConfig
        );

        // 连接并设置遗嘱
        $will = [
            'topic' => 'system/bye/' . env('APP_NAME') . '-' . env('app_env'),
            'qos' => 0,
            'retain' => 0,
            'message' => json_encode(['time' => time()]),
        ];

        if (!$this->client->connect(true, $will)) {
            throw new RuntimeException('MQTT连接失败');
        }

        // 重新订阅
        $this->client->subscribe(['system/settings/#' => 0]);

        // 处理积压消息
        $this->flushPendingMessages();
    }

    private function getSock()
    {
        return BASE_PATH . '/runtime/mqtt-'.env('APP_NAME') . '-' . env('app_env').'.sock';
    }


    protected function startUnixServer(): void
    {
        Coroutine::create(function () {
            $sockFile = $this->getSock();
            if (file_exists($sockFile)) {
                unlink($sockFile);
            }
            $this->unixServer = new Socket(AF_UNIX, SOCK_STREAM, 0);
            if (!$this->unixServer->bind($sockFile)) {
                throw new RuntimeException("Bind failed: " . socket_strerror($this->unixServer->errCode));
            }
            $this->unixServer->listen();
            while ($this->shouldRestart) { // 更明确的变量名
                $conn = $this->unixServer->accept();
                if (!$conn instanceof Socket) {
                    continue;
                }
                // 每个连接独立处理
                Coroutine::create(function () use ($conn) {
                    try {
                        while ($data = $conn->recv()) {
                            [$topic, $msg, $qos, $dup, $retain] = json_decode($data, true);
                            $msg = json_encode($msg, true);
                            if (empty($topic)) {
                                p([$topic, $msg, $qos, $dup, $retain], '报错了');
                                continue;
                            }
                            $this->queueMessage($topic, $msg, $qos, $dup, $retain);
                        }
                    } finally {
                        $conn->close();
                    }
                });
            }
        });
    }

    protected function runClient(): void
    {
        while ($this->shouldRestart) {
            try {
                $this->keepAlive($this->lastPing);
                // 处理待发送消息
                $this->flushPendingMessages();

                // 处理MQTT消息
                if ($buffer = $this->client->recv()) {
                    $this->handleMqttMessage($buffer);
                }
                usleep(100000); // 100ms间隔
            } catch (Throwable $e) {
                throw $e; // 触发外层重连
            }
        }
    }

    protected function queueMessage(string $topic, string $message, int $qos = 0, int $dup = 0, $retain = 0, array $properties = []): void
    {

        try {
            $this->client->publish($topic, $message, $qos, $dup, $retain, $properties);
        }catch (\Throwable $e){
            p($e->getMessage(), 'MQTT推送失败');
            if (count($this->pendingMessages) < 1000) {
                $this->pendingMessages[] = [$topic, $message, $qos, $dup, $retain, $properties];
            }
        }
    }

    protected function flushPendingMessages(): void
    {
        while (!empty($this->pendingMessages)) {
            list($topic, $message, $qos, $dup, $retain, $properties) = array_shift($this->pendingMessages);
            $this->client->publish($topic, $message, $qos, $dup, $retain, $properties);
        }
    }

    protected function keepAlive(int $lastPing): void
    {
        if (time() - $lastPing > 10) {
            if ($this->client->ping()) {
                $this->lastPing = time();
            }
        }
    }

    protected function handleMqttMessage($buffer): void
    {
        if (!is_array($buffer)) {
            return;
        }
        // 处理接收到的MQTT消息
        if ($buffer['type'] === Types::PUBLISH) {
            // QoS 1需要回复PUBACK
            if ($buffer['qos'] === 1) {
                $this->client->send([
                    'type' => Types::PUBACK,
                    'message_id' => $buffer['message_id']
                ]);
            }
        }
    }

    protected function cleanupClient(): void
    {
        if (isset($this->client)) {
            $this->client->close();
            unset($this->client);
        }
    }

    public function onShutdown(): void
    {
        $this->shouldRestart = false;
        @unlink( $this->getSock());
        $this->cleanupClient();
    }
}
