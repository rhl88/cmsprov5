<?php

namespace Tests\Unit\CmsproForum;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 论坛测试基类，负责创建论坛相关表结构
 * 不使用 RefreshDatabase，因为系统核心表不在迁移文件中，
 * 而是通过 install.sql 创建。手动管理内存数据库的表创建和数据清理。
 */
abstract class ForumTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 加载论坛助手函数（forum_config/forum_url/forum_display_user 等）。
        // 生产环境由 ServiceProvider::register 中 require_once 加载，
        // Unit 测试不注册应用 ServiceProvider，此处手动加载以保证 Service 层可用。
        require_once base_path('app/Apps/CmsproForum/helpers.php');

        $this->createAllTables();
    }

    protected function tearDown(): void
    {
        // 清理论坛表数据，保留表结构
        $this->cleanForumData();
        parent::tearDown();
    }

    /**
     * 创建所有表（系统核心表 + 论坛表）
     */
    protected function createAllTables(): void
    {
        $this->createSystemTables();
        $this->createForumTables();
    }

    /**
     * 清理论坛相关表数据
     */
    protected function cleanForumData(): void
    {
        $tables = [
            'app_cmspro_forum_user_badges',
            'app_cmspro_forum_badges',
            'app_cmspro_forum_reports',
            'app_cmspro_forum_follows',
            'app_cmspro_forum_favorites',
            'app_cmspro_forum_likes',
            'app_cmspro_forum_topic_tags',
            'app_cmspro_forum_tags',
            'app_cmspro_forum_replies',
            'app_cmspro_forum_topics',
            'app_cmspro_forum_categories',
            'app_cmspro_forum_stats',
            'app_cmspro_forum_user_settings',
            'app_cmspro_forum_blacklists',
            'config_items',
            'config_groups',
            'users',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    }

    /**
     * 创建系统核心表（兼容 SQLite 内存数据库）
     * 这些表在 AppServiceProvider boot 过程中被查询，必须存在
     */
    protected function createSystemTables(): void
    {
        // 前台用户表
        if (!Schema::hasTable('users')) {
            Schema::create('users', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('username', 50)->unique();
                $table->string('email', 100)->nullable()->unique();
                $table->string('phone', 20)->nullable();
                $table->string('password', 255)->default('');
                $table->string('nickname', 50)->nullable();
                $table->string('avatar', 255)->nullable();
                $table->unsignedTinyInteger('gender')->default(0);
                $table->date('birthday')->nullable();
                $table->string('signature', 255)->nullable();
                $table->unsignedBigInteger('group_id')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('email_verified_at')->nullable();
                $table->timestamp('phone_verified_at')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->unsignedInteger('login_count')->default(0);
                $table->string('remember_token', 100)->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 用户组表
        if (!Schema::hasTable('user_groups')) {
            Schema::create('user_groups', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('description', 255)->nullable();
                $table->string('icon', 50)->nullable();
                $table->string('color', 20)->nullable();
                $table->unsignedTinyInteger('is_default')->default(0);
                $table->integer('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 用户第三方绑定表
        if (!Schema::hasTable('user_third_party')) {
            Schema::create('user_third_party', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->string('platform', 20);
                $table->string('platform_user_id', 100);
                $table->string('nickname', 100)->nullable();
                $table->string('avatar', 255)->nullable();
                $table->text('raw_data')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 后台管理员表
        if (!Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('username', 50);
                $table->string('password', 255);
                $table->string('name', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('avatar', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->unsignedInteger('login_count')->default(0);
                $table->timestamp('password_changed_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 后台角色表
        if (!Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('description', 255)->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 后台权限表
        if (!Schema::hasTable('admin_permissions')) {
            Schema::create('admin_permissions', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 100);
                $table->string('code', 100)->unique();
                $table->string('module', 50)->nullable();
                $table->string('app_id', 50)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 后台菜单表
        if (!Schema::hasTable('admin_menus')) {
            Schema::create('admin_menus', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('name', 50);
                $table->string('icon', 100)->nullable();
                $table->string('path', 255)->nullable();
                $table->string('component', 255)->nullable();
                $table->string('permission_code', 100)->nullable();
                $table->unsignedTinyInteger('type')->default(2);
                $table->unsignedTinyInteger('visible')->default(1);
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->string('terminal_type', 20)->default('admin');
                $table->string('app_id', 50)->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 菜单终端类型表
        if (!Schema::hasTable('admin_menu_terminals')) {
            Schema::create('admin_menu_terminals', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('type', 20)->unique();
                $table->string('name', 50);
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 管理员-角色关联表
        if (!Schema::hasTable('admin_user_roles')) {
            Schema::create('admin_user_roles', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['user_id', 'role_id']);
            });
        }

        // 角色-权限关联表
        if (!Schema::hasTable('admin_role_permissions')) {
            Schema::create('admin_role_permissions', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('permission_id');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['role_id', 'permission_id']);
            });
        }

        // 角色-菜单关联表
        if (!Schema::hasTable('admin_role_menus')) {
            Schema::create('admin_role_menus', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('menu_id');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['role_id', 'menu_id']);
            });
        }

        // 操作日志表
        if (!Schema::hasTable('admin_operation_logs')) {
            Schema::create('admin_operation_logs', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('module', 50)->nullable();
                $table->string('action', 50)->nullable();
                $table->string('method', 10)->nullable();
                $table->string('path', 500)->nullable();
                $table->text('params')->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->text('error_message')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 配置分组表
        if (!Schema::hasTable('config_groups')) {
            Schema::create('config_groups', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('app_id', 50)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 配置项表
        if (!Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('group_id');
                $table->string('name', 100);
                $table->string('code', 100);
                $table->text('value')->nullable();
                $table->string('type', 20)->default('text');
                $table->text('options')->nullable();
                $table->string('tips', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['group_id', 'code']);
            });
        }

        // 应用表
        if (!Schema::hasTable('apps')) {
            Schema::create('apps', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('app_id', 50)->unique();
                $table->string('name', 100);
                $table->string('description', 255)->nullable();
                $table->string('version', 20)->default('1.0.0');
                $table->string('author', 100)->nullable();
                $table->string('icon', 255)->nullable();
                $table->string('path', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedTinyInteger('is_system')->default(0);
                $table->json('manifest')->nullable();
                $table->timestamp('install_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 应用依赖关系表
        if (!Schema::hasTable('app_dependencies')) {
            Schema::create('app_dependencies', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('app_id', 50);
                $table->string('depend_app_id', 50);
                $table->string('depend_version', 20)->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['app_id', 'depend_app_id']);
            });
        }

        // 应用操作日志表
        if (!Schema::hasTable('app_operation_logs')) {
            Schema::create('app_operation_logs', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('app_id', 50);
                $table->string('operation', 50);
                $table->string('version', 20)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->text('detail')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 附件表
        if (!Schema::hasTable('attachments')) {
            Schema::create('attachments', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('group_id')->nullable();
                $table->string('name', 255);
                $table->string('path', 500);
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->string('extension', 20)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('storage', 20)->default('local');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 附件分组表
        if (!Schema::hasTable('attachment_groups')) {
            Schema::create('attachment_groups', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 内容表
        if (!Schema::hasTable('contents')) {
            Schema::create('contents', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('category_id')->nullable();
                $table->unsignedBigInteger('model_id')->nullable();
                $table->string('title', 200);
                $table->longText('content')->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('publish_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 内容分类表
        if (!Schema::hasTable('content_categories')) {
            Schema::create('content_categories', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->unsignedBigInteger('model_id')->nullable();
                $table->string('name', 50);
                $table->string('description', 255)->nullable();
                $table->string('icon', 100)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 内容模型表
        if (!Schema::hasTable('content_models')) {
            Schema::create('content_models', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('alias', 50);
                $table->string('table_name', 50);
                $table->string('description', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 内容模型字段表
        if (!Schema::hasTable('content_model_fields')) {
            Schema::create('content_model_fields', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('model_id');
                $table->string('name', 50);
                $table->string('field', 50);
                $table->string('type', 30);
                $table->unsignedInteger('length')->default(255);
                $table->string('form_type', 30)->default('text');
                $table->text('form_config')->nullable();
                $table->string('default_value', 255)->nullable();
                $table->string('validation', 255)->nullable();
                $table->unsignedTinyInteger('is_list')->default(1);
                $table->unsignedTinyInteger('is_form')->default(1);
                $table->unsignedTinyInteger('is_search')->default(0);
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    /**
     * 创建论坛所需的所有表（兼容 SQLite 内存数据库）
     */
    protected function createForumTables(): void
    {
        // 版块表
        if (!Schema::hasTable('app_cmspro_forum_categories')) {
            Schema::create('app_cmspro_forum_categories', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('name', 50);
                $table->string('slug', 50)->unique();
                $table->string('description', 255)->nullable();
                $table->string('icon', 100)->nullable();
                $table->integer('sort')->default(0);
                $table->integer('topic_count')->default(0);
                $table->integer('reply_count')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 帖子表
        if (!Schema::hasTable('app_cmspro_forum_topics')) {
            Schema::create('app_cmspro_forum_topics', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('category_id');
                $table->unsignedBigInteger('classification_id')->nullable();
                $table->unsignedBigInteger('user_id');
                $table->string('title', 200);
                $table->longText('content');
                $table->integer('view_count')->default(0);
                $table->integer('reply_count')->default(0);
                $table->integer('like_count')->default(0);
                $table->integer('favorite_count')->default(0);
                $table->unsignedTinyInteger('is_top')->default(0);
                $table->unsignedTinyInteger('is_essence')->default(0);
                $table->unsignedTinyInteger('is_closed')->default(0);
                $table->unsignedTinyInteger('is_hidden')->default(0);
                $table->integer('reward_points')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->string('ip_address', 45)->default('');
                $table->string('ip_province', 50)->default('');
                $table->string('ip_city', 50)->default('');
                $table->string('ip_isp', 50)->default('');
                $table->timestamp('last_reply_time')->nullable();
                $table->unsignedBigInteger('last_reply_user_id')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 回复表
        if (!Schema::hasTable('app_cmspro_forum_replies')) {
            Schema::create('app_cmspro_forum_replies', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('topic_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->text('content');
                $table->integer('like_count')->default(0);
                $table->unsignedTinyInteger('is_best')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->string('ip_address', 45)->default('');
                $table->string('ip_province', 50)->default('');
                $table->string('ip_city', 50)->default('');
                $table->string('ip_isp', 50)->default('');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 标签表
        if (!Schema::hasTable('app_cmspro_forum_tags')) {
            Schema::create('app_cmspro_forum_tags', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 30);
                $table->string('slug', 30)->unique();
                $table->integer('topic_count')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 帖子标签关联表
        if (!Schema::hasTable('app_cmspro_forum_topic_tags')) {
            Schema::create('app_cmspro_forum_topic_tags', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('topic_id');
                $table->unsignedBigInteger('tag_id');
            });
        }

        // 点赞表
        if (!Schema::hasTable('app_cmspro_forum_likes')) {
            Schema::create('app_cmspro_forum_likes', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('likeable_id');
                $table->string('likeable_type', 30);
                $table->timestamp('create_time')->nullable();
                $table->unique(['user_id', 'likeable_id', 'likeable_type']);
            });
        }

        // 收藏表
        if (!Schema::hasTable('app_cmspro_forum_favorites')) {
            Schema::create('app_cmspro_forum_favorites', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('topic_id');
                $table->timestamp('create_time')->nullable();
                $table->unique(['user_id', 'topic_id']);
            });
        }

        // 关注表
        if (!Schema::hasTable('app_cmspro_forum_follows')) {
            Schema::create('app_cmspro_forum_follows', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('followable_id');
                $table->string('followable_type', 30);
                $table->timestamp('create_time')->nullable();
                $table->unique(['user_id', 'followable_id', 'followable_type']);
            });
        }

        // 举报表
        if (!Schema::hasTable('app_cmspro_forum_reports')) {
            Schema::create('app_cmspro_forum_reports', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('reportable_id');
                $table->string('reportable_type', 30);
                $table->string('reason', 200);
                $table->text('description')->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedBigInteger('handler_id')->nullable();
                $table->string('handle_result', 255)->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 勋章定义表
        if (!Schema::hasTable('app_cmspro_forum_badges')) {
            Schema::create('app_cmspro_forum_badges', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 30);
                $table->string('description', 255)->nullable();
                $table->string('icon', 100);
                $table->string('type', 10)->default('auto');
                $table->string('condition', 100)->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 用户勋章表
        if (!Schema::hasTable('app_cmspro_forum_user_badges')) {
            Schema::create('app_cmspro_forum_user_badges', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('badge_id');
                $table->timestamp('create_time')->nullable();
                $table->unique(['user_id', 'badge_id']);
            });
        }

        // 统计表
        if (!Schema::hasTable('app_cmspro_forum_stats')) {
            Schema::create('app_cmspro_forum_stats', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->date('stat_date')->unique();
                $table->integer('topic_count')->default(0);
                $table->integer('reply_count')->default(0);
                $table->integer('active_user_count')->default(0);
                $table->integer('new_user_count')->default(0);
                $table->timestamp('create_time')->nullable();
            });
        }

        // 用户禁言表
        if (!Schema::hasTable('app_cmspro_forum_user_bans')) {
            Schema::create('app_cmspro_forum_user_bans', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('admin_id')->default(0);
                $table->string('reason', 500)->default('');
                $table->timestamp('expired_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 用户设置表（p3f 新增：通知/隐私/偏好 JSON 设置 + 账号停用时间，与迁移 timestamps 列一致）
        if (!Schema::hasTable('app_cmspro_forum_user_settings')) {
            Schema::create('app_cmspro_forum_user_settings', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->json('notify_settings')->nullable();
                $table->json('privacy_settings')->nullable();
                $table->json('preference_settings')->nullable();
                $table->timestamp('deactivated_at')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
                $table->unique('user_id');
            });
        }

        // 黑名单表（p3f 新增：用户屏蔽关系）
        if (!Schema::hasTable('app_cmspro_forum_blacklists')) {
            Schema::create('app_cmspro_forum_blacklists', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('blocked_user_id');
                $table->string('reason', 200)->default('');
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
                $table->unique(['user_id', 'blocked_user_id']);
            });
        }
    }

    /**
     * 创建测试用户
     */
    protected function createUser(array $overrides = []): \App\Models\User
    {
        return \App\Models\User::create(array_merge([
            'username' => 'testuser' . uniqid(),
            'email' => 'test' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'nickname' => '测试用户',
            'status' => 1,
        ], $overrides));
    }

    /**
     * 创建测试版块
     */
    protected function createCategory(array $overrides = []): \App\Apps\CmsproForum\Models\Category
    {
        return \App\Apps\CmsproForum\Models\Category::create(array_merge([
            'parent_id' => 0,
            'name' => '测试版块' . uniqid(),
            'slug' => 'test-' . uniqid(),
            'description' => '测试版块描述',
            'sort' => 0,
            'topic_count' => 0,
            'reply_count' => 0,
            'status' => 1,
        ], $overrides));
    }

    /**
     * 创建测试帖子
     */
    protected function createTopic(array $overrides = []): \App\Apps\CmsproForum\Models\Topic
    {
        return \App\Apps\CmsproForum\Models\Topic::create(array_merge([
            'category_id' => 1,
            'user_id' => 1,
            'title' => '测试帖子' . uniqid(),
            'content' => '这是测试内容',
            'view_count' => 0,
            'reply_count' => 0,
            'like_count' => 0,
            'favorite_count' => 0,
            'is_top' => 0,
            'is_essence' => 0,
            'is_closed' => 0,
            'is_hidden' => 0,
            'reward_points' => 0,
            'status' => 1,
        ], $overrides));
    }

    /**
     * 创建测试回复
     */
    protected function createReply(array $overrides = []): \App\Apps\CmsproForum\Models\Reply
    {
        return \App\Apps\CmsproForum\Models\Reply::create(array_merge([
            'topic_id' => 1,
            'user_id' => 1,
            'parent_id' => 0,
            'content' => '测试回复内容',
            'like_count' => 0,
            'is_best' => 0,
            'status' => 1,
        ], $overrides));
    }

    /**
     * 创建测试标签
     */
    protected function createTag(array $overrides = []): \App\Apps\CmsproForum\Models\Tag
    {
        return \App\Apps\CmsproForum\Models\Tag::create(array_merge([
            'name' => '测试标签' . uniqid(),
            'slug' => 'tag-' . uniqid(),
            'topic_count' => 0,
        ], $overrides));
    }

    /**
     * 创建论坛配置项
     */
    protected function createConfigItem(string $name, mixed $value, string $type = 'text'): \App\Models\ConfigItem
    {
        return \App\Models\ConfigItem::create([
            'group_id' => 0,
            'name' => $name,
            'code' => 'app_cmspro_forum_' . $name,
            'value' => $value,
            'type' => $type,
            'sort' => 0,
            'status' => 1,
        ]);
    }
}
