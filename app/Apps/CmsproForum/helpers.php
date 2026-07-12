<?php

use Carbon\Carbon;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;

if (!function_exists('forum_config')) {
    /**
     * 获取论坛配置值（优先数据库，回退配置文件）
     *
     * 后台设置存储在 config_items 表中，优先读取；
     * 若数据库无记录则回退到 config/forum.php 的默认值。
     *
     * @param string $key 配置键名（不含前缀），如 'topics_per_page'
     * @param mixed $default 默认值
     * @return mixed 配置值
     */
    function forum_config(string $key, $default = null)
    {
        $cacheKey = "forum:config:{$key}";
        return Cache::remember($cacheKey, 3600, function () use ($key, $default) {
            try {
                $value = ConfigItem::where('code', 'app_cmspro_forum_' . $key)->value('value');
                if ($value !== null) {
                    // 数值型配置项做类型转换
                    if (in_array($key, ['topics_per_page', 'replies_per_page', 'home_topics_per_page', 'sub_replies_per_page', 'flood_interval', 'flood_max_per_hour'])) {
                        return is_numeric($value) ? (int) $value : $default;
                    }
                    return $value;
                }
            } catch (\Throwable $e) {
                // 数据库不可用时静默降级
            }
            return config('apps.cmspro.forum.' . $key, $default);
        });
    }
}

if (!function_exists('forum_url')) {
    /**
     * 生成论坛前端URL
     *
     * 根据论坛访问模式（域名绑定/路径前缀）生成对应格式的URL
     *
     * @param string $path 相对路径（不含前缀）
     * @return string 完整URL
     */
    function forum_url($path = '')
    {
        $accessMode = forum_config('access_mode', 'path');

        if ($accessMode === 'domain') {
            $domainConfig = forum_config('access_domain', '');
            $domains = array_map('trim', explode(',', $domainConfig));
            $domains = array_filter($domains);

            // 优先使用当前请求匹配的域名，否则取第一个
            $currentHost = request()->getHost();
            $domain = in_array($currentHost, $domains) ? $currentHost : ($domains[0] ?? '');

            if (!empty($domain)) {
                $scheme = request()->isSecure() ? 'https' : 'http';
                $base = rtrim($scheme . '://' . $domain, '/');
                return $path !== '' ? $base . '/' . ltrim($path, '/') : $base;
            }
        }

        $prefix = forum_config('access_path', 'forum');
        $base = '/' . trim($prefix, '/');
        return $path !== '' ? $base . '/' . ltrim($path, '/') : $base;
    }
}

if (!function_exists('forum_time_ago')) {
    /**
     * 中文相对时间格式化
     *
     * 将时间转换为"3分钟前"、"2小时前"、"5天前"等中文格式
     *
     * @param mixed $time Carbon 实例或可解析的时间字符串
     * @return string 中文相对时间
     */
    function forum_time_ago($time)
    {
        if (!$time) {
            return '';
        }

        if (is_string($time)) {
            try {
                $time = Carbon::parse($time);
            } catch (\Throwable $e) {
                return '';
            }
        }

        if (!$time instanceof Carbon) {
            return '';
        }

        $diffSeconds = abs(Carbon::now()->diffInSeconds($time));

        if ($diffSeconds < 60) {
            return '刚刚';
        } elseif ($diffSeconds < 3600) {
            $minutes = floor($diffSeconds / 60);
            return $minutes . '分钟前';
        } elseif ($diffSeconds < 86400) {
            $hours = floor($diffSeconds / 3600);
            return $hours . '小时前';
        } elseif ($diffSeconds < 2592000) {
            $days = floor($diffSeconds / 86400);
            return $days . '天前';
        } elseif ($diffSeconds < 31536000) {
            $months = floor($diffSeconds / 2592000);
            return $months . '个月前';
        } else {
            $years = floor($diffSeconds / 31536000);
            return $years . '年前';
        }
    }
}

if (!function_exists('forum_mask_ip')) {
    /**
     * IP地址脱敏处理
     *
     * IPv4: 192.168.1.1 -> 192.***.*.1
     * IPv6: 2001:db8:85a3::1 -> 2001:***:***::1
     *
     * @param string $ip 原始IP地址
     * @return string 脱敏后的IP地址
     */
    function forum_mask_ip(string $ip): string
    {
        if (empty($ip)) {
            return '';
        }

        // IPv4脱敏：保留首尾段，中间替换为*
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            if (count($parts) === 4) {
                return $parts[0] . '.***.*.' . $parts[3];
            }
        }

        // IPv6脱敏：保留前两段和最后一段，中间替换为*
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            // 展开IPv6为完整格式再分段
            $expanded = inet_pton($ip);
            if ($expanded === false) {
                return $ip;
            }
            $hex = bin2hex($expanded);
            // 每4个字符一组
            $groups = str_split($hex, 4);
            $count = count($groups);
            if ($count >= 6) {
                $masked = array_fill(2, $count - 3, '****');
                return implode(':', array_merge(
                    array_slice($groups, 0, 2),
                    $masked,
                    [array_slice($groups, -1)[0]]
                ));
            }
        }

        return $ip;
    }
}
