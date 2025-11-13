<?php

declare(strict_types=1);

/**
 * This file belong to douYuTech, all rights reserved.
 * (c) DouYuTech <https://www.douyutech.cn/>
 */

use App\Constants\AppConst;
use App\Utils\GeoIp;
use App\Utils\Locker;
use App\Utils\Log;
use App\Utils\Redis;
use Carbon\CarbonPeriod;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\Snowflake\IdGeneratorInterface;
use Hyperf\Snowflake\Meta;
use Hyperf\Utils\ApplicationContext;
use MessageNotify\Channel\WechatChannel;
use MessageNotify\Notify;
use MessageNotify\Template\Markdown;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Qiniu\Auth;
use Qiniu\Storage\BucketManager;
use Qiniu\Storage\UploadManager;

// 获取DI容器
if (!function_exists('di')) {
    function di(): ContainerInterface
    {
        return Hyperf\Utils\ApplicationContext::getContainer();
    }
}

if (!function_exists('logDebug')) {
    /**
     * 开发调试用.
     */
    function logDebug(string $message, array $context = [])
    {
        Log::get('app', 'debug')->debug($message, $context);
    }
}

if (!function_exists('logDebugTmp')) {
    /**
     * 开发调试用.
     */
    function logDebugTmp(string $message, array $context = [])
    {
        Log::get('app', 'temporary')->debug($message, $context);
    }
}

if (!function_exists('logRuntime')) {
    /**
     * 运行时长记录日志.
     */
    function logRuntime(string $message, array $context = [])
    {
        Log::get('app', 'runtime')->info($message, $context);
    }
}

if (!function_exists('logException')) {
    /**
     * 关键异常记录日志.
     */
    function logException(string $message, array $context = [])
    {
        Log::get('app', 'exception')->info($message, $context);
    }
}

if (!function_exists('day_begin')) {
    /**
     * 某天开始时间点 00:00:00.000.
     * @param string $datetime 默认是 now
     * @return false|string
     */
    function day_begin(string $datetime = 'now', string $format = 'Y-m-d H:i:s.v')
    {
        $result = date_create($datetime);
        if (empty($result)) {
            return false;
        }
        return $result->modify('midnight')->format($format);
    }
}

if (!function_exists('pigPay')) {
    /**
     * 小猪支付.
     * @return \App\Library\DrawAgent\WithdrawInterface|mixed
     * @throws NotFoundExceptionInterface
     * @throws ContainerExceptionInterface
     */
    function pigPay()
    {
        return di()->get(\App\Library\DrawAgent\WithdrawFactory::class)->get('pigPay');
    }
}

if (!function_exists('day_end')) {
    /**
     * 某天结束时间点，等价为第二天的开始时间点。也就是第二天的 00:00:00.000.
     * @param string $datetime 默认是 now
     * @return false|string
     */
    function day_end(string $datetime = 'now', string $format = 'Y-m-d H:i:s.v')
    {
        $result = date_create($datetime);
        if (empty($result)) {
            return false;
        }
        return $result->modify('tomorrow midnight')->format($format);
    }
}

if (!function_exists('week_begin')) {
    /**
     * 周开始点，也就是周一的 00:00:00.000.
     * @return false|string
     */
    function week_begin(string $datetime = 'now', string $format = 'Y-m-d H:i:s.v')
    {
        $result = date_create($datetime);
        if (empty($result)) {
            return false;
        }
        return $result->modify('monday this week midnight')->format($format);
    }
}

if (!function_exists('week_end')) {
    /**
     * 某周结束时间点，等价为下个周的开始时间点。也就是下个周一的 00:00:00.000.
     * @return false|string
     */
    function week_end(string $datetime = 'now', string $format = 'Y-m-d H:i:s.v')
    {
        $result = date_create($datetime);
        if (empty($result)) {
            return false;
        }
        return $result->modify('monday next week midnight')->format($format);
    }
}

if (!function_exists('month_begin')) {
    /**
     * 某月第一天的 00:00:00.000.
     * @return false|string
     */
    function month_begin(string $datetime = 'now', string $format = 'Y-m-d H:i:s.v')
    {
        $result = date_create($datetime);
        if (empty($result)) {
            return false;
        }
        return $result->modify('first day of this month midnight')->format($format);
    }
}

if (!function_exists('month_end')) {
    /**
     * 某月结束时间点，等价为下个月的开始时间点。也就是下个月第一天的 00:00:00.000.
     * @return false|string
     */
    function month_end(string $datetime = 'now', string $format = 'Y-m-d H:i:s.v')
    {
        $result = date_create($datetime);
        if (empty($result)) {
            return false;
        }
        return $result->modify('first day of next month midnight')->format($format);
    }
}

if (!function_exists('gen_unique_len18_Id')) {
    /**
     * 获取唯一id int64.
     */
    function gen_unique_len18_Id(): int
    {
        @$num = date('ymdHis')
                . intval(str_pad((string)((float)microtime() * 1000), 3, '0', STR_PAD_LEFT))
                . str_pad((string)mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
        return (int)$num;
    }
}

if (!function_exists('gen_broadcast_local_id')) {
    /**
     * 获取广播id.
     */
    function gen_broadcast_local_id(): string
    {
        [$u_sec, $sec] = explode(' ', microtime());
        return sprintf('%.0f', (floatval($u_sec) + floatval($sec)) * 1000) . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('get_hash_by_array')) {
    /**
     * @param $key
     * @param $arr
     */
    function get_hash_by_array($key, $arr): array
    {
        $HashArr   = [];
        $HashArr[] = $key;

        foreach ($arr as $key => $value) {
            $HashArr[] = $key;
            $HashArr[] = $value;
        }

        return $HashArr;
    }
}

if (!function_exists('array_parse')) {
    /**
     * 希望是数组的参数解析.
     */
    function array_parse(string $data): array
    {
        if (is_json($data)) {
            $aTemp = json_decode($data, true);
            foreach ($aTemp as $k => $v) {
                if (is_numeric($k)) {
                    return [];
                }
            }
            return $aTemp;
        }

        return [];
    }
}

if (!function_exists('is_json')) {
    /**
     * 判断是否json字符串.
     * @param $string
     */
    function is_json($string): bool
    {
        if (is_string($string)) {
            @json_decode($string);
            return json_last_error() === JSON_ERROR_NONE;
        }
        return false;
    }
}

if (!function_exists('getRequest')) {
    /**
     * 获取请求对象
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    function getRequest(): RequestInterface
    {
        return di()->get(RequestInterface::class);
    }
}

if (!function_exists('getClientIp')) {
    /**
     * 获取客户端ip.
     */
    function getClientIp(RequestInterface $request): string
    {
        $params = $request->getHeaders();
        $ip     = $params['remote_addr'] ?? '';   // 是直接从TCP中获取的IP，基本不会被伪造
        if (isset($params['x-real-ip'])) {
            $ip = $params['x-real-ip'];
            $ip = trim(current($ip));
        } elseif (isset($params['x-forwarded-for'])) {
            // 客户端和服务器存在中间代理
            $ip = $params['x-forwarded-for'];
            $ip = trim(current($ip));
        }

        return $ip;
    }
}

if (!function_exists('formatIp')) {
    /**
     * 格式化IP
     */
    function formatIp($ip): string
    {
        if($ip && is_numeric($ip)){
            $ip = long2ip((int)$ip);
        }
        return $ip ? (string)$ip : '127.0.0.1';
    }
}

if (!function_exists('getNationByIp')) {
    /**
     * 获取IP所在国家isoCode
     *    默认：大写
     */
    function getNationByIp($ip): string
    {
        $ip = formatIp($ip);
        return $ip ? strtoupper(GeoIp::getCountry($ip)['iso_code'] ?? '') : '';
    }
}

if (!function_exists('make_tree')) {
    /**
     * 生成树.
     *
     * @param $data
     * @param string $primaryKey 主键键名
     * @param string $fatherKey 父节点键名
     * @param array $fields 需要的字段，其他过滤
     */
    function make_tree($data, string $primaryKey, string $fatherKey, array $fields = ['*']): array
    {
        $map = $tree = $parent = [];
        foreach ($data as &$item) {
            $map[$item[$primaryKey]] = &$item;
        }
        foreach ($data as &$item) {
            if ($item[$fatherKey]) {
                $parent = &$map[$item[$fatherKey]];
            }

            if ($fields != ['*'] && is_array($fields) && $fields) {
                foreach ($item as $k => $v) {
                    if (!in_array($k, $fields)) {
                        unset($item[$k]);
                    }
                }
            }

            if ($parent) {
                $parent['children'][] = &$item;
            } else {
                $tree[] = &$item;
            }
        }
        return $tree;
    }
}

if (!function_exists('divide_tree')) {
    /**
     * 解树.
     *
     * @param array $tree 树结构
     * @param string $key 字段
     */
    function divide_tree(array $tree, string $key, string $children_key, array &$return = []): array
    {
        foreach ($tree as $item) {
            if (isset($item[$key])) {
                $return[] = $item[$key];
            }

            if (isset($item[$children_key]) && is_array($item[$children_key])) {
                divide_tree($item[$children_key], $key, $children_key, $return);
            }
        }
        return $return;
    }
}

if (!function_exists('filterArrKeys')) {
    /**
     * 过滤数组中的key.
     * @param $data
     * @param $keys
     */
    function filterArrKeys($data, $keys): array
    {
        if (empty($data) || !is_array($data)) {
            return [];
        }
        return array_filter(
            $data,
            function ($val, $key) use ($keys) {
                // 过滤不需要的键值
                return in_array($key, $keys);
            },
            ARRAY_FILTER_USE_BOTH
        );
    }
}

const DATETIME_ONE_MINUTE = 60;
const DATETIME_ONE_HOUR   = 60 * 60;
const DATETIME_ONE_DAY    = 24 * 60 * 60;

if (!function_exists('formatDateTimeText')) {
    /**
     * 格式化时间戳显示(用于时间处理).
     */
    function formatDateTimeText(?int $timestamp): string
    {
        if (empty($timestamp) || $timestamp <= 0) {
            return '';
        }
        if (!isTimestamp($timestamp)) {
            return '';
        }
        $now     = time();
        $day     = intval(date('d', $now)); // 本日
        $diff    = $now - $timestamp;
        $comment = intval(date('d', $timestamp)); // 评论日
        if ($diff >= 0) {
            if ($diff < DATETIME_ONE_MINUTE) {
                return '刚刚';
            }
            if ($diff < DATETIME_ONE_HOUR) {
                return intval($diff / DATETIME_ONE_MINUTE) . '分钟前';
            }
            if ($diff < DATETIME_ONE_DAY && $day == $comment) { // 间隔小于24h且为当日
                return intval($diff / DATETIME_ONE_HOUR) . '小时前';
            }
            if ($diff < 2 * DATETIME_ONE_DAY && ($day == $comment + 1)) { // 间隔小于48小时且为昨日
                return sprintf('昨天%s', date('H:i', $timestamp));
            }
            if (date('Y', $now) == date('Y', $timestamp)) {
                return date('m/d H:i', $timestamp);
            }
            return date('Y/m/d H:i', $timestamp);
        }
        // 未来显示为刚刚
        return '刚刚';
    }
}

if (!function_exists('secsToRoundTime')) {
    /**
     * 转换为大概时间.
     * @param $times
     */
    function secsToRoundTime($times): string
    {
        if ($times >= 86400) {
            $time_str = round($times / 86400) . '天';
        } elseif ($times >= 3600) {
            $time_str = round($times / 3600) . '小时';
        } elseif ($times >= 60) {
            $time_str = round($times / 60) . '分钟';
        } else {
            $time_str = '不足一分钟';
        }
        return $time_str;
    }
}

if (!function_exists('formatOnlineDateTimeText')) {
    /**
     * 格式化时间戳显示(用于时间处理).
     */
    function formatOnlineDateTimeText(?int $timestamp): string
    {
        if (empty($timestamp) || $timestamp <= 0) {
            return '在线';
        }
        if (!isTimestamp($timestamp)) {
            return '在线';
        }
        $now  = time();
        $diff = $now - $timestamp;
        if ($diff >= 0) {
            if ($diff < DATETIME_ONE_HOUR) {
                return (int)($diff / DATETIME_ONE_MINUTE) . '分钟前活跃';
            }
            if ($diff < DATETIME_ONE_DAY) { // 间隔小于24h且为当日
                return (int)($diff / DATETIME_ONE_HOUR) . '小时前活跃';
            }
            return '24小时前活跃';
        }
        // 未来显示为刚刚
        return '在线';
    }
}

if (!function_exists('isTimestamp')) {
    /**
     * 判断是否为10位有效时间戳.
     * @param $timestamp
     */
    function isTimestamp($timestamp): bool
    {
        return strtotime(date('Y-m-d H:i:s', $timestamp)) === $timestamp;
    }
}

if (!function_exists('getDistance')) {
    /**
     * 根据两点间的经纬度计算距离.
     * @param $lng1
     * @param $lat1
     * @param $lng2
     * @param $lat2
     */
    function getDistance($lng1, $lat1, $lng2, $lat2): float
    {
        // 将角度转为狐度
        $radLat1 = deg2rad($lat1); // deg2rad()函数将角度转换为弧度
        $radLat2 = deg2rad($lat2);
        $radLng1 = deg2rad($lng1);
        $radLng2 = deg2rad($lng2);
        $a       = $radLat1 - $radLat2;
        $b       = $radLng1 - $radLng2;
        return 2 * asin(sqrt(pow(sin($a / 2), 2) + cos($radLat1) * cos($radLat2) * pow(sin($b / 2), 2))) * 6378.137 * 1000;
    }
}

// 根据生日获取星座
if (!function_exists('getConstellation')) {
    /**
     * 获取星座.
     *
     * @param $date
     */
    function getConstellation($date): string
    {
        if (empty($date)) {
            return '';
        }

        $dateArr = explode('-', $date);
        $month   = $dateArr[1];
        $day     = $dateArr[2];

        // 所有星座
        $constellations = AppConst::getMessage(AppConst::ALL_CONSTELLATION);

        // 设定星座结束日期的数组，对应上面星座
        $endDays = [19, 18, 20, 20, 20, 21, 22, 22, 22, 22, 21, 21];
        if ($day <= $endDays[$month - 1]) {   // 当前日期 <= 该当前月份的星座结束日期 则为该星座
            $constellation = $constellations[$month - 1];
        } else {
            $constellation = empty($constellations[$month]) ? $constellations[0] : $constellations[$month];
        }

        return $constellation;
    }
}

// 根据生日计算年龄
if (!function_exists('getAge')) {
    /**
     * @param $birthday
     */
    function getAge($birthday): int
    {
        $time = strtotime($birthday);
        if (!$time) {
            return 0;
        }
        $year  = date('Y', $time);
        $month = date('n', $time);
        $day   = date('j', $time);
        $age   = date('Y') - $year;
        if (date('n') <= $month && date('j') <= $day) {
            ++$age;
        }

        return intval($age);
    }
}

if (!function_exists('getAgeTag')) {
    /**
     * 获取年龄标签.
     *
     * @param $date
     */
    function getAgeTag($date): string
    {
        if (empty($date)) {
            return '';
        }

        $dateArr = explode('-', $date);
        if ($dateArr[0] < 1960 || $dateArr[0] > 2030) {
            return '';
        }

        $ageTag = AppConst::getMessage(AppConst::ALL_AGE_TAG);
        foreach ($ageTag as $year => $tag) {
            if ($dateArr[0] >= $year) {
                return $tag;
            }
        }

        return '';
    }
}

if (!function_exists('desensitize')) {
    /**
     * 信息脱敏函数.
     * @param string $string 字符串
     * @param int $start 开始明文长度
     * @param int $length 结束明文长度
     * @param string $re 替换字符
     */
    function desensitize(string $string, int $start = 0, int $length = 0, string $re = '*'): string
    {
        if (empty($string) || empty($length) || empty($re)) {
            return $string;
        }
        $end     = $start + $length;
        $len     = mb_strlen($string);
        $str_arr = [];
        for ($i = 0; $i < $len; ++$i) {
            if ($i >= $start && $i < $end) {
                $str_arr[] = $re;
            } else {
                $str_arr[] = mb_substr($string, $i, 1);
            }
        }
        return implode('', $str_arr);
    }
}

if (!function_exists('checkSig')) {
    /**
     * 微信公众号sig校验，算法如下：
     * 1. sig等于时间戳，单位秒或者毫秒
     * 2. 在sig的1、3、5、7各插入一个数字，要求1、3位相加等于5、7位
     * 3. 随机在sig不同位置插入不同个数大小写字母，最长不能超过32位
     * 4. sig时间戳与服务器时差不能超过10分钟
     */
    function checkSig(string $sig): bool
    {
        if (strlen($sig) < 15) {
            return false;
        }

        $sig = str_replace(array_merge(range('A', 'Z'), range('a', 'z')), '', $sig);
        if (($sig[0] + $sig[2]) != ($sig[4] + $sig[6])) {
            return false;
        }

        $sig  = substr_replace($sig, '', 0, 1);
        $sig  = substr_replace($sig, '', 1, 1);
        $sig  = substr_replace($sig, '', 2, 1);
        $sig  = substr_replace($sig, '', 3, 1);
        $sig  = substr($sig, 0, 13); // 避免客户端传过来的数字太长
        $diff = microtime(true) * 1000 - $sig;
        if ($diff > 600000) { // 误差不超过10分钟
            return false;
        }

        return true;
    }
}

if (!function_exists('getIdCardInfo')) {
    /**
     * 解析身份证号，获取身份证信息.
     */
    function getIdCardInfo(string $idCard): array
    {
        $aInfo = [
            'sex'      => 0,
            'age'      => 0,  // 性别 1男 2女 0未知
            'birthday' => '',
        ];
        if (empty($idCard)) {
            return $aInfo;
        }
        // 性别
        $sex          = (int)substr($idCard, 16, 1);
        $aInfo['sex'] = $sex % 2 === 0 ? 2 : 1;
        // 生日
        $bir               = substr($idCard, 6, 8);
        $year              = (int)substr($bir, 0, 4);
        $month             = (int)substr($bir, 4, 2);
        $day               = (int)substr($bir, 6, 2);
        $aInfo['birthday'] = $year . '-' . $month . '-' . $day;
        //  获得出生年月日的时间戳
        $date  = strtotime($bir);
        $today = strtotime('today');
        //  得到两个日期相差的大体年数
        $diff         = floor(($today - $date) / 86400 / 365);
        $age          = strtotime(substr($idCard, 6, 8) . ' +' . $diff . 'years') > $today ? ($diff + 1) : $diff;
        $aInfo['age'] = $age;

        return $aInfo;
    }
}

if (!function_exists('encodeWeek')) {
    /**
     * 星期数组返回整型.
     */
    function encodeWeek(array $aWeek): int
    {
        return bindec(strrev(implode('', $aWeek)));
    }
}

if (!function_exists('decodeWeek')) {
    /**
     * 判断是否json字符串.
     */
    function decodeWeek(int $week): array
    {
        $aWeeks = [
            1 => 0b0000001, //  1
            2 => 0b0000010, //  2
            3 => 0b0000100, //  4
            4 => 0b0001000, //  8
            5 => 0b0010000, // 16
            6 => 0b0100000, // 32
            7 => 0b1000000, // 64
        ];

        $aWeek = [];
        foreach ($aWeeks as $n => $v) {
            $day         = strftime('%A', strtotime("Sunday +{$n} days"));
            $aWeek[$day] = $v & $week ? 1 : 0;
        }

        return $aWeek;
    }
}

if (!function_exists('sortArrByManyField')) {
    /**
     * 数组多字段排序.
     * @return null|mixed
     */
    function sortArrByManyField()
    {
        $args = func_get_args();
        if (empty($args)) {
            return null;
        }

        $arr = array_shift($args);
        foreach ($args as $key => $value) {
            if (is_string($value)) {
                $temp = [];
                foreach ($arr as $k => $v) {
                    $temp[$k] = $v[$value];
                }

                $args[$key] = $temp;
            }
        }

        // 引用值
        $args[] = &$arr;
        call_user_func_array('array_multisort', $args);
        return array_pop($args);
    }
}

if (!function_exists('hideStr')) {
    /**
     * @param $string
     * @return false|mixed|string
     */
    function hideStr($string, int $begin = 0, int $len = 4, int $type = 0, string $glue = '@')
    {
        if (empty($string)) {
            return false;
        }

        $array  = [];
        $strLen = $length = mb_strlen($string);
        if ($type == 0 || $type == 1 || $type == 4) {
            while ($strLen) {
                $array[] = mb_substr($string, 0, 1, 'utf8');
                $string  = mb_substr($string, 1, $strLen, 'utf8');
                $strLen  = mb_strlen($string);
            }
        }

        if ($type == 0) {
            for ($i = $begin; $i < ($begin + $len); ++$i) {
                if (isset($array[$i])) {
                    $array[$i] = '*';
                }
            }

            $string = implode('', $array);
        } elseif ($type == 1) {
            $array = array_reverse($array);
            for ($i = $begin; $i < ($begin + $len); ++$i) {
                if (isset($array[$i])) {
                    $array[$i] = '*';
                }
            }

            $string = implode('', array_reverse($array));
        } elseif ($type == 2) {
            $array    = explode($glue, $string);
            $array[0] = hideStr($array[0], $begin, $len, 1);
            $string   = implode($glue, $array);
        } elseif ($type == 3) {
            $array    = explode($glue, $string);
            $array[1] = hideStr($array[1], $begin, $len);
            $string   = implode($glue, $array);
        } elseif ($type == 4) {
            $left  = $begin;
            $right = $len;
            $tem   = [];

            for ($i = 0; $i < ($length - $right); ++$i) {
                if (isset($array[$i])) {
                    $tem[] = $i = $left ? '*' : $array[$i];
                }
            }

            $array = array_chunk(array_reverse($array), $right);
            $array = array_reverse($array[0]);
            for ($i = 0; $i < $right; ++$i) {
                $tem[] = $array[$i];
            }

            $string = implode('', $tem);
        }

        return $string;
    }
}

if (!function_exists('shuffle_assoc')) {
    /**
     * 二维数据随机排序.
     * @param $list
     * @return array|mixed
     */
    function shuffle_assoc($list)
    {
        if (!is_array($list)) {
            return $list;
        }

        $keys = array_keys($list);
        shuffle($keys);
        $random = [];

        foreach ($keys as $key) {
            $random[$key] = $list[$key];
        }

        return $random;
    }
}

if (!function_exists('GetRandStr')) {
    /**
     * 随机字符串.
     * @param $length
     */
    function getRandStr($length): string
    {
        // 字符组合
        $str     = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $len     = strlen($str) - 1;
        $randStr = '';
        for ($i = 0; $i < $length; ++$i) {
            $num     = mt_rand(0, $len);
            $randStr .= $str[$num];
        }
        return $randStr;
    }
}

if (!function_exists('request_decode')) {
    /**
     * 请求解密.
     *
     * @param $data
     * @param $key
     */
    function request_decode($data, $key, string $method = 'aes-128-cbc', string $iv = '0000000000000000'): string
    {
        return (string)openssl_decrypt($data, $method, $key, 0, $iv);
    }
}

if (!function_exists('response_encode')) {
    /**
     * 响应加密.
     *
     * @param $data
     * @param $key
     */
    function response_encode($data, $key, string $method = 'aes-128-cbc', string $iv = '0000000000000000'): string
    {
        return (string)openssl_encrypt($data, $method, $key, 0, $iv);
    }
}

if (!function_exists('get_avatar')) {
    /**
     * 获取头像.
     *
     * @param $key
     * @return mixed|string
     */
    function get_avatar($key, int $sex = 1)
    {
        $key = (string)$key;
        if (strpos($key, 'http') === 0) {
            return $key;
        }
        !$key && $key = 'hobi_chat/user/df.png?v=20231020';
        return get_image($key);
    }
}

if (!function_exists('get_lang')) {
    /**
     * 获取语言.默认为en.
     *
     * @param $key
     * @return mixed|string
     */
    function get_lang($key)
    {
        $lang = $key ?: 'en';
        return __($lang);
    }
}

if (!function_exists('get_image')) {
    /**
     * 获取图片.
     *
     * @param $key
     * @return mixed|string
     */
    function get_image($key)
    {
        if (empty($key)) {
            return '';
        }

        if (strpos($key, 'http') === 0) {
            return $key;
        }

        if (strpos($key, env('QN_BASE_URL')) !== false) {
            return $key;
        }

        return env('QN_BASE_URL') . $key;
    }
}

if (!function_exists('get_image_path')) {
    /**
     * 去除图片访问链接中的域名，只保留路径部分
     *
     * @param string $url 图片的完整 URL
     * @return string 去掉域名后的路径部分
     */
    function get_image_path(string $url) {
        // 使用 parse_url 解析 URL
        $parsedUrl = parse_url($url);

        // 返回路径部分，如果没有域名则返回原始路径
        return isset($parsedUrl['path']) ? $parsedUrl['path'] : $url;
    }
}

if (!function_exists('logDebug')) {
    /**
     * debug日志.
     */
    function logDebug(string $message, array $context)
    {
        $context['debug'] = debug_backtrace();
        Log::debug($message, $context);
    }
}

if (!function_exists('logInfo')) {
    /**
     * info日志.
     */
    function logInfo(string $message, array $context)
    {
        Log::info($message, $context);
    }
}

if (!function_exists('logWarn')) {
    /**
     * 警告等重要日志.(非原始系统警告日志记录)
     */
    function logWarn(string $message, array $context)
    {
        Log::get('app', 'warn')->info($message, $context);
    }
}

if (!function_exists('logTraceWarn')) {
    /**
     * 警告等重要日志.(非原始系统警告日志记录--仅测试环境打印)
     */
    function logTraceWarn(string $message, array $context)
    {
        is_test() && Log::get('app', 'warn')->info($message, $context);
    }
}

if (!function_exists('logOrder')) {
    /**
     * 充值订单相关日志.
     */
    function logOrder(string $message, array $context = [])
    {
        Log::get('app', 'order')->info($message, $context);
    }
}

if (!function_exists('logError')) {
    /**
     * error日志.
     */
    function logError(string $message, array $context)
    {
        Log::error($message, $context);
        //ApplicationContext::getContainer()->get(ExceptionNotifier::class)->handleExceptionNotify($message, $context);
    }
}

if (!function_exists('locker')) {
    /**
     * 获取锁对象
     * @param $lockerKey
     * @return Locker
     */
    function locker($lockerKey): Locker
    {
        return Locker::getInstance($lockerKey);
    }
}

if (!function_exists('lockerOld')) {
    /**
     * 获取锁对象
     * @param $lockerKey
     * @return Locker
     */
    function lockerOld($lockerKey): Locker
    {
        return Locker::getInstance($lockerKey, true);
    }
}

if (!function_exists('getLogId')) {
    /**
     * 获取日志ID.
     */
    function getLogId(): string
    {
        [$tmp1, $tmp2] = explode(' ', microtime());
        $tmp1 = str_pad(strval($tmp1 * 1000000), 6, '0', STR_PAD_LEFT);
        return $tmp2 . $tmp1;
    }
}

if (!function_exists('getUniqueId')) {
    /**
     * 获取日志ID.
     */
    function getUniqueId(): string
    {
        $time = substr(strval(time()), -5);
        $rand = str_pad(strval(mt_rand(1, 99999)), 5, '0', STR_PAD_LEFT);
        return date('ymd') . $time . $rand;
    }
}

if (!function_exists('get_token')) {
    /**
     * 获取七牛上传token.
     *
     * @param string $bucket 七牛bucket
     * @param string $key 文件名
     * @param int $expires 过期时间
     */
    function get_token(string $bucket, string $key = '', int $expires = 7200): array
    {
        if (!$key) {
            $key = md5(microtime());
        }

        $token = (new Auth(env('QN_AK'), env('QN_SK')))->uploadToken($bucket, $key, $expires);
        return ['file_name' => $key, 'token' => $token];
    }
}

if (!function_exists('get_url')) {
    /**
     * 获取七牛访问url.
     *
     * @param string $key 文件名
     * @param string $domain 访问域名
     * @param int $expires 过期时间
     */
    function get_url(string $key, string $domain = '', int $expires = 7200): string
    {
        if (!$key) {
            return '';
        }

        if (!$domain) {
            $domain = env('QN_BASE_URL');
        }

        if ($domain && substr($domain, -1, 1) != '/') {
            $domain .= '/';
        }

        return (new Auth(env('QN_AK'), env('QN_SK')))->privateDownloadUrl($domain . $key, $expires);
    }
}

if (!function_exists('qiniu_delete')) {
    function qiniu_delete(string $key): array
    {
        if (!$key) {
            return [];
        }
        $authInfo = new Auth(env('QN_AK'), env('QN_SK'));
        $bucket   = new BucketManager($authInfo, null);
        // todo 目前删除文件删除不掉 后面核对下 bucket的权限配置
        $bucket->delete(env('QN_BASE_BK'), $key);
        return [];
    }
}

if (!function_exists('genSnowflakeId')) {
    /**
     * 获取雪花算法ID.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    function genSnowflakeId(?Meta $meta = null): int
    {
        return di()->get(IdGeneratorInterface::class)->generate($meta);
    }
}

if (!function_exists('getImId')) {
    /**
     * 获取IM唯一标识.
     *
     * @param $uid
     */
    function getImId($uid): string
    {
        return 'u_' . $uid;
    }
}

if (!function_exists('debugTime')) {
    /**
     * 时间调试.
     * @param $name
     */
    function debugTime($name): string
    {
        static $lastTime = 0;
        $now = microtime(true);
        if (!$lastTime) {
            $diff = 0;
        } else {
            $diff = ($now - $lastTime) * 1000;
        }

        $lastTime = $now;

        $s = $name . '时间差：' . $diff . "\r\n";
        echo $s;
        return $s;
    }
}

if (!function_exists('getMinMaxUid')) {
    /**
     * 返回最小最大uid.
     *
     * @param $uid_one
     * @param $uid_two
     */
    function getMinMaxUid($uid_one, $uid_two): string
    {
        $min_uid = min($uid_one, $uid_two);
        $max_uid = max($uid_one, $uid_two);
        return $min_uid . '_' . $max_uid;
    }
}

if (!function_exists('dd')) {
    /**
     * 代码调试 打印 需打印的字符、数组、对象等.
     * @param $message
     * @param $description
     */
    function dd($message, $description = null)
    {
        echo '========================>>> ' . $description . " start\n";
        if (is_array($message)) {
            echo var_export($message, true);
        } elseif (is_string($message)) {
            echo $message . "\n";
        } else {
            var_dump($message);
        }
        echo '========================>>> ' . $description . " end\n";
    }
}

if (!function_exists('diffBetweenTwoDays')) {
    /**
     * @param $day1
     * @param $day2
     * @return false|float|int
     */
    function diffBetweenTwoDays($day1, $day2)
    {
        $second1 = strtotime($day1);
        $second2 = strtotime($day2);
        if ($second1 < $second2) {
            $tmp     = $second2;
            $second2 = $second1;
            $second1 = $tmp;
        }
        $day = ceil(($second1 - $second2) / 86400);
        return $day <= 0 ? 1 : $day;
    }
}

if (!function_exists('get_array_column')) {
    /**
     * @param $data
     * @param $field
     */
    function get_array_column($data, $field): array
    {
        $aRet = [];
        if (!empty($data)) {
            foreach ($data as $k => $v) {
                if (!$field || in_array($k, $field)) {
                    $aRet[$k] = $v;
                }
            }
        }

        return $aRet;
    }
}

if (!function_exists('is_test')) {
    /**
     * 是否测试环境.
     */
    function is_test(): bool
    {
        return env('APP_ENV') != 'pro';
    }
}

if (!function_exists('getMicroSecTime')) {
    function getMicroSecTime(): float
    {
        [$m_sec, $sec] = explode(' ', microtime());
        return (float)sprintf('%.0f', (floatval($m_sec) + floatval($sec)) * 1000);
    }
}
if (!function_exists('getMicrotimeFloat')) {
    /**
     * @return mixed|string
     */
    function getMicrotimeFloat()
    {
        [$u, $s] = explode(' ', microtime());
        return $u + $s;
    }
}

if (!function_exists('objectToArray')) {
    /**
     * 对象转数组.
     *
     * @param $obj
     */
    function objectToArray($obj): array
    {
        $arr = (array)$obj;
        foreach ($arr as $k => $v) {
            if (gettype($v) == 'resource') {
                return [];
            }
            if (gettype($v) == 'object' || gettype($v) == 'array') {
                $arr[$k] = objectToArray($v);
            }
        }

        return $arr;
    }
}

if (!function_exists('humanNumber')) {
    /**
     * 数量 转化成 可读数.
     * @param $intVal
     * @param string $type number 数字， rate 比例 (0.10 ， 0.156等)
     */
    function humanNumber($intVal, string $type = 'number'): string
    {
        if ($type == 'rate') {
            return ($intVal * 100) . '%';
        }

        if ($type == 'person') {
            return $intVal . '人';
        }

        if ($type == 'time') {
            return sprintf('%.2f', $intVal / 60) . '小时';
        }

        if ($intVal <= 0 || $intVal >= PHP_INT_MAX) {
            return "{$intVal}";
        }

        if ($intVal < 100000) {
            return "{$intVal}";
        }
        if ($intVal < 1000000) {
            return sprintf('%.2f万', $intVal / 10000);
        }
        if ($intVal < 10000000) {
            return sprintf('%.2f百万', $intVal / 1000000);
        }
        if ($intVal < 100000000) {
            return sprintf('%.2f千万', $intVal / 10000000);
        }

        return sprintf('%.2f亿', $intVal / 100000000);
    }
}

if (!function_exists('getMonday')) {
    /**
     * 获取每周的星期一
     * @return false|string
     */
    function getMonday()
    {
        $w    = date('w') == 0 ? 7 : date('w');
        $time = time();
        return date('Ymd', $time - (($w - 1) * 86400));
    }
}


if (!function_exists('getWeekNumber')) {
    /**
     * 获取时间是第几周
     * @return int
     */
    function getWeekNumber($today = 0): int
    {
        !$today && $today = time();
        //2023-09-10 为周日
        $baseTime    = strtotime('2023-09-10 00:00:00');
        $week_number = ceil(($today - $baseTime) / (7 * 86400));
        return (int)$week_number;
    }
}


if (!function_exists('getWeekNumberBeg')) {
    /**
     * 获取时间是第几周
     * @param $weekNumber
     * @return int
     */
    function getWeekNumberBeg($weekNumber): int
    {
        //2023-09-10 为周日
        $baseTime = strtotime('2023-09-10 00:00:00');

        return abs($weekNumber - 1) * 7 * 86400 + $baseTime;
    }
}


if (!function_exists('qn_upload')) {
    /**
     * 上传文件内容到七牛云.
     * @param $bucket
     * @param $key
     * @param $content
     * @return mixed
     * @throws Exception
     */
    function qn_upload($bucket, $key, $content)
    {
        $aToken    = get_token($bucket, $key, 3600);
        $uploadMgr = new UploadManager();
        [$ret, $err] = $uploadMgr->put($aToken['token'], $key, $content);
        if ($err != null) {
            return $err;
        }
        return $ret;
    }
}

if (!function_exists('price_format')) {
    /**
     * 价格格式化.
     * @param mixed $price
     */
    function price_format($price): string
    {
        return sprintf('%.2f', bcdiv((string)$price, '100', 4));
    }
}

if (!function_exists('round_format')) {
    /**
     * 四舍五入格式化.
     * @param mixed $number
     */
    function round_format($number, int $precision = 0): string
    {
        return sprintf("%.{$precision}f", (string)$number);
    }
}

if (!function_exists('get_lang_image')) {
    /**
     * 获取多语言图片.
     *
     * @param $key
     * @param string $lang
     * @return mixed|string
     */
    function get_lang_image($key, string $lang = 'en')
    {
        if (empty($key)) {
            return '';
        }
        $json = json_decode($key, true);
        if (!$json) {
            return get_image($key);
        }
        $defaultImageKey = empty($json['en']) ? "" : $json['en'];
        $imageKey        = empty($json[$lang]) ? $defaultImageKey : $json[$lang];
        return get_image($imageKey);
    }
}


if (!function_exists('getMultiples')) {
    function getMultiples($probability)
    {
        // 计算总概率
        $bi = 1000000;
        //放大倍数
        $bei = [];
        foreach ($probability as $k => $v) {
            $bei[$k] = intval(bcmul(strval($v),strval($bi)));
        }
        $totalProbability = array_sum($bei);
        // 生成一个随机数，用于确定抽奖结果
        $randomNumber = mt_rand(1, $totalProbability);
        // 根据随机数确定抽奖结果
        $winningPrize   = 0;
        $probabilitySum = 0;

        foreach ($bei as $prize => $probability) {
            $probabilitySum += $probability;
            if ($randomNumber <= $probabilitySum) {
                $winningPrize = $prize;
                break;
            }
        }
        return $winningPrize;
    }
}

if(!function_exists('formatToDaysHours')){
    /**
     * 小时数格式化
     * @param $hours
     * @return string
     */
    function formatToDaysHours($hours): string
    {
        // 计算天数和小时数
        $days = floor($hours / 24);
        $remainingHours = $hours % 24;

        $dayStr = '';
        if($days > 0 && $days <= 1){
            $dayStr = "{$days} day ";
        }else if($days > 1){
            $dayStr = "{$days} days ";
        }

        $hourStr = '';
        if($remainingHours > 0 && $remainingHours <= 1){
            $hourStr = "{$remainingHours} hour";
        }else if($remainingHours > 1){
            $hourStr = "{$remainingHours} hours";
        }
        return $dayStr.$hourStr;
    }
}

if (!function_exists('getNotifyPipeline')) {
    /**
     * 获取通知消息渠道
     * @param bool $isError
     * @return string
     */
    function getNotifyPipeline(bool $isError = false): string
    {
        $appEnv = env('APP_ENV', 'dev');
        if($isError){
            return $appEnv == 'pro' ? 'error_info' : 'error_test';
        }

        return $appEnv == 'pro' ? 'info' : 'test';
    }
}

if (!function_exists('getAppEnvDesc')) {
    /**
     * 获取app环境描述
     * @return string
     */
    function getAppEnvDesc(): string
    {
        $appEnv = env('APP_ENV');
        switch ($appEnv){
            case 'pro':
                $name = '正式环境';
                break;
            case 'test':
                $name = '测试环境';
                break;
            case 'dev':
                $name = '开发环境';
                break;
            default:
                $name = '未知';
        }

        return $name;
    }
}

if (!function_exists('getAppName')) {
    /**
     * 获取app名称
     * @return string
     */
    function getAppName(): string
    {
        return '【海外FoFo】';
    }
}

if(!function_exists('sendNotify')){
    /**
     * 系统通知
     *
     * @param string $title   标题
     * @param string $content  内容(Markdown格式)
     * @param string $level   级别（暂仅支持：info、error）
     * @param array $config   其他发送配置（渠道：Channel、模板：Template、对象：At）
     * @return bool
     */
    function sendNotify(string $title, string $content, string $level = 'info', array $config = []): bool
    {
        if(empty($content)){
            return false;
        }
        $title    = $title ?: '系统通知';
        $level    = strtolower($level);
        $level    = in_array($level, ['info', 'error']) ? $level : 'info';
        $pipeline = getNotifyPipeline($level == 'error');
        $channel  = $config['channel'] ?? WechatChannel::class;
        $template = $config['template'] ?? Markdown::class;
        $at       = $config['at'] ?? ['all'];

        if($channel == WechatChannel::class){
            if($template == Markdown::class){
                $title = "## ".$title;
            }
            $title = $title."\r\n";
        }
        return Notify::make()->setChannel($channel)
            ->setTemplate($template)
            ->setTitle($title)
            ->setText($content)
            ->setAt($at)
            ->setPipeline($pipeline)
            ->send();
    }
}

if (!function_exists('getSnowflakeId')) {
    /**
     * 获取雪花算法ID.
     *    备注：只需判断返回的id是否为0，来确认是否正常生成
     */
    function getSnowflakeId(?Meta $meta = null): int
    {
        try {
            $id = genSnowflakeId($meta);
        } catch (Throwable $e) {
            $id = 0;
            logError('getSnowflakeId fail', [$e->getCode(), $e->getMessage()]);
        }
        return $id;
    }
}

if(!function_exists('acquireRedisLock')){
    /**
     * 锁机制
     *
     * @param callable $callback
     * @param string $lockKey 锁的唯一标识
     * @param array $option 配置
     *           ttl => 锁的过期时间（毫秒），默认1000毫秒
     *           max_retries => 最大重试次数，默认5次
     *           retry_delay => 每次重试的延迟时间（毫秒），默认200毫秒
     * @return void
     * @throws RedisException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws Exception
     */
    function acquireRedisLock(callable $callback, string $lockKey, array $option = [])
    {
        $lockKey    = sprintf('lock:%s',$lockKey);
        $ttl        = intval($option['ttl'] ?? 1000);         // 锁的过期时间（毫秒）
        $maxRetries = intval($option['max_retries'] ?? 5);    // 最大重试次数
        $retryDelay = intval($option['retry_delay'] ?? 200);  // 每次重试的延迟时间（毫秒）
        $lockAcquired = false;
        for ($i = 0; $i < $maxRetries; $i++) {
            // 获取锁（过期时间为 $ttl 毫秒）
            $lock = Redis::get()->set($lockKey, "1", ['NX', 'PX' => $ttl]);
            if ($lock) {
                $lockAcquired = true;
                break;
            }

            // 未获取锁，等待一段时间后重试
            usleep($retryDelay * 1000);
        }

        if ($lockAcquired) {
            try {
                // 执行用户传入的回调函数
                if (is_callable($callback)) {
                    return $callback();
                }
            } finally {
                // 释放锁
                Redis::get()->del($lockKey);
            }
        } else {
            throw new Exception("Unable to acquire lock for key: {$lockKey} after {$maxRetries} retries.");
        }
    }
}

if (!function_exists('getDatesBetween')) {
    /**
     * 获取两个日期范围内的所有日期数组（包含开始和结尾）
     * @param $startDate
     * @param $endDate
     * @return array
     */
    function getDatesBetween($startDate, $endDate): array
    {
        // 创建日期区间
        $period = CarbonPeriod::create($startDate, $endDate);

        // 将日期区间转换为数组
        $dateArray = [];
        foreach ($period as $date) {
            $dateArray[] = $date->format('Y-m-d');
        }

        return $dateArray;
    }
}

if (!function_exists('lockRun')) {
    /**
     * 并发锁执行
     *    仅用于防止同一时刻并发多次执行的需求
     *
     * @param string $key
     * @param callable $callback
     * @param int $ttl
     * @param string $poolName
     * @return void
     */
    function lockRun(string $key, callable $callback, int $ttl = 10, string $poolName = 'default')
    {
        $locker = locker($key);
        if (!$locker->acquire($poolName, $ttl)) {
            return;
        }

        try {
            $callback();
        } finally {
            $locker->release($poolName);
        }
    }
}

if (!function_exists('timeLockRun')) {
    /**
     * 时间范围内单次执行
     *    用于某个时间范围内进执行一次的需求
     *
     * @param string $key
     * @param callable $callback
     * @param int $ttl
     * @param string $poolName
     * @return void
     */
    function timeLockRun(string $key, callable $callback, int $ttl = 10, string $poolName = 'default')
    {
        $locker = locker($key);
        if (!$locker->acquire($poolName, $ttl)) {
            return;
        }

        try {
            $callback();
        } catch (Throwable $e) {
            logError($key, [$ttl, $e->getMessage()]);
        }
    }
}

if (!function_exists('getPeriodRange')) {
    /**
     * 获取周期的起始和结束时间数组
     *
     * @param string $type
     * @param int $time
     * @return array
     */
    function getPeriodRange(string $type = 'week', int $time = 0, bool $isUnix = false): ?array
    {
        !$time && $time = time();
        $type = strtolower(trim($type));
        switch ($type) {
            case 'week':
                $startTime = strtotime('monday this week 00:00:00', $time);
                $endTime   = strtotime('sunday this week 23:59:59', $time);
                $startDate = date('Y-m-d', $startTime);
                $endDate   = date('Y-m-d', $endTime);
                break;
            case 'month':
                $startDate = date('Y-m-01', $time);
                $endDate   = date('Y-m-t', $time);
                $startTime = strtotime($startDate.' 00:00:00', $time);
                $endTime   = strtotime($endDate.' 23:59:59', $time);
                break;
            default:
                return null;
        }
        if($isUnix){
            return [$startTime, $endTime];
        }
        return [$startDate, $endDate];
    }
}