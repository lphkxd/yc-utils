<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

namespace YC\Utils\MQTT;

use Swoole\Coroutine\Socket;
use function Hyperf\Support\env;

class MessageManager
{
    public const CHAT_HISTORY_PREFIX = 'call_chat_log:';

    protected array $config;

    public static function publish($topic, $message = [], int $qualityOfService = 0, int $dup = 0, bool $retain = false)
    {
        $socket = new Socket(AF_UNIX, SOCK_STREAM, 0);
        $sockFile = BASE_PATH . '/runtime/mqtt-'.env('APP_NAME') . '-' . env('app_env').'.sock';
        $socket->connect($sockFile);
        $socket->send(json_encode([
            $topic,
            $message,
            $qualityOfService,
            $dup,
            $retain
        ], JSON_UNESCAPED_UNICODE));
    }


    public static function addMessage(string $call_id, $message)
    {
        if (empty($message)) {
            return;
        }
        unset($message['message_id']);
        redis()->rpush(self::CHAT_HISTORY_PREFIX . $call_id, json_encode($message, 256));
    }

    public static function getMessages($call_id): array
    {
        # 读取历史
        $history = redis()->lrange(self::CHAT_HISTORY_PREFIX . $call_id, 0, -1);
        return array_map(function ($item) {
            return json_decode($item, true);
        }, $history);
    }
}
