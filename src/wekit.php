<?php

declare(strict_types=1);

define('WEKIT_PATH', dirname(__FILE__) . DIRECTORY_SEPARATOR);
define('WEKIT_VERSION', '0.3.9');
define('NEXT_VERSION', '9.0.3');
define('NEXT_RELEASE', '20200602');
define('NEXT_FIXBUG', '9000002');
defined('WIND_DEBUG') || define('WIND_DEBUG', 0);

require WEKIT_PATH . '../wind/Wind.php';

/**
 * @author Jianmin Chen <sky_hold@163.com>
 * @copyright ©2003-2103 phpwind.com
 * @license http://www.phpwind.com
 * @version $Id: wekit.php 29883 2013-07-02 07:48:55Z long.shi $
 * @package wekit
 */
final class Wekit
{
    protected static array $_sc = [];        //系统配置
    protected static array $_var = [];       //全局配置变量
    protected static array $_app = [];       //应用对象

    /**
     * 运行当前应用
     *
     * @param string $name 应用名称默认'phpwind'
     * @param array $components 组建配置信息 该组建配置将会覆盖原组建配置，默认为空
     */
    public static function run(string $name = 'phpwind', array $components = []): void
    {
        self::init($name);
        if ($components) {
            self::$_sc['components'] = $components + self::$_sc['components'];
        }

        /* @var $application WindWebFrontController */
        $application = Wind::application($name, self::$_sc);
        $application->registeFilter(new PwFrontFilters($application));
        $application->run();
    }

    /**
     * phpwind初始化
     *
     * @return void
     */
    public static function init(string $name): void
    {
        // set_magic_quotes_runtime 已在 PHP 8.5 移除
        self::_loadSystemConfig($name);

        $_conf = include WEKIT_PATH . self::S('directory');
        foreach ($_conf as $namespace => $path) {
            $realpath = realpath(WEKIT_PATH . $path);
            Wind::register($realpath, $namespace);
            define($namespace . '_PATH', $realpath . DIRECTORY_SEPARATOR);
        }
        Wind::register(WEKIT_PATH, 'WEKIT');
        self::_loadBase();
        self::$_var = self::S('global-vars');
    }

    /**
     * 获取实例
     *
     * @param string $path 路径
     * @param string $loadway 加载方式
     * @param array $args 参数
     * @return object
     */
    public static function getInstance(string $path, string $loadway = '', array $args = []): object
    {
        return match($loadway) {
            'loadDao' => self::loadDao($path),
            'load'    => self::load($path),
            'static'  => Wind::import($path),
            default   => (new ReflectionClass(Wind::import($path)))->newInstanceArgs($args),
        };
    }

    /**
     * 加载类库(单例)
     *
     * @param string $path 路径
     * @return object
     */
    public static function load(string $path): object
    {
        return PwLoader::load($path);
    }

    /**
     * 加载Dao(单例)
     *
     * @param string $path 路径
     * @return object
     */
    public static function loadDao(string $path): object
    {
        return PwLoader::loadDao($path);
    }

    /**
     * 获取Dao组合(单例)
     *
     * @param int $index 索引键
     * @param array $daoMap dao列表
     * @param string $vkey 区分符
     * @return object
     */
    public static function loadDaoFromMap(int $index, array $daoMap, string $vkey): object
    {
        return PwLoader::loadDaoFromMap($index, $daoMap, $vkey);
    }

    /**
     * 设置全局变量
     *
     * @param array|string|object $data
     * @param string $key
     * @see WindWebApplication::setGlobal
     */
    public static function setGlobal(array|object $data, string $key = ''): void
    {
        if ($key) {
            $_G[$key] = $data;
        } else {
            $_G = is_object($data) ? get_object_vars($data) : $data;
        }
        Wind::getApp()->getResponse()->setData($_G, 'G', true);
    }

    /**
     * 获得全局变量
     *
     * @return array|string|object
     * @see WindWebApplication::getGlobal
     */
    public static function getGlobal(): mixed
    {
        return Wind::getApp()->getResponse()->getData('G', ...func_get_args());
    }

    /**
     * 获取当前应用
     *
     * @return phpwindBoot
     */
    public static function app(string $re = 'global'): mixed
    {
        return self::$_app[$re] ?? null;
    }

    /**
     * 创建当前应用实例
     *
     * @param string $appName 应用名称
     * @param string $re 运行环境名称(多应用环境场景下可用)
     */
    public static function createapp(string $appName, string $re = 'global'): void
    {
        if (isset(self::$_app[$re])) {
            return;
        }
        $class = Wind::import('SRC:bootstrap.' . $appName . 'Boot');
        self::$_app[$re] = new $class($re);
        self::$_app[$re]->cache = self::$_app[$re]->getCache();
        self::$_app[$re]->config = self::$_app[$re]->getConfigBo();
        self::$_app[$re]->config->sets(self::$_app[$re]->getConfig());
        self::$_app[$re]->time = self::$_app[$re]->getTime();
        self::$_app[$re]->charset = self::$_app[$re]->getCharset();
        self::$_app[$re]->url = self::$_app[$re]->getUrl();

        if ($re === 'global') {
            define('WEKIT_TIMESTAMP', self::$_app[$re]->time);
            self::setV('charset', self::$_app[$re]->charset);
        }
    }

    /**
     * 设置应用实例
     *
     * @param string $re 运行环境名称
     * @param object $app 应用对象
     */
    public static function setapp(string $re, object $app): void
    {
        self::$_app[$re] = $app;
    }

    /**
     * 获取当前登录用户
     *
     * @return PwUserBo
     */
    public static function getLoginUser(): object
    {
        return self::$_app['global']->getLoginUser();
    }

    /**
     * 获取全局基本配置
     *
     * @param string $key
     * @return mixed
     */
    public static function V(string $key): mixed
    {
        return self::$_var[$key] ?? null;
    }

    /**
     * 设置全局基本配置
     *
     * @param string $key
     * @param mixed $value
     */
    public static function setV(string $key, mixed $value): void
    {
        self::$_var[$key] = $value;
    }

    /**
     * 获取应用配置 config
     *
     * @param string $namespace 配置域
     * @param string $key 配置键值
     * @return mixed
     */
    public static function C(string $namespace = '', string $key = ''): mixed
    {
        return self::$_app['global']->config->C($namespace, $key);
    }

    /**
     * 获取通用缓存服务
     *
     * @return object
     */
    public static function cache(): mixed
    {
        return self::$_app['global']->cache;
    }

    /**
     * 获取 URL 服务
     *
     * @return object
     */
    public static function url(): mixed
    {
        return self::$_app['global']->url;
    }

    /**
     * 获取系统配置
     *
     * @param string $key 配置键名
     * @return mixed
     */
    public static function S(string $key = 'ALL'): mixed
    {
        if ($key === 'ALL') {
            return self::$_sc;
        }

        $var = self::$_sc[$key] ?? null;
        if (!is_array($var) || !isset($var['resource'])) {
            return $var;
        }

        $resource = $var['resource'];
        unset($var['resource']);

        if (is_array($resource)) {
            $tmp = [];
            foreach ($resource as $value) {
                $tmp = array_merge($tmp, include Wind::getRealPath($value, true));
            }
        } else {
            $tmp = include Wind::getRealPath($resource, true);
        }

        return WindUtility::mergeArray($var, $tmp);
    }

    /**
     * 加载系统配置
     *
     * @param string $name 应用名称
     */
    protected static function _loadSystemConfig(string $name): void
    {
        self::$_sc = WindUtility::mergeArray(
            include WEKIT_PATH . '../conf/application/default.php',
            include WEKIT_PATH . '../conf/application/' . $name . '.php'
        );
    }
    
    /**
     * 预加载相关类文件
     *
     * @return void
     */
    protected static function _loadBase(): void
    {
        foreach ([
            'WIND:utility.WindFolder',
            'WIND:utility.WindJson',
            'WIND:utility.WindFile',
            'WIND:utility.WindValidator',
            'WIND:utility.WindCookie',
            'WIND:utility.WindSecurity',
            'WIND:utility.WindString',
            'WIND:utility.WindConvert',
            'LIB:base.*',
            'LIB:engine.extension.viewer.*',
            'LIB:engine.component.*',
            'LIB:engine.error.*',
            'LIB:engine.exception.*',
            'LIB:engine.hook.*',
            'LIB:engine.PwCache',
            'LIB:engine.PwConfigBo',
            'LIB:engine.PwConfigSet',
            'LIB:Pw',
            'LIB:PwLoader',
            'LIB:filter.PwFrontFilters',
            'WINDID:WindidApi',
        ] as $import) {
            Wind::import($import);
        }
    }
}