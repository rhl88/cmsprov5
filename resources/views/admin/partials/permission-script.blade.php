<script>
// 当前用户权限列表（超管为 ['*']），供子页面按钮权限控制
window.CMSPRO_PERMISSIONS = @json(auth('admin')->user() ? (auth('admin')->user()->isSuperAdmin() ? ['*'] : auth('admin')->user()->getAllPermissions()) : []);
window.hasPermission = function(code) {
    if (!code) return true;
    if (window.CMSPRO_PERMISSIONS.indexOf('*') !== -1) return true;
    return window.CMSPRO_PERMISSIONS.indexOf(code) !== -1;
};
</script>
