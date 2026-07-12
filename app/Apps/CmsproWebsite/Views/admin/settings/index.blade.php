<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>网站设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .layui-form-item { display: flex; align-items: flex-start; margin-bottom: 15px; }
        .layui-form-label { width: 120px; flex-shrink: 0; padding: 9px 15px 0 0; text-align: right; box-sizing: border-box; float: none; }
        .layui-input-block { margin-left: 0 !important; flex: 1; min-width: 0; float: none; }
        .layui-input, .layui-textarea { display: unset; }
        .setting-card { background: #fff; border-radius: 6px; padding: 20px 24px 10px; }
        .image-upload-wrap { display: flex; align-items: center; gap: 10px; }
        .image-upload-wrap .preview-img { width: 60px; height: 60px; object-fit: cover; border: 1px solid #e6e6e6; border-radius: 4px; display: none; }
        .image-upload-wrap .preview-img.active { display: block; }
        /* 分类选择 */
        .category-select-area { margin-top: 10px; }
        .category-group-title { font-size: 14px; font-weight: 600; color: #333; margin: 16px 0 8px; padding-bottom: 6px; border-bottom: 1px solid #eee; }
        .category-group-title:first-child { margin-top: 0; }
        .category-check-list { display: flex; flex-wrap: wrap; gap: 10px; }
        .category-check-item { display: inline-flex; align-items: center; gap: 4px; padding: 6px 14px; background: #f8f9fa; border: 1px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s; font-size: 13px; color: #555; }
        .category-check-item:hover { border-color: #3b82f6; background: #eff6ff; }
        .category-check-item.active { background: #3b82f6; color: #fff; border-color: #3b82f6; }
        .category-check-item input[type="checkbox"] { display: none; }
        .category-empty-tip { text-align: center; padding: 30px; color: #999; font-size: 14px; }
    </style>
</head>
<body>
<div class="pear-container" style="padding:12px;">
    <div class="setting-card">
        <form class="layui-form" lay-filter="settingForm">
            <div class="layui-tab layui-tab-brief" lay-filter="settingTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">公司信息</li>
                    <li>联系方式</li>
                    <li>首页配置</li>
                    <li>产品配置</li>
                    <li>新闻配置</li>
                    <li>SEO设置</li>
                </ul>
                <div class="layui-tab-content">
                    <!-- 公司信息 -->
                    <div class="layui-tab-item layui-show">
                        <div class="layui-form-item">
                            <label class="layui-form-label">企业名称</label>
                            <div class="layui-input-block"><input type="text" name="name" class="layui-input" placeholder="请输入企业名称"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">企业标语</label>
                            <div class="layui-input-block"><input type="text" name="slogan" class="layui-input" placeholder="请输入企业标语"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">企业描述</label>
                            <div class="layui-input-block"><textarea name="description" class="layui-textarea" placeholder="请输入企业描述"></textarea></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">企业Logo</label>
                            <div class="layui-input-block">
                                <div class="image-upload-wrap">
                                    <input type="hidden" name="logo" id="companyLogoInput" value="">
                                    <img id="companyLogoPreview" class="preview-img" src="" alt="">
                                    <button type="button" class="layui-btn layui-btn-sm" onclick="chooseImage('companyLogo')"><i class="fa fa-upload"></i> 选择图片</button>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="removeCompanyLogoBtn" style="display:none;" onclick="removeImage('companyLogo')"><i class="fa fa-times"></i> 移除</button>
                                </div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">成立年份</label>
                            <div class="layui-input-block"><input type="text" name="founded_year" class="layui-input" placeholder="如：2010"></div>
                        </div>
                    </div>
                    <!-- 联系方式 -->
                    <div class="layui-tab-item">
                        <div class="layui-form-item">
                            <label class="layui-form-label">联系电话</label>
                            <div class="layui-input-block"><input type="text" name="phone" class="layui-input" placeholder="请输入联系电话"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">联系邮箱</label>
                            <div class="layui-input-block"><input type="text" name="email" class="layui-input" placeholder="请输入联系邮箱"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">公司地址</label>
                            <div class="layui-input-block"><input type="text" name="address" class="layui-input" placeholder="请输入公司地址"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">工作时间</label>
                            <div class="layui-input-block"><input type="text" name="work_time" class="layui-input" placeholder="如：周一至周五 9:00-18:00"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">微信二维码</label>
                            <div class="layui-input-block">
                                <div class="image-upload-wrap">
                                    <input type="hidden" name="wechat" id="wechatQrcodeInput" value="">
                                    <img id="wechatQrcodePreview" class="preview-img" src="" alt="">
                                    <button type="button" class="layui-btn layui-btn-sm" onclick="chooseImage('wechatQrcode')"><i class="fa fa-upload"></i> 选择图片</button>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="removeWechatQrcodeBtn" style="display:none;" onclick="removeImage('wechatQrcode')"><i class="fa fa-times"></i> 移除</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- 首页配置 -->
                    <div class="layui-tab-item">
                        <div class="layui-form-item">
                            <label class="layui-form-label">Hero标题</label>
                            <div class="layui-input-block"><input type="text" name="hero_title" class="layui-input" placeholder="请输入首页主标题"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">Hero副标题</label>
                            <div class="layui-input-block"><textarea name="hero_subtitle" class="layui-textarea" placeholder="请输入首页副标题"></textarea></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">统计-年限</label>
                            <div class="layui-input-block"><input type="text" name="stats_years" class="layui-input" placeholder="如：15"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">统计-客户数</label>
                            <div class="layui-input-block"><input type="text" name="stats_clients" class="layui-input" placeholder="如：500+"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">统计-项目数</label>
                            <div class="layui-input-block"><input type="text" name="stats_projects" class="layui-input" placeholder="如：1200+"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">统计-满意度</label>
                            <div class="layui-input-block"><input type="text" name="stats_satisfaction" class="layui-input" placeholder="如：98%"></div>
                        </div>
                    </div>
                    <!-- 产品配置 -->
                    <div class="layui-tab-item">
                        <div class="layui-form-item">
                            <label class="layui-form-label">产品分类</label>
                            <div class="layui-input-block">
                                <p style="font-size:13px;color:#999;margin-bottom:10px;">勾选要在「产品服务」页面展示的分类，选中的分类下的内容将作为产品展示</p>
                                <input type="hidden" name="category_ids" id="productCategoryIdsInput" value="">
                                <div id="productCategoryArea" class="category-select-area">
                                    <div class="category-empty-tip">加载中...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- 新闻配置 -->
                    <div class="layui-tab-item">
                        <div class="layui-form-item">
                            <label class="layui-form-label">新闻分类</label>
                            <div class="layui-input-block">
                                <p style="font-size:13px;color:#999;margin-bottom:10px;">勾选要在「新闻动态」页面展示的分类，选中的分类下的内容将作为新闻展示</p>
                                <input type="hidden" name="category_ids" id="newsCategoryIdsInput" value="">
                                <div id="newsCategoryArea" class="category-select-area">
                                    <div class="category-empty-tip">加载中...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- SEO设置 -->
                    <div class="layui-tab-item">
                        <div class="layui-form-item">
                            <label class="layui-form-label">网站标题</label>
                            <div class="layui-input-block"><input type="text" name="title" class="layui-input" placeholder="请输入网站标题"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">关键词</label>
                            <div class="layui-input-block"><textarea name="keywords" class="layui-textarea" placeholder="多个关键词用逗号分隔"></textarea></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">描述</label>
                            <div class="layui-input-block"><textarea name="description" class="layui-textarea" placeholder="请输入网站描述"></textarea></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">ICP备案号</label>
                            <div class="layui-input-block"><input type="text" name="icp" class="layui-input" placeholder="请输入ICP备案号"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">版权信息</label>
                            <div class="layui-input-block"><input type="text" name="copyright" class="layui-input" placeholder="如：© 2026 企业名称 版权所有"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="layui-form-item" style="margin-top:20px;">
                <div class="layui-input-block">
                    <button type="button" class="layui-btn" lay-submit lay-filter="saveSetting"><i class="fa fa-check"></i> 保存设置</button>
                    <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form','layer','jquery'], function(){
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var settingsData = {};

    // 加载配置数据
    $.get('/admin/cmspro/website/api/settings',function(r){
        if(r.code===0&&r.data){
            settingsData=r.data;
            fillForm(r.data);
        }
    });

    function fillForm(data){
        if(!data) return;
        // 按当前激活的标签页填充对应的分组数据
        var groups = ['company', 'contact', 'home', 'product', 'news', 'seo'];
        var activeIndex = $('.layui-tab-title li.layui-this').index();
        var activeGroup = groups[activeIndex] || 'company';

        // 产品配置和新闻配置使用分类选择器填充
        if(activeGroup === 'product' || activeGroup === 'news'){
            fillCategorySelection(activeGroup, data[activeGroup]);
            return;
        }

        var groupData = data[activeGroup] || {};
        form.val('settingForm', groupData);

        // 处理图片预览
        if(groupData.logo){
            $('#companyLogoInput').val(groupData.logo);
            $('#companyLogoPreview').attr('src',groupData.logo).addClass('active');
            $('#removeCompanyLogoBtn').show();
        }
        if(groupData.wechat){
            $('#wechatQrcodeInput').val(groupData.wechat);
            $('#wechatQrcodePreview').attr('src',groupData.wechat).addClass('active');
            $('#removeWechatQrcodeBtn').show();
        }
    }

    function resetImagePreview(field){
        var inputId = field+'Input';
        var previewId = field+'Preview';
        var removeId = 'remove'+field.charAt(0).toUpperCase()+field.slice(1)+'Btn';
        $('#'+inputId).val('');
        $('#'+previewId).attr('src','').removeClass('active');
        $('#'+removeId).hide();
    }

    // Tab 切换时重新填充表单
    layui.element.on('tab(settingTab)', function(data){
        var groups = ['company', 'contact', 'home', 'product', 'news', 'seo'];
        var group = groups[data.index] || 'company';

        // 产品配置和新闻配置使用分类选择器
        if(group === 'product' || group === 'news'){
            fillCategorySelection(group, settingsData[group]);
            return;
        }

        var groupData = settingsData[group] || {};
        form.val('settingForm', groupData);

        // 重置图片预览
        resetImagePreview('companyLogo');
        resetImagePreview('wechatQrcode');

        if(groupData.logo){
            $('#companyLogoInput').val(groupData.logo);
            $('#companyLogoPreview').attr('src',groupData.logo).addClass('active');
            $('#removeCompanyLogoBtn').show();
        }
        if(groupData.wechat){
            $('#wechatQrcodeInput').val(groupData.wechat);
            $('#wechatQrcodePreview').attr('src',groupData.wechat).addClass('active');
            $('#removeWechatQrcodeBtn').show();
        }
    });

    // 图片选择
    window.chooseImage = function(field){
        layer.open({type:2,title:'选择图片',area:['90%','80%'],content:'/admin/attachment?picker=1',end:function(){
            var url=sessionStorage.getItem('selectedAttachmentUrl');
            if(url){
                var inputId=field+'Input';
                var previewId=field+'Preview';
                var removeId='remove'+field.charAt(0).toUpperCase()+field.slice(1)+'Btn';
                $('#'+inputId).val(url);
                $('#'+previewId).attr('src',url).addClass('active');
                $('#'+removeId).show();
                sessionStorage.removeItem('selectedAttachmentUrl');
            }
        }});
    };

    // 移除图片
    window.removeImage = function(field){
        var inputId=field+'Input';
        var previewId=field+'Preview';
        var removeId='remove'+field.charAt(0).toUpperCase()+field.slice(1)+'Btn';
        $('#'+inputId).val('');
        $('#'+previewId).attr('src','').removeClass('active');
        $('#'+removeId).hide();
    };

    // 获取当前激活的标签页对应的分组
    function getCurrentGroup(){
        var activeTab=$('.layui-tab-title li.layui-this');
        var index=$('.layui-tab-title li').index(activeTab);
        var groups=['company','contact','home','product','news','seo'];
        return groups[index]||'company';
    }

    // ==================== 分类选择器 ====================
    var allCategories = [];

    // 页面加载时获取分类树
    $.get('/admin/cmspro/website/api/categories', function(r){
        if(r.code === 0 && r.data){
            allCategories = r.data;
        }
    });

    /**
     * 渲染分类选择器
     * @param {string} group - 'product' 或 'news'
     * @param {object} groupData - 该分组的设置数据（含 category_ids）
     */
    function fillCategorySelection(group, groupData){
        var areaId = group === 'product' ? 'productCategoryArea' : 'newsCategoryArea';
        var inputId = group === 'product' ? 'productCategoryIdsInput' : 'newsCategoryIdsInput';
        var $area = $('#'+areaId);

        if(!allCategories.length){
            $area.html('<div class="category-empty-tip">暂无可用分类，请先在「内容管理 → 分类管理」中创建分类</div>');
            return;
        }

        // 解析已选中的分类ID
        var selectedIds = [];
        if(groupData && groupData.category_ids){
            try{
                selectedIds = JSON.parse(groupData.category_ids);
                if(!Array.isArray(selectedIds)) selectedIds = [];
            }catch(e){
                selectedIds = [];
            }
        }
        $('#'+inputId).val(JSON.stringify(selectedIds));

        var html = '';
        allCategories.forEach(function(parent){
            html += '<div class="category-group-title">'+parent.name+'</div>';
            html += '<div class="category-check-list">';
            if(parent.children && parent.children.length){
                parent.children.forEach(function(child){
                    var isActive = selectedIds.indexOf(child.id) > -1;
                    html += '<label class="category-check-item'+(isActive ? ' active' : '')+'">'
                        + '<input type="checkbox" value="'+child.id+'"'+(isActive ? ' checked' : '')+' data-group="'+group+'">'
                        + child.name
                        + '</label>';
                });
            } else {
                // 父分类本身也可选
                var isActive = selectedIds.indexOf(parent.id) > -1;
                html += '<label class="category-check-item'+(isActive ? ' active' : '')+'">'
                    + '<input type="checkbox" value="'+parent.id+'"'+(isActive ? ' checked' : '')+' data-group="'+group+'">'
                    + parent.name
                    + '</label>';
            }
            html += '</div>';
        });
        $area.html(html);
    }

    // 分类点击事件委托
    $(document).on('click', '.category-check-item', function(){
        var $this = $(this);
        var $checkbox = $this.find('input[type="checkbox"]');
        var isChecked = !$checkbox.prop('checked');
        $checkbox.prop('checked', isChecked);
        $this.toggleClass('active', isChecked);

        // 更新隐藏 input 的值
        var group = $checkbox.data('group');
        var inputId = group === 'product' ? 'productCategoryIdsInput' : 'newsCategoryIdsInput';

        var ids = [];
        $('#'+inputId).closest('.layui-input-block').find('.category-check-item input:checked').each(function(){
            ids.push(parseInt($(this).val()));
        });
        $('#'+inputId).val(JSON.stringify(ids));
    });

    // ==================== 提交处理 ====================

    // 各分组对应的表单字段白名单（防止跨 Tab 提交脏数据）
    var groupFields = {
        company:   ['name','slogan','description','logo','founded_year'],
        contact:   ['phone','email','address','work_time','wechat'],
        home:      ['hero_title','hero_subtitle','stats_years','stats_clients','stats_projects','stats_satisfaction'],
        product:   ['category_ids'],
        news:      ['category_ids'],
        seo:       ['title','keywords','description','icp','copyright']
    };

    // 过滤出当前分组允许的字段
    function filterFields(group, allFields){
        var allowed = groupFields[group] || [];
        var filtered = {};
        $.each(allFields, function(key, val){
            if(allowed.indexOf(key) > -1){
                filtered[key] = val;
            }
        });
        return filtered;
    }

    form.on('submit(saveSetting)',function(d){
        var group=getCurrentGroup();
        var submitData = filterFields(group, d.field);
        var loading=layer.load(2);
        $.ajax({
            url:'/admin/cmspro/website/api/settings/'+group,
            method:'PUT',
            data:submitData,
            success:function(r){
                layer.close(loading);
                if(r.code===0){
                    layer.msg(r.msg||'保存成功',{icon:1});
                    // 刷新本地缓存
                    $.get('/admin/cmspro/website/api/settings',function(rr){
                        if(rr.code===0) settingsData=rr.data;
                    });
                }else{
                    layer.msg(r.msg||'保存失败',{icon:2});
                }
            },
            error:function(){
                layer.close(loading);
                layer.msg('请求失败',{icon:2});
            }
        });
        return false;
    });
});
</script>
</body>
</html>
