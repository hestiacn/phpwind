<?php
/**
 * G 类 - 模板全局辅助函数
 */
class G {
    
    /**
     * 获取站点配置
     * @param string $key 配置键名
     * @return string
     */
    public static function c($key) {
        static $config = null;
        if ($config === null) {
            $config = Wekit::C('site');
        }
        // 支持 version 键
        if ($key === 'version') {
            return NEXT_VERSION;
        }
        return isset($config[$key]) ? $config[$key] : '';
    }
    
    /**
     * 获取URL
     * @param string $type URL类型 (css|res|images|js|base|extres)
     * @return string
     */
    public static function url($type = '') {
        static $urls = null;
        if ($urls === null) {
            $response = Wind::getComponent('response');
            $urls = array(
                // 后台样式用 /res/css/
                'css' => '/res/css',
                // 其他从 response 获取
                'res' => $response ? $response->getData('G', 'url', 'res') : '',
                'images' => $response ? $response->getData('G', 'url', 'images') : '/res/images',
                'js' => $response ? $response->getData('G', 'url', 'js') : '/res/js/dev',
                'base' => $response ? $response->getData('G', 'url', 'base') : '',
                'extres' => $response ? $response->getData('G', 'url', 'extres') : '',
            );
        }
        return isset($urls[$type]) ? $urls[$type] : '';
    }
    
    /**
     * 魔术方法处理 loginUrl
     */
    public static function __callStatic($name, $args) {
        if ($name === 'loginUrl') {
            return WindUrlHelper::createUrl('u/login/run');
        }
        return '';
    }
}