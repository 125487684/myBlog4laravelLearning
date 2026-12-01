<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * 邮箱在身份层面大小写不敏感（主流邮件服务商均不区分），
 * 在进入验证和查询之前统一转为小写，使 unique 规则与登录查询
 * 在 SQLite（二进制比较）和 MySQL（ci 排序规则）上行为一致，
 * 不再依赖数据库的默认排序规则来表达业务语义。
 *
 * 与 TrimStrings 同一机制：全局对请求输入做变换，控制器与 FormRequest 无需逐处处理。
 */
class NormalizeEmail extends TransformsRequest
{
    protected function transform($key, $value)
    {
        // 仅处理字符串值：数组形态的 email 不是合法输入，交给验证规则报错
        if ($key === 'email' && is_string($value)) {
            return mb_strtolower($value);
        }

        return $value;
    }
}
