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
namespace YC\Utils\Contents;


class CallContents
{
    protected static $CALL_STATES = [
        'UNSPECIFIED' => '未知状态，无法提供更多信息',
        'UNALLOCATED_NUMBER' => '被叫号码黑名单',
        'NO_ROUTE_TRANSIT_NET' => '无法找到中转网络的路由',
        'NO_ROUTE_DESTINATION' => '无法找到通向目的地的路由',
        'CHANNEL_UNACCEPTABLE' => '通话通道不可用',
        'CALL_AWARDED_DELIVERED' => '呼叫已成功接通',
        'NORMAL_CLEARING' => '通话结束',
        'USER_BUSY' => '对方正在通话中',
        'NO_USER_RESPONSE' => '对方没有回应',
        'NO_ANSWER' => '对方未接听电话',
        'SUBSCRIBER_ABSENT' => '对方暂时不在线',
        'CALL_REJECTED' => '对方拒接电话',
        'NUMBER_CHANGED' => '号码已变更',
        'REDIRECTION_TO_NEW_DESTINATION' => '呼叫被转接到新号码',
        'EXCHANGE_ROUTING_ERROR' => '呼叫路由错误',
        'DESTINATION_OUT_OF_ORDER' => '目的地线路故障',
        'INVALID_NUMBER_FORMAT' => '号码格式不正确',
        'FACILITY_REJECTED' => '请求的服务被拒绝',
        'RESPONSE_TO_STATUS_ENQUIRY' => '正在响应状态查询',
        'NORMAL_UNSPECIFIED' => '正常，但未指定原因',
        'NORMAL_CIRCUIT_CONGESTION' => '电路拥塞，无法接通',
        'NETWORK_OUT_OF_ORDER' => '网络故障，无法连接',
        'NORMAL_TEMPORARY_FAILURE' => '暂时故障，稍后再试',
        'SWITCH_CONGESTION' => '交换机忙，无法接通',
        'ACCESS_INFO_DISCARDED' => '访问信息丢失，无法继续',
        'REQUESTED_CHAN_UNAVAIL' => '请求的通道不可用',
        'PRE_EMPTED' => '呼叫被抢占',
        'FACILITY_NOT_SUBSCRIBED' => '未订阅所请求的服务',
        'OUTGOING_CALL_BARRED' => '禁止外拨电话',
        'INCOMING_CALL_BARRED' => '禁止接听来电',
        'BEARERCAPABILITY_NOTAUTH' => '未授权的承载能力',
        'BEARERCAPABILITY_NOTAVAIL' => '承载能力暂时不可用',
        'SERVICE_UNAVAILABLE' => '服务不可用，未提供具体原因',
        'BEARERCAPABILITY_NOTIMPL' => '不支持的承载能力',
        'CHAN_NOT_IMPLEMENTED' => '请求的通道类型不支持',
        'FACILITY_NOT_IMPLEMENTED' => '请求的服务未实现',
        'SERVICE_NOT_IMPLEMENTED' => '请求的服务未实现',
        'INVALID_CALL_REFERENCE' => '无效的呼叫引用',
        'INCOMPATIBLE_DESTINATION' => '目的地与呼叫不兼容',
        'INVALID_MSG_UNSPECIFIED' => '无效消息，无法处理',
        'MANDATORY_IE_MISSING' => '缺少必要的参数',
        'MESSAGE_TYPE_NONEXIST' => '消息类型不存在或未实现',
        'WRONG_MESSAGE' => '消息与当前呼叫状态不匹配',
        'IE_NONEXIST' => '请求的参数不存在',
        'INVALID_IE_CONTENTS' => '参数内容无效',
        'WRONG_CALL_STATE' => '呼叫状态与消息不兼容',
        'RECOVERY_ON_TIMER_EXPIRE' => '定时器到期，正在恢复',
        'MANDATORY_IE_LENGTH_ERROR' => '参数长度不正确',
        'PROTOCOL_ERROR' => '协议错误，无法继续',
        'INTERWORKING' => '互联错误，无法继续',
        'ORIGINATOR_CANCEL' => '取消呼叫',
        'CRASH' => '系统崩溃',
        'SYSTEM_SHUTDOWN' => '系统关闭',
        'LOSE_RACE' => '操作失败',
        'MANAGER_REQUEST' => '管理员发起了请求',
        'BLIND_TRANSFER' => '盲转接',
        'ATTENDED_TRANSFER' => '有干预的转接',
        'ALLOTTED_TIMEOUT' => '呼叫分配超时',
        'USER_CHALLENGE' => '需要用户验证',
        'MEDIA_TIMEOUT' => '媒体连接超时',
        'PICKED_OFF' => '呼叫被拦截',
        'USER_NOT_REGISTERED' => '用户未注册',
        'PROGRESS_TIMEOUT' => '呼叫进度超时',
        'GATEWAY_DOWN' => '网关不可用',
    ];

    public static  function getMessage($state = '')
    {
        return self::$CALL_STATES[$state] ?? '未知状态！';
    }
}
