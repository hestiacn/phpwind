<?php
Wind::import('WIND:utility.WindJson');

/**
 * 字符、路径过滤等安全处理
 * PHP 8.5: 支持 AES-256-CBC 加密 + DES 旧格式兼容
 *
 * @author Qiong Wu <papa0924@gmail.com>
 * @copyright ©2003-2103 phpwind.com
 * @license http://www.windframework.com
 * @version $Id: WindSecurity.php 3939 2013-05-29 06:22:57Z xiaoxia.xuxx $
 * @package utility
 */
class WindSecurity {

	/**
	 * 输出json到页面
	 * 添加转义
	 *
	 * @param mixed $source
	 * @param string $charset
	 * @return string
	 */
	public static function escapeEncodeJson($source, $charset = 'utf-8') {
		return WindJson::encode(is_string($source) ? self::escapeHTML($source) : self::escapeArrayHTML($source), $charset);
	}

	/**
	 * 转义输出字符串
	 * 
	 * @param string $str 被转义的字符串
	 * @return string
	 */
	public static function escapeHTML($str, $charset = 'ISO-8859-1') {
		if (!is_string($str)) return $str;
		return htmlspecialchars($str, ENT_QUOTES, $charset);
	}

	/**
	 * 转义字符串
	 * 
	 * @param array $array 被转移的数组
	 * @return array
	 */
	public static function escapeArrayHTML($array) {
		if (!is_array($array)) return self::escapeHTML($array);
		$_tmp = array();
		foreach ($array as $key => $value) {
			is_string($key) && $key = self::escapeHTML($key);
			$_tmp[$key] = is_array($value) ? self::escapeArrayHTML($value) : self::escapeHTML($value);
		}
		return $_tmp;
	}

	/**
	 * AES-256-CBC 加密（新格式）
	 * 格式: AES: + Base64(IV + 密文)
	 * 
	 * @param string $str 需要加密的字符串
	 * @param string $key 密钥 (建议32字节)
	 * @param string $iv 初始向量 (可选，自动生成)
	 * @return string 加密后的结果，带 AES: 前缀
	 */
	public static function encryptAES($str, $key, $iv = '') {
		if (!$key || !is_string($key)) {
			throw new WindException('[utility.WindSecurity.encryptAES] security key is required.');
		}
		if (!$str || !is_string($str)) {
			throw new WindException('[utility.WindSecurity.encryptAES] security string is required.');
		}
		
		if (!extension_loaded('openssl')) {
			throw new WindException('[utility.WindSecurity.encryptAES] extension \'openssl\' is not loaded.');
		}
		
		// AES-256 使用 16 字节 IV
		$iv = substr(md5($iv ? $iv : $key), -16);
		
		$data = openssl_encrypt(
			$str,
			'AES-256-CBC',
			$key,
			OPENSSL_RAW_DATA,
			$iv
		);
		
		if ($data === false) {
			throw new WindException('[utility.WindSecurity.encryptAES] encryption failed: ' . openssl_error_string());
		}
		
		// 格式: AES: + Base64(IV + 密文)
		return 'AES:' . base64_encode($iv . $data);
	}

	/**
	 * AES-256-CBC 解密（新格式）
	 * 
	 * @param string $str 带 AES: 前缀的加密字符串
	 * @param string $key 密钥
	 * @return string 解密后的原文
	 */
	public static function decryptAES($str, $key) {
		if (!$str || !is_string($str)) {
			throw new WindException('[utility.WindSecurity.decryptAES] security string is required.');
		}
		
		if (!extension_loaded('openssl')) {
			throw new WindException('[utility.WindSecurity.decryptAES] extension \'openssl\' is not loaded.');
		}
		
		// 移除前缀
		if (strpos($str, 'AES:') === 0) {
			$str = substr($str, 4);
		}
		
		$data = base64_decode($str, true);
		if ($data === false || strlen($data) < 16) {
			throw new WindException('[utility.WindSecurity.decryptAES] invalid encrypted data.');
		}
		
		// 提取 IV (前16字节) 和 密文
		$iv = substr($data, 0, 16);
		$ciphertext = substr($data, 16);
		
		$decrypted = openssl_decrypt(
			$ciphertext,
			'AES-256-CBC',
			$key,
			OPENSSL_RAW_DATA,
			$iv
		);
		
		if ($decrypted === false) {
			throw new WindException('[utility.WindSecurity.decryptAES] decryption failed: ' . openssl_error_string());
		}
		
		return $decrypted;
	}

	/**
	 * DES 解密（兼容旧格式）
	 * 用于迁移时解密旧数据
	 * 
	 * @param string $str Base64编码的DES加密数据
	 * @param string $key 密钥
	 * @return string|false 解密后的原文，失败返回false
	 */
	public static function decryptDES($str, $key) {
		if (!$str || !is_string($str)) {
			throw new WindException('[utility.WindSecurity.decryptDES] security string is required.');
		}
		
		if (!extension_loaded('openssl')) {
			throw new WindException('[utility.WindSecurity.decryptDES] extension \'openssl\' is not loaded.');
		}
		
		$size = 8; // DES 块大小
		$iv = substr(md5($key), -$size);
		
		$data = base64_decode($str, true);
		if ($data === false) {
			throw new WindException('[utility.WindSecurity.decryptDES] invalid base64 string.');
		}
		
		$decrypted = openssl_decrypt(
			$data,
			'DES-CBC',
			$key,
			OPENSSL_RAW_DATA,
			$iv
		);
		
		if ($decrypted === false) {
			throw new WindException('[utility.WindSecurity.decryptDES] decryption failed: ' . openssl_error_string());
		}
		
		// 移除 PKCS#7 填充
		$pad = ord($decrypted[strlen($decrypted) - 1]);
		if ($pad > strlen($decrypted)) {
			return false;
		}
		if (strspn($decrypted, chr($pad), strlen($decrypted) - $pad) != $pad) {
			return false;
		}
		
		return substr($decrypted, 0, -1 * $pad);
	}

	/**
	 * 统一加密接口
	 * 自动使用 AES-256-CBC
	 * 
	 * @param string $str 需要加密的字符串
	 * @param string $key 密钥
	 * @param string $iv 初始向量 (可选)
	 * @return string 加密后的结果
	 */
	public static function encrypt($str, $key, $iv = '') {
		return self::encryptAES($str, $key, $iv);
	}

	/**
	 * 统一解密接口
	 * 自动识别新旧格式
	 * 
	 * @param string $str 加密字符串 (自动识别 AES: 或 纯Base64)
	 * @param string $key 密钥
	 * @param string $iv 初始向量 (仅用于旧格式)
	 * @return string 解密后的原文
	 */
	public static function decrypt($str, $key, $iv = '') {
		// 检测是否为新格式 (AES: 前缀)
		if (strpos($str, 'AES:') === 0) {
			try {
				return self::decryptAES($str, $key);
			} catch (Exception $e) {
				// 新格式解密失败，尝试旧格式
			}
		}
		
		// 尝试旧格式 (纯 Base64)
		$result = self::decryptDES($str, $key);
		if ($result !== false) {
			return $result;
		}
		
		throw new WindException('[utility.WindSecurity.decrypt] decryption failed, unknown format or invalid data.');
	}

	/**
	 * 创建token令牌串
	 * 创建token令牌串,用于避免表单重复提交等.
	 * 使用当前的sessionID以及当前时间戳,生成唯一一串令牌串,并返回.
	 * 
	 * @deprecated
	 *
	 * @return string
	 */
	public static function createToken() {
		return self::generateGUID();
	}

	/**
	 * 获取唯一标识符串,标识符串的长度为16个字节,128位.
	 * 根据当前时间与sessionID,混合生成一个唯一的串.
	 * 
	 * @return string GUID串,16个字节
	 */
	public static function generateGUID() {
		return substr(md5(WindUtility::generateRandStr(8) . microtime()), -16);
	}

	/**
	 * 路径检查转义
	 * 
	 * @param string $fileName 被检查的路径
	 * @param boolean $ifCheck 是否需要检查文件名，默认为false
	 * @return string
	 */
	public static function escapePath($filePath, $ifCheck = false) {
		$_tmp = array("'" => '', '#' => '', '=' => '', '`' => '', '$' => '', '%' => '', '&' => '', ';' => '');
		$_tmp['://'] = $_tmp["\0"] = '';
		$ifCheck && $_tmp['..'] = '';
		if (strtr($filePath, $_tmp) == $filePath) return preg_replace('/[\/\\\]{1,}/i', '/', $filePath);
		throw new WindException('[utility.WindSecurity.escapePath] file path is illegal');
	}
}