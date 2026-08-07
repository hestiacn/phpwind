<?php
Wind::import('WIND:filter.WindActionFilter');

/**
 * 
 * CSRF安全处理filter
 *
 * @author liusanbian <liusanbian@aliyun.com> 
 * @copyright ©2003-2103 phpwind.com
 * @license http://www.windframework.com
 * @version $Id$
 */
class PwCsrfTokenFilter extends WindActionFilter {

    /* (non-PHPdoc)
     * @see WindHandlerInterceptor::preHandle()
     */
    public function preHandle() {
        if (true !== $this->getRequest()->isPost() || empty($_POST)) return;
        
        /* @var $windToken IWindSecurityToken */
        $windToken = Wind::getComponent('windToken');
        $csrf_token = $this->getInput('csrf_token', 'POST');
        $cookie_token = WindCookie::get('csrf_token');
        
        // ===== 详细错误检查 =====
        $errors = array();
        
        // 1. 检查 Token 组件是否可用
        if ($windToken === null) {
            // 如果组件不可用，直接实例化
            if (!class_exists('PwCsrfToken')) {
                Wind::import('LIB:engine.extension.token.PwCsrfToken');
            }
            $windToken = new PwCsrfToken();
            error_log("⚠️ windToken 组件不可用，已直接实例化");
        }
        
        // 2. 检查表单是否提交了 Token
        if (empty($csrf_token)) {
            $errors[] = '表单中没有提交 CSRF Token';
        }
        
        // 3. 检查 Cookie 中是否有 Token
        if (empty($cookie_token)) {
            $errors[] = 'Cookie 中没有 CSRF Token';
        }
        
        // 4. 检查 Token 是否匹配
        if (!empty($csrf_token) && !empty($cookie_token) && $csrf_token !== $cookie_token) {
            $errors[] = '提交的 Token (' . substr($csrf_token, 0, 8) . '...) 与 Cookie 中的 Token (' . substr($cookie_token, 0, 8) . '...) 不匹配';
        }
        
        // 5. 如果有错误，输出详细信息并记录日志
        if (!empty($errors)) {
            $errorMsg = 'CSRF 验证失败：' . implode('；', $errors) . '。请刷新页面后重试。';
            
            error_log("=== CSRF 验证失败 ===");
            error_log("错误: " . print_r($errors, true));
            error_log("POST csrf_token: " . $csrf_token);
            error_log("Cookie csrf_token: " . $cookie_token);
            error_log("Token 组件: " . ($windToken ? '可用' : '不可用'));
            
            $this->errorMessage->sendError($errorMsg);
            return;
        }
        
        // 6. 执行 Token 验证
        if (true !== $windToken->validateToken($csrf_token, 'csrf_token')) {
            error_log("❌ validateToken() 验证失败: POST={$csrf_token}, Cookie={$cookie_token}");
            $this->errorMessage->sendError('CSRF 验证失败，请刷新后重试。');
            return;
        }
        
        // 验证通过
        error_log("✅ CSRF 验证通过");
    }

    /* (non-PHPdoc)
     * @see WindHandlerInterceptor::postHandle()
     */
    public function postHandle() {}
}
?>