<?php

if (!function_exists('comment_url')) {
    /**
     * 生成评论前端URL
     */
    function comment_url($path = '')
    {
        return '/api/comment/' . ltrim($path, '/');
    }
}
