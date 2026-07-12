<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $comments = [

        // ==================== 系统核心表 ====================

        'users' => [
            'comment' => '前台用户表',
            'columns' => [
                'id' => '主键ID',
                'username' => '用户名',
                'email' => '邮箱地址',
                'phone' => '手机号码',
                'password' => '密码（bcrypt加密）',
                'nickname' => '昵称',
                'avatar' => '头像URL',
                'gender' => '性别：0-未知 1-男 2-女',
                'birthday' => '出生日期',
                'signature' => '个性签名',
                'group_id' => '用户组ID，关联user_groups表',
                'status' => '状态：0-禁用 1-启用',
                'email_verified_at' => '邮箱验证时间',
                'phone_verified_at' => '手机验证时间',
                'last_login_at' => '最后登录时间',
                'last_login_ip' => '最后登录IP地址',
                'login_count' => '累计登录次数',
                'remember_token' => '记住我Token',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_users' => [
            'comment' => '后台管理员表',
            'columns' => [
                'id' => '主键ID',
                'username' => '管理员用户名',
                'password' => '密码（bcrypt加密）',
                'name' => '真实姓名',
                'email' => '邮箱地址',
                'phone' => '手机号码',
                'avatar' => '头像URL',
                'status' => '状态：0-禁用 1-启用',
                'last_login_at' => '最后登录时间',
                'last_login_ip' => '最后登录IP地址',
                'login_count' => '累计登录次数',
                'password_changed_at' => '密码最后修改时间',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_roles' => [
            'comment' => '后台角色表',
            'columns' => [
                'id' => '主键ID',
                'name' => '角色名称',
                'code' => '角色编码（如super_admin）',
                'description' => '角色描述',
                'parent_id' => '父角色ID，用于树形结构',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_permissions' => [
            'comment' => '后台权限表',
            'columns' => [
                'id' => '主键ID',
                'name' => '权限名称',
                'code' => '权限编码（如admin.user.store）',
                'module' => '所属模块',
                'app_id' => '所属应用ID，NULL表示系统权限',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_menus' => [
            'comment' => '后台菜单表',
            'columns' => [
                'id' => '主键ID',
                'parent_id' => '父菜单ID，用于树形结构',
                'name' => '菜单名称',
                'icon' => '菜单图标CSS类名',
                'path' => '路由路径',
                'component' => '前端组件路径',
                'permission_code' => '关联权限编码',
                'type' => '类型：1-目录 2-菜单 3-按钮',
                'visible' => '是否可见：0-隐藏 1-显示',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'terminal_type' => '终端类型',
                'app_id' => '所属应用ID，NULL表示系统菜单',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_menu_terminals' => [
            'comment' => '菜单终端类型表',
            'columns' => [
                'id' => '主键ID',
                'type' => '终端类型标识',
                'name' => '终端类型名称',
                'description' => '终端类型描述',
                'sort' => '排序值',
                'status' => '状态',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_user_roles' => [
            'comment' => '管理员-角色关联表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '管理员ID，关联admin_users表',
                'role_id' => '角色ID，关联admin_roles表',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_role_permissions' => [
            'comment' => '角色-权限关联表',
            'columns' => [
                'id' => '主键ID',
                'role_id' => '角色ID，关联admin_roles表',
                'permission_id' => '权限ID，关联admin_permissions表',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_role_menus' => [
            'comment' => '角色-菜单关联表',
            'columns' => [
                'id' => '主键ID',
                'role_id' => '角色ID，关联admin_roles表',
                'menu_id' => '菜单ID，关联admin_menus表',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'admin_operation_logs' => [
            'comment' => '操作日志表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '操作人ID，关联admin_users表',
                'module' => '操作模块',
                'action' => '操作动作',
                'method' => 'HTTP请求方法',
                'path' => '请求路径',
                'params' => '请求参数（JSON）',
                'ip' => '操作IP地址',
                'user_agent' => '浏览器User-Agent',
                'status' => '操作状态',
                'error_message' => '错误信息',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'config_groups' => [
            'comment' => '配置分组表',
            'columns' => [
                'id' => '主键ID',
                'name' => '分组名称',
                'code' => '分组编码（唯一标识）',
                'app_id' => '所属应用ID，NULL表示系统配置组',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'config_items' => [
            'comment' => '配置项表',
            'columns' => [
                'id' => '主键ID',
                'group_id' => '分组ID，关联config_groups表',
                'name' => '配置项名称',
                'code' => '配置项编码（唯一标识）',
                'value' => '配置值',
                'type' => '类型：text/switch/select/image/number/textarea/password',
                'options' => '选项列表（JSON，select类型用）',
                'tips' => '提示信息',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'attachments' => [
            'comment' => '附件表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '上传者ID',
                'name' => '原始文件名',
                'path' => '存储路径',
                'url' => '访问URL',
                'mime_type' => 'MIME类型',
                'extension' => '文件扩展名',
                'size' => '文件大小（字节）',
                'hash' => '文件哈希值（用于去重）',
                'disk' => '存储磁盘标识',
                'category' => '附件分类',
                'group_id' => '分组ID，关联attachment_groups表',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'attachment_groups' => [
            'comment' => '附件分组表',
            'columns' => [
                'id' => '主键ID',
                'name' => '分组名称',
                'code' => '分组编码（唯一标识）',
                'description' => '分组描述',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'content_models' => [
            'comment' => '内容模型表',
            'columns' => [
                'id' => '主键ID',
                'name' => '模型名称',
                'alias' => '模型别名',
                'description' => '模型描述',
                'table_name' => '对应数据表名',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'is_default' => '是否默认模型：0-否 1-是',
                'field_config' => '字段配置（JSON）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'content_model_fields' => [
            'comment' => '内容模型字段表',
            'columns' => [
                'id' => '主键ID',
                'model_id' => '模型ID，关联content_models表',
                'name' => '字段名称',
                'field' => '字段标识',
                'type' => '字段类型：varchar/text/int等',
                'length' => '字段长度',
                'decimal_precision' => '小数精度',
                'default_value' => '默认值',
                'form_type' => '表单类型',
                'form_config' => '表单配置（JSON）',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'content_categories' => [
            'comment' => '内容分类表',
            'columns' => [
                'id' => '主键ID',
                'parent_id' => '父分类ID，用于树形结构',
                'model_id' => '模型ID，关联content_models表',
                'name' => '分类名称',
                'icon' => '分类图标',
                'image' => '分类图片',
                'description' => '分类描述',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'contents' => [
            'comment' => '内容表',
            'columns' => [
                'id' => '主键ID',
                'category_id' => '分类ID，关联content_categories表',
                'model_id' => '模型ID，关联content_models表',
                'title' => '内容标题',
                'content' => '内容正文',
                'summary' => '内容摘要',
                'image' => '封面图URL',
                'author' => '作者',
                'source' => '来源',
                'publish_at' => '发布时间',
                'pv' => '浏览量',
                'sort' => '排序值',
                'status' => '状态：0-草稿 1-已发布 2-已下架',
                'user_id' => '创建者ID',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'user_groups' => [
            'comment' => '前台用户组表',
            'columns' => [
                'id' => '主键ID',
                'name' => '用户组名称',
                'code' => '用户组编码（唯一标识）',
                'description' => '用户组描述',
                'icon' => '用户组图标',
                'color' => '用户组颜色标识',
                'is_default' => '是否默认组：0-否 1-是',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'user_third_party' => [
            'comment' => '第三方登录绑定表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '用户ID，关联users表',
                'platform' => '第三方平台标识（github/wechat等）',
                'open_id' => '第三方OpenID',
                'union_id' => '第三方UnionID',
                'nickname' => '第三方昵称',
                'avatar' => '第三方头像URL',
                'access_token' => '访问令牌',
                'refresh_token' => '刷新令牌',
                'expires_at' => '令牌过期时间',
                'raw_data' => '第三方返回的原始数据（JSON）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'apps' => [
            'comment' => '应用表',
            'columns' => [
                'id' => '主键ID',
                'app_id' => '应用唯一标识',
                'name' => '应用名称',
                'description' => '应用描述',
                'version' => '当前版本号',
                'author' => '应用作者',
                'icon' => '应用图标路径',
                'path' => '应用目录相对路径',
                'status' => '状态：0-已安装 1-已启用 2-已禁用',
                'is_system' => '是否系统应用：0-否 1-是',
                'manifest' => 'manifest.json内容（JSON）',
                'install_time' => '安装时间',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_dependencies' => [
            'comment' => '应用依赖关系表',
            'columns' => [
                'id' => '主键ID',
                'app_id' => '应用ID',
                'depend_app_id' => '依赖的应用ID',
                'depend_version' => '依赖版本约束',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_operation_logs' => [
            'comment' => '应用操作日志表',
            'columns' => [
                'id' => '主键ID',
                'app_id' => '应用ID',
                'operation' => '操作类型：install/uninstall/enable/disable/upgrade',
                'version_from' => '操作前版本号',
                'version_to' => '操作后版本号',
                'operator_id' => '操作人ID，关联admin_users表',
                'result' => '操作结果：success/failed',
                'error_message' => '错误信息',
                'detail' => '操作详情（JSON）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        // ==================== Appstore 应用市场 ====================

        'app_appstore_categories' => [
            'comment' => '应用市场-分类表',
            'columns' => [
                'id' => '主键ID',
                'name' => '分类名称',
                'code' => '分类编码（唯一标识）',
                'icon' => '分类图标',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_appstore_apps' => [
            'comment' => '应用市场-应用表',
            'columns' => [
                'id' => '主键ID',
                'app_id' => '应用唯一标识',
                'name' => '应用名称',
                'description' => '应用描述',
                'author' => '应用作者',
                'author_url' => '作者主页URL',
                'icon' => '应用图标URL',
                'category_id' => '分类ID，关联app_appstore_categories表',
                'latest_version' => '最新版本号',
                'cmspro_require' => 'CmsPro版本要求',
                'price' => '价格',
                'downloads' => '累计下载量',
                'rating' => '评分（0.0-5.0）',
                'status' => '状态：0-下架 1-上架',
                'is_featured' => '是否推荐：0-否 1-是',
                'screenshots' => '应用截图（JSON数组）',
                'review_status' => '审核状态：pending/approved/rejected',
                'review_note' => '审核备注',
                'reviewer_id' => '审核人ID',
                'review_time' => '审核时间',
                'developer_id' => '开发者ID，关联app_appstore_developers表',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_appstore_versions' => [
            'comment' => '应用市场-版本表',
            'columns' => [
                'id' => '主键ID',
                'app_id' => '应用ID',
                'version' => '版本号',
                'changelog' => '更新日志',
                'package_path' => '安装包存储路径',
                'package_size' => '安装包大小（字节）',
                'package_sig' => '安装包签名（SHA256）',
                'php_require' => 'PHP版本要求',
                'cmspro_require' => 'CmsPro版本要求',
                'status' => '状态：0-待审核 1-已发布 2-已下架',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_appstore_developers' => [
            'comment' => '应用市场-开发者表',
            'columns' => [
                'id' => '主键ID',
                'username' => '开发者用户名',
                'email' => '开发者邮箱',
                'password' => '密码（bcrypt加密）',
                'real_name' => '真实姓名',
                'phone' => '手机号码',
                'company' => '所属公司',
                'url' => '开发者主页URL',
                'avatar' => '头像URL',
                'status' => '状态：0-禁用 1-启用',
                'balance' => '账户余额',
                'last_login_time' => '最后登录时间',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        // ==================== Versionsvr 版本服务 ====================

        'app_versionsvr_version' => [
            'comment' => '版本服务-版本表',
            'columns' => [
                'id' => '主键ID',
                'from_version' => '源版本号',
                'to_version' => '目标版本号',
                'build' => '构建号',
                'changelog' => '更新日志',
                'require_php' => 'PHP版本要求',
                'require_cmspro' => 'CmsPro版本要求',
                'package_path' => '升级包存储路径',
                'package_size' => '升级包大小（字节）',
                'checksum' => '升级包校验值（SHA256）',
                'download_url' => '升级包下载地址',
                'status' => '状态：0-未发布 1-已发布 2-已下架',
                'operator_id' => '操作人ID',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        // ==================== Versionmgr 版本管理 ====================

        'app_versionmgr_system_version' => [
            'comment' => '版本管理-系统版本记录表',
            'columns' => [
                'id' => '主键ID',
                'version' => '版本号',
                'build' => '构建号',
                'changelog' => '更新日志',
                'upgrade_type' => '升级类型：full/incremental',
                'status' => '状态：0-待升级 1-升级中 2-已完成 3-失败',
                'operator_id' => '操作人ID',
                'backup_path' => '备份文件路径',
                'upgrade_result' => '升级结果：0-未执行 1-成功 2-失败',
                'error_message' => '错误信息',
                'detail' => '升级详情（JSON）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_versionmgr_upgrade_package' => [
            'comment' => '版本管理-升级包表',
            'columns' => [
                'id' => '主键ID',
                'from_version' => '源版本号',
                'to_version' => '目标版本号',
                'build' => '构建号',
                'changelog' => '更新日志',
                'package_path' => '升级包存储路径',
                'package_size' => '升级包大小（字节）',
                'checksum' => '升级包校验值（SHA256）',
                'source' => '来源：local/remote',
                'status' => '状态：0-待处理 1-已校验 2-已部署',
                'operator_id' => '操作人ID',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_versionmgr_skip_record' => [
            'comment' => '版本管理-跳过升级记录表',
            'columns' => [
                'id' => '主键ID',
                'version' => '跳过的版本号',
                'build' => '跳过的构建号',
                'operator_id' => '操作人ID',
                'create_time' => '创建时间',
            ],
        ],

        // ==================== Friendlink 友情链接 ====================

        'app_friendlink_groups' => [
            'comment' => '友情链接-分组表',
            'columns' => [
                'id' => '主键ID',
                'name' => '分组名称',
                'code' => '分组编码（唯一标识）',
                'sort' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_friendlink_links' => [
            'comment' => '友情链接-链接表',
            'columns' => [
                'id' => '主键ID',
                'group_id' => '分组ID，关联app_friendlink_groups表',
                'title' => '链接标题',
                'url' => '链接地址',
                'logo' => 'Logo图片URL',
                'description' => '链接描述',
                'contact_email' => '联系邮箱',
                'sort' => '排序值，越小越靠前',
                'clicks' => '点击量',
                'status' => '状态：0-禁用 1-启用',
                'apply_status' => '申请状态：pending/approved/rejected',
                'apply_note' => '申请备注',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        // ==================== Unilogin 统一登录 ====================

        'app_unilogin_channels' => [
            'comment' => '统一登录-渠道表',
            'columns' => [
                'id' => '主键ID',
                'channel_code' => '渠道编码（唯一标识，如github/wechat）',
                'channel_name' => '渠道显示名称',
                'channel_type' => '渠道类型：oauth2/email_code/sms_code',
                'client_id' => 'OAuth2 Client ID',
                'client_secret' => 'OAuth2 Client Secret',
                'authorize_url' => 'OAuth2 授权URL',
                'token_url' => 'OAuth2 Token URL',
                'userinfo_url' => 'OAuth2 用户信息URL',
                'scope' => 'OAuth2 授权范围',
                'redirect_uri' => 'OAuth2 回调地址',
                'extra_config' => '额外配置（JSON）',
                'icon' => '渠道图标',
                'sort_order' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_oauth_states' => [
            'comment' => '统一登录-OAuth状态表',
            'columns' => [
                'id' => '主键ID',
                'state' => 'OAuth2 state参数（防CSRF）',
                'user_id' => '关联用户ID',
                'channel_code' => '渠道编码',
                'redirect_uri' => '回调地址',
                'mode' => '模式：login-登录 bind-绑定',
                'expires_at' => '过期时间',
                'used' => '是否已使用：0-未使用 1-已使用',
                'create_time' => '创建时间',
            ],
        ],

        'app_unilogin_sessions' => [
            'comment' => '统一登录-会话表',
            'columns' => [
                'id' => '主键ID',
                'session_id' => '会话唯一标识',
                'user_id' => '用户ID',
                'app_id' => '接入应用ID',
                'login_type' => '登录类型：password/oauth2/verify_code',
                'login_channel' => '登录渠道编码',
                'ip_address' => '登录IP地址',
                'user_agent' => '浏览器User-Agent',
                'device_info' => '设备信息',
                'location' => '地理位置',
                'expired_at' => '会话过期时间',
                'status' => '状态：0-已失效 1-有效',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_login_logs' => [
            'comment' => '统一登录-登录日志表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '用户ID',
                'username' => '登录用户名',
                'login_type' => '登录类型：password/oauth2/verify_code',
                'channel_code' => '登录渠道编码',
                'app_code' => '接入应用编码',
                'ip_address' => '登录IP地址',
                'location' => '登录地理位置',
                'user_agent' => '浏览器User-Agent',
                'device_info' => '设备信息',
                'login_result' => '登录结果：0-失败 1-成功',
                'fail_reason' => '失败原因',
                'risk_level' => '风险等级：0-无 1-低 2-中 3-高',
                'create_time' => '创建时间',
            ],
        ],

        'app_unilogin_apps' => [
            'comment' => '统一登录-接入应用表',
            'columns' => [
                'id' => '主键ID',
                'app_code' => '应用编码（唯一标识）',
                'app_name' => '应用名称',
                'app_secret' => '应用密钥',
                'app_type' => '应用类型：1-Web 2-移动端 3-服务端',
                'redirect_uris' => '允许的回调地址列表（JSON）',
                'allowed_grants' => '允许的授权方式',
                'scope' => '授权范围',
                'access_token_ttl' => 'AccessToken有效期（秒）',
                'refresh_token_ttl' => 'RefreshToken有效期（秒）',
                'logo' => '应用Logo URL',
                'description' => '应用描述',
                'front_channel_logout_uri' => '前端登出URI',
                'webhook_url' => 'Webhook通知地址',
                'webhook_secret' => 'Webhook签名密钥',
                'status' => '状态：0-待审核 1-已启用 2-已禁用 3-已驳回',
                'reject_reason' => '驳回原因',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_authorization_codes' => [
            'comment' => '统一登录-授权码表',
            'columns' => [
                'id' => '主键ID',
                'code' => '授权码',
                'user_id' => '授权用户ID',
                'app_id' => '接入应用ID',
                'redirect_uri' => '回调地址',
                'scope' => '授权范围',
                'nonce' => 'Nonce值（防重放）',
                'code_challenge' => 'PKCE Code Challenge',
                'code_challenge_method' => 'PKCE方法：S256/plain',
                'expires_at' => '过期时间',
                'used' => '是否已使用：0-未使用 1-已使用',
                'create_time' => '创建时间',
            ],
        ],

        'app_unilogin_verify_codes' => [
            'comment' => '统一登录-验证码表',
            'columns' => [
                'id' => '主键ID',
                'target' => '验证目标（邮箱或手机号）',
                'code_type' => '验证码类型：1-注册 2-登录 3-重置密码 4-绑定手机 5-绑定邮箱',
                'code' => '验证码',
                'expires_at' => '过期时间',
                'used' => '是否已使用：0-未使用 1-已使用',
                'ip_address' => '请求IP地址',
                'create_time' => '创建时间',
            ],
        ],

        'app_unilogin_ip_blacklist' => [
            'comment' => '统一登录-IP黑名单表',
            'columns' => [
                'id' => '主键ID',
                'ip_address' => 'IP地址或CIDR网段',
                'reason' => '封禁原因',
                'added_by' => '添加者',
                'auto_blocked' => '是否自动封禁：0-手动 1-自动',
                'expires_at' => '封禁过期时间，NULL表示永久',
                'is_cidr' => '是否CIDR格式：0-否 1-是',
                'status' => '状态：0-已解封 1-封禁中',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_ip_whitelist' => [
            'comment' => '统一登录-IP白名单表',
            'columns' => [
                'id' => '主键ID',
                'ip_address' => 'IP地址或CIDR网段',
                'reason' => '加白原因',
                'added_by' => '添加者',
                'is_cidr' => '是否CIDR格式：0-否 1-是',
                'status' => '状态：0-已移除 1-生效中',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_risk_rules' => [
            'comment' => '统一登录-风控规则表',
            'columns' => [
                'id' => '主键ID',
                'rule_code' => '规则编码（唯一标识）',
                'rule_name' => '规则名称',
                'rule_type' => '规则类型：ip_frequency/device_frequency/region_abnormal',
                'conditions' => '触发条件（JSON）',
                'action' => '触发动作：block/captcha/verify',
                'priority' => '优先级，数值越大越优先',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_message_templates' => [
            'comment' => '统一登录-消息模板表',
            'columns' => [
                'id' => '主键ID',
                'template_code' => '模板编码（唯一标识）',
                'template_name' => '模板名称',
                'template_type' => '模板类型：1-邮件 2-短信',
                'subject' => '邮件主题（邮件模板用）',
                'content' => '模板内容（支持变量占位符）',
                'variables' => '模板变量定义（JSON）',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_notification_configs' => [
            'comment' => '统一登录-通知配置表',
            'columns' => [
                'id' => '主键ID',
                'type' => '通知类型（唯一标识，如email/sms）',
                'config' => '通知渠道配置（JSON，含SMTP/SMS网关等）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_notification_logs' => [
            'comment' => '统一登录-通知日志表',
            'columns' => [
                'id' => '主键ID',
                'type' => '通知类型：email/sms',
                'recipient' => '接收人（邮箱或手机号）',
                'subject' => '通知主题',
                'content' => '通知内容',
                'template_code' => '使用的模板编码',
                'status' => '发送状态：pending/sent/failed',
                'retry_count' => '已重试次数',
                'max_retries' => '最大重试次数',
                'error' => '错误信息',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_system_settings' => [
            'comment' => '统一登录-系统设置表',
            'columns' => [
                'id' => '主键ID',
                'key' => '设置键（唯一标识）',
                'value' => '设置值',
                'category' => '设置分类',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_unilogin_user_2fa' => [
            'comment' => '统一登录-用户双因素认证表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '用户ID（唯一）',
                'secret' => 'TOTP密钥',
                'enabled' => '是否启用：0-未启用 1-已启用',
                'backup_codes' => '备用恢复码（JSON数组）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        // ==================== Payment 支付系统 ====================

        'app_payment_projects' => [
            'comment' => '支付-项目表',
            'columns' => [
                'id' => '主键ID',
                'code' => '项目编码（唯一标识）',
                'name' => '项目名称',
                'description' => '项目描述',
                'notify_url' => '异步通知地址',
                'callback_url' => '同步回调地址',
                'ip_whitelist' => 'IP白名单（JSON数组）',
                'rate_limit' => '速率限制（每分钟请求数）',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_channels' => [
            'comment' => '支付-渠道表',
            'columns' => [
                'id' => '主键ID',
                'code' => '渠道编码（唯一标识，如alipay/wechat）',
                'name' => '渠道名称',
                'icon' => '渠道图标URL',
                'config_schema' => '渠道配置Schema（JSON）',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_channel_configs' => [
            'comment' => '支付-渠道配置表',
            'columns' => [
                'id' => '主键ID',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'env' => '环境：sandbox-沙箱 production-生产',
                'config' => '渠道配置（加密存储）',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_project_channels' => [
            'comment' => '支付-项目渠道关联表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID，关联app_payment_projects表',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'config' => '项目级渠道配置（加密存储）',
                'rate' => '手续费率',
                'daily_limit' => '日交易限额',
                'single_min' => '单笔最小金额',
                'single_max' => '单笔最大金额',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_project_api_keys' => [
            'comment' => '支付-项目API密钥表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID，关联app_payment_projects表',
                'name' => '密钥名称',
                'api_key' => 'API Key（唯一标识）',
                'api_secret' => 'API Secret（加密存储）',
                'allowed_ips' => '允许的IP列表（JSON数组）',
                'last_used_at' => '最后使用时间',
                'expired_at' => '过期时间',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_project_members' => [
            'comment' => '支付-项目成员表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID，关联app_payment_projects表',
                'admin_user_id' => '管理员ID，关联admin_users表',
                'role' => '角色：owner/admin/viewer',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_project_refund_rules' => [
            'comment' => '支付-项目退款规则表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID（唯一），关联app_payment_projects表',
                'auto_refund' => '是否自动退款：0-否 1-是',
                'max_refund_days' => '最大可退款天数',
                'partial_refund' => '是否允许部分退款：0-否 1-是',
                'require_review' => '退款是否需要审核：0-否 1-是',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_orders' => [
            'comment' => '支付-订单表',
            'columns' => [
                'id' => '主键ID',
                'order_no' => '系统订单号（唯一标识）',
                'out_trade_no' => '商户订单号',
                'project_id' => '项目ID，关联app_payment_projects表',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'project_channel_id' => '项目渠道ID，关联app_payment_project_channels表',
                'channel_order_no' => '渠道侧订单号',
                'pay_method' => '支付方式：qrcode/h5/jsapi/app',
                'subject' => '订单标题',
                'body' => '订单描述',
                'amount' => '订单金额',
                'real_amount' => '实付金额',
                'fee_amount' => '手续费',
                'client_ip' => '客户端IP地址',
                'notify_url' => '异步通知地址',
                'callback_url' => '同步回调地址',
                'pay_url' => '支付页面URL',
                'paid_at' => '支付完成时间',
                'expired_at' => '订单过期时间',
                'status' => '状态：0-待支付 1-已支付 2-已关闭 3-已退款 4-支付失败',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_order_logs' => [
            'comment' => '支付-订单状态变更日志表',
            'columns' => [
                'id' => '主键ID',
                'order_id' => '订单ID，关联app_payment_orders表',
                'from_status' => '变更前状态',
                'to_status' => '变更后状态',
                'action' => '触发动作',
                'operator_id' => '操作人ID',
                'remark' => '备注',
                'create_time' => '创建时间',
            ],
        ],

        'app_payment_refunds' => [
            'comment' => '支付-退款表',
            'columns' => [
                'id' => '主键ID',
                'refund_no' => '系统退款号（唯一标识）',
                'out_refund_no' => '商户退款号',
                'order_id' => '原订单ID，关联app_payment_orders表',
                'project_id' => '项目ID，关联app_payment_projects表',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'refund_amount' => '退款金额',
                'total_amount' => '原订单总金额',
                'reason' => '退款原因',
                'channel_refund_no' => '渠道侧退款号',
                'refunded_at' => '退款完成时间',
                'status' => '状态：0-待处理 1-退款中 2-已退款 3-退款失败 4-已驳回',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_refund_logs' => [
            'comment' => '支付-退款状态变更日志表',
            'columns' => [
                'id' => '主键ID',
                'refund_id' => '退款ID，关联app_payment_refunds表',
                'from_status' => '变更前状态',
                'to_status' => '变更后状态',
                'action' => '触发动作',
                'remark' => '备注',
                'create_time' => '创建时间',
            ],
        ],

        'app_payment_routing_rules' => [
            'comment' => '支付-路由规则表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID，关联app_payment_projects表',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'name' => '规则名称',
                'priority' => '优先级，数值越大越优先',
                'weight' => '权重（用于加权路由）',
                'pay_method' => '支付方式',
                'amount_min' => '最小金额',
                'amount_max' => '最大金额',
                'time_start' => '生效开始时间',
                'time_end' => '生效结束时间',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_risk_rules' => [
            'comment' => '支付-风控规则表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID，关联app_payment_projects表',
                'name' => '规则名称',
                'type' => '规则类型：amount_limit/frequency_limit/ip_blacklist/device_blacklist',
                'config' => '规则配置（JSON）',
                'action' => '触发动作：block/captcha/review',
                'priority' => '优先级，数值越大越优先',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_risk_rule_logs' => [
            'comment' => '支付-风控规则命中日志表',
            'columns' => [
                'id' => '主键ID',
                'rule_id' => '规则ID，关联app_payment_risk_rules表',
                'order_id' => '订单ID，关联app_payment_orders表',
                'action' => '执行动作：block/captcha/review',
                'result' => '执行结果（JSON）',
                'client_ip' => '客户端IP地址',
                'create_time' => '创建时间',
            ],
        ],

        'app_payment_risk_ip_blacklist' => [
            'comment' => '支付-风控IP黑名单表',
            'columns' => [
                'id' => '主键ID',
                'ip' => 'IP地址',
                'type' => '类型：0-手动添加 1-自动封禁',
                'reason' => '封禁原因',
                'expired_at' => '封禁过期时间，NULL表示永久',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_risk_device_fingerprints' => [
            'comment' => '支付-设备指纹表',
            'columns' => [
                'id' => '主键ID',
                'fingerprint' => '设备指纹（唯一标识）',
                'risk_score' => '风险评分（0-100）',
                'status' => '状态：0-正常 1-可疑 2-封禁',
                'first_seen_at' => '首次出现时间',
                'last_seen_at' => '最后出现时间',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_reconciliations' => [
            'comment' => '支付-对账批次表',
            'columns' => [
                'id' => '主键ID',
                'batch_no' => '批次号（唯一标识）',
                'project_id' => '项目ID，关联app_payment_projects表',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'reconcile_date' => '对账日期',
                'total_count' => '总交易笔数',
                'match_count' => '匹配笔数',
                'diff_count' => '差异笔数',
                'total_amount' => '总交易金额',
                'match_amount' => '匹配金额',
                'status' => '状态：0-对账中 1-已完成 2-异常',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_reconciliation_details' => [
            'comment' => '支付-对账明细表',
            'columns' => [
                'id' => '主键ID',
                'reconciliation_id' => '对账批次ID，关联app_payment_reconciliations表',
                'order_no' => '订单号',
                'local_amount' => '本地记录金额',
                'channel_amount' => '渠道记录金额',
                'status' => '状态：0-待核对 1-匹配 2-差异',
                'create_time' => '创建时间',
            ],
        ],

        'app_payment_reconciliation_diffs' => [
            'comment' => '支付-对账差异表',
            'columns' => [
                'id' => '主键ID',
                'reconciliation_id' => '对账批次ID，关联app_payment_reconciliations表',
                'detail_id' => '对账明细ID，关联app_payment_reconciliation_details表',
                'type' => '差异类型：0-金额不一致 1-本地有渠道无 2-渠道有本地无',
                'local_amount' => '本地记录金额',
                'channel_amount' => '渠道记录金额',
                'handle_result' => '处理结果',
                'handler_id' => '处理人ID',
                'handled_at' => '处理时间',
                'create_time' => '创建时间',
            ],
        ],

        'app_payment_notify_records' => [
            'comment' => '支付-通知记录表',
            'columns' => [
                'id' => '主键ID',
                'type' => '通知类型：pay/refund/close',
                'project_id' => '项目ID，关联app_payment_projects表',
                'order_no' => '订单号',
                'url' => '通知地址',
                'content' => '通知内容（JSON）',
                'status' => '状态：0-待发送 1-已发送 2-发送失败 3-已确认',
                'retry_count' => '已重试次数',
                'max_retry' => '最大重试次数',
                'next_retry_at' => '下次重试时间',
                'response' => '响应内容',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_payment_report_daily_summaries' => [
            'comment' => '支付-日报汇总表',
            'columns' => [
                'id' => '主键ID',
                'project_id' => '项目ID，关联app_payment_projects表',
                'channel_id' => '渠道ID，关联app_payment_channels表',
                'summary_date' => '汇总日期',
                'total_orders' => '总订单数',
                'success_orders' => '成功订单数',
                'total_amount' => '总交易金额',
                'success_amount' => '成功交易金额',
                'refund_amount' => '退款金额',
                'fee_amount' => '手续费总额',
                'net_amount' => '净收入金额',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        // ==================== Boxcode 软件仓库 ====================

        'app_boxcode_categories' => [
            'comment' => '软件仓库-分类表',
            'columns' => [
                'id' => '主键ID',
                'name' => '分类名称',
                'slug' => 'URL友好标识（唯一）',
                'description' => '分类描述',
                'icon' => '分类图标',
                'platform' => '适用平台：windows/linux/mac/cross-platform',
                'parent_id' => '父分类ID，用于树形结构',
                'sort_order' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_tags' => [
            'comment' => '软件仓库-标签表',
            'columns' => [
                'id' => '主键ID',
                'name' => '标签名称（唯一）',
                'slug' => 'URL友好标识（唯一）',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_software' => [
            'comment' => '软件仓库-软件表',
            'columns' => [
                'id' => '主键ID',
                'name' => '软件名称',
                'slug' => 'URL友好标识（唯一）',
                'icon' => '软件图标URL',
                'summary' => '软件摘要',
                'description' => '详细描述（支持Markdown）',
                'platform' => '适用平台：windows/linux/mac/cross-platform',
                'category_id' => '分类ID，关联app_boxcode_categories表',
                'developer_id' => '开发者ID，关联app_boxcode_developers表',
                'has_source_code' => '是否提供源码：0-否 1-是',
                'open_source_license' => '开源协议（如MIT/Apache/GPL）',
                'homepage' => '官方主页URL',
                'demo_url' => '演示地址',
                'video_url' => '视频介绍地址',
                'status' => '状态：pending/approved/rejected/delisted',
                'screenshots' => '软件截图（JSON数组）',
                'download_count' => '累计下载量',
                'source_download_count' => '源码下载量',
                'rating' => '评分（0.00-5.00）',
                'rating_count' => '评分人数',
                'favorite_count' => '收藏数',
                'featured' => '是否推荐：0-否 1-是',
                'submitter_id' => '提交者ID',
                'review_note' => '审核备注',
                'reviewed_at' => '审核时间',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_software_tag' => [
            'comment' => '软件仓库-软件标签关联表',
            'columns' => [
                'software_id' => '软件ID，关联app_boxcode_software表',
                'tag_id' => '标签ID，关联app_boxcode_tags表',
            ],
        ],

        'app_boxcode_versions' => [
            'comment' => '软件仓库-版本表',
            'columns' => [
                'id' => '主键ID',
                'software_id' => '软件ID，关联app_boxcode_software表',
                'version' => '版本号',
                'changelog' => '更新日志（支持Markdown）',
                'download_url' => '下载地址',
                'source_url' => '源码下载地址',
                'file_size' => '安装包大小（字节）',
                'source_size' => '源码包大小（字节）',
                'platform_specific' => '平台特定信息（JSON）',
                'mirror_urls' => '镜像下载地址（JSON数组）',
                'file_hash' => '安装包哈希值（SHA256）',
                'source_file_hash' => '源码包哈希值（SHA256）',
                'status' => '状态：pending/published/delisted',
                'delist_reason' => '下架原因',
                'published_at' => '发布时间',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_developers' => [
            'comment' => '软件仓库-开发者表',
            'columns' => [
                'id' => '主键ID',
                'name' => '开发者名称',
                'slug' => 'URL友好标识（唯一）',
                'avatar' => '头像URL',
                'bio' => '简介',
                'type' => '类型：individual-个人 organization-组织',
                'website' => '官方网站',
                'status' => '状态：active/inactive/banned',
                'user_id' => '关联系统用户ID（唯一）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_reviews' => [
            'comment' => '软件仓库-评价表',
            'columns' => [
                'id' => '主键ID',
                'software_id' => '软件ID，关联app_boxcode_software表',
                'user_id' => '评价用户ID',
                'user_name' => '评价用户名',
                'rating' => '评分（1-5）',
                'content' => '评价内容',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_favorites' => [
            'comment' => '软件仓库-收藏表',
            'columns' => [
                'id' => '主键ID',
                'software_id' => '软件ID，关联app_boxcode_software表',
                'user_id' => '用户ID',
                'create_time' => '创建时间',
            ],
        ],

        'app_boxcode_reports' => [
            'comment' => '软件仓库-举报表',
            'columns' => [
                'id' => '主键ID',
                'software_id' => '被举报软件ID',
                'type' => '举报类型：copyright/malware/spam/other',
                'description' => '举报描述',
                'evidence' => '证据URL',
                'reporter_id' => '举报人ID',
                'status' => '状态：pending/reviewing/resolved/rejected',
                'result' => '处理结果',
                'counter_notice' => '反通知信息（JSON）',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_notifications' => [
            'comment' => '软件仓库-通知表',
            'columns' => [
                'id' => '主键ID',
                'type' => '通知类型：system/review/report/update',
                'title' => '通知标题',
                'content' => '通知内容',
                'user_id' => '目标用户ID',
                'is_read' => '是否已读：0-未读 1-已读',
                'pinned' => '是否置顶：0-否 1-是',
                'dismissed_by_ids' => '忽略此通知的管理员ID列表（JSON）',
                'create_time' => '创建时间',
            ],
        ],

        'app_boxcode_download_logs' => [
            'comment' => '软件仓库-下载日志表',
            'columns' => [
                'id' => '主键ID',
                'software_id' => '软件ID',
                'version_id' => '版本ID',
                'type' => '下载类型：package-安装包 source-源码',
                'platform' => '下载平台',
                'ip' => '下载者IP地址',
                'user_id' => '下载者用户ID',
                'create_time' => '创建时间',
            ],
        ],

        'app_boxcode_filter_options' => [
            'comment' => '软件仓库-筛选选项表',
            'columns' => [
                'id' => '主键ID',
                'name' => '选项名称',
                'slug' => 'URL友好标识',
                'group' => '分组：os-操作系统 language-编程语言 database-数据库',
                'parent' => '父选项标识',
                'platform' => '适用平台',
                'icon' => '选项图标',
                'sort_order' => '排序值，越小越靠前',
                'status' => '状态：0-禁用 1-启用',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],

        'app_boxcode_software_filter_option' => [
            'comment' => '软件仓库-软件筛选关联表',
            'columns' => [
                'software_id' => '软件ID，关联app_boxcode_software表',
                'filter_option_id' => '筛选选项ID，关联app_boxcode_filter_options表',
            ],
        ],

        'app_boxcode_penalty_actions' => [
            'comment' => '软件仓库-处罚记录表',
            'columns' => [
                'id' => '主键ID',
                'user_id' => '被处罚用户ID',
                'level' => '处罚等级：1-警告 2-禁言 3-封禁',
                'reason' => '处罚原因',
                'action' => '处罚动作：warn/mute/ban',
                'report_id' => '关联举报ID',
                'expires_at' => '处罚过期时间，NULL表示永久',
                'create_time' => '创建时间',
            ],
        ],

        'app_boxcode_appeals' => [
            'comment' => '软件仓库-申诉表',
            'columns' => [
                'id' => '主键ID',
                'penalty_id' => '处罚ID，关联app_boxcode_penalty_actions表',
                'user_id' => '申诉用户ID',
                'reason' => '申诉原因',
                'status' => '状态：pending/approved/rejected',
                'review_note' => '审核备注',
                'reviewer_id' => '审核人ID',
                'create_time' => '创建时间',
                'update_time' => '更新时间',
            ],
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->comments as $table => $config) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $this->addTableComment($table, $config['comment']);

            foreach ($config['columns'] as $column => $comment) {
                $this->addColumnComment($table, $column, $comment);
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->comments as $table => $config) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $this->addTableComment($table, '');

            foreach ($config['columns'] as $column => $comment) {
                $this->addColumnComment($table, $column, '');
            }
        }
    }

    private function addTableComment(string $table, string $comment): void
    {
        $escaped = str_replace("'", "\\'", $comment);
        DB::statement("ALTER TABLE `{$table}` COMMENT '{$escaped}'");
    }

    private function addColumnComment(string $table, string $column, string $comment): void
    {
        if (!Schema::hasColumn($table, $column)) {
            return;
        }

        $row = DB::selectOne("
            SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
        ", [$table, $column]);

        if (!$row) {
            return;
        }

        $type = strtoupper($row->COLUMN_TYPE);
        $nullable = $row->IS_NULLABLE === 'YES' ? 'NULL' : 'NOT NULL';
        $isAutoIncrement = str_contains(strtoupper($row->EXTRA), 'AUTO_INCREMENT');
        $isPrimaryKey = $row->COLUMN_KEY === 'PRI';

        $defaultPart = '';
        if (!$isAutoIncrement && !$isPrimaryKey) {
            if ($row->COLUMN_DEFAULT === null) {
                if ($row->IS_NULLABLE === 'YES') {
                    $defaultPart = 'DEFAULT NULL';
                }
            } elseif (strtoupper($row->COLUMN_DEFAULT) === 'CURRENT_TIMESTAMP') {
                $defaultPart = 'DEFAULT CURRENT_TIMESTAMP';
            } elseif (str_contains(strtoupper($row->EXTRA), 'DEFAULT_GENERATED')) {
                $defaultPart = 'DEFAULT ' . $row->COLUMN_DEFAULT;
            } else {
                $defaultPart = "DEFAULT '" . addslashes($row->COLUMN_DEFAULT) . "'";
            }
        }

        $extra = '';
        $extraUpper = strtoupper($row->EXTRA);
        if (str_contains($extraUpper, 'AUTO_INCREMENT')) {
            $extra = 'AUTO_INCREMENT';
        } elseif (str_contains($extraUpper, 'ON UPDATE CURRENT_TIMESTAMP')) {
            $extra = 'ON UPDATE CURRENT_TIMESTAMP';
        }

        $escapedComment = str_replace("'", "\\'", $comment);
        $sql = "ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` {$type} {$nullable} {$defaultPart} {$extra} COMMENT '{$escapedComment}'";
        DB::statement($sql);
    }
};
