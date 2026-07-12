<?php

namespace App\Apps\CmsproComment;

use App\Services\HookManager;

class Hooks
{
    public function register(HookManager $hooks): void
    {
        $hooks->registerFilter('comment.before_create', [$this, 'filterCommentData'], 10, 'cmspro.comment');
        $hooks->registerAction('comment.after_create', [$this, 'onCommentCreated'], 10, 'cmspro.comment');
        $hooks->registerAction('comment.after_audit', [$this, 'onCommentAudited'], 10, 'cmspro.comment');
        $hooks->registerAction('comment.before_delete', [$this, 'onCommentBeforeDelete'], 10, 'cmspro.comment');
        $hooks->registerAction('comment.after_delete', [$this, 'onCommentDeleted'], 10, 'cmspro.comment');
    }

    public function filterCommentData($data)
    {
        return $data;
    }

    public function onCommentCreated($comment): void
    {
        // 评论创建后的扩展点
    }

    public function onCommentAudited($comment, $action): void
    {
        // 评论审核后的扩展点
    }

    public function onCommentBeforeDelete($comment): void
    {
        // 评论删除前的扩展点
    }

    public function onCommentDeleted($comment): void
    {
        // 评论删除后的扩展点
    }
}
