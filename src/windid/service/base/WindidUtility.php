<?php
/**
 * Windid工具库
 * 
 * @author xiaoxia.xu <xiaoxia.xuxx@aliyun-inc.com> 2010-11-2
 * @license http://www.phpwind.com
 * @version $Id: WindidUtility.php 32085 2014-08-20 08:48:50Z gao.wanggao $
 * @package Windid.library
 */
class WindidUtility {

	/**
	 * 生成密码（兼容新旧两种方式）
	 *
	 * @param string $password 源密码
	 * @param string $salt
	 * @param bool $useNew 是否使用新算法（默认新算法）
	 * @return string
	 */
	public static function buildPassword($password, $salt, $useNew = true) {
		if ($useNew) {
			return password_hash($password . $salt, PASSWORD_DEFAULT);
		}
		return md5(md5($password) . $salt);
	}
	
	/**
	 * 验证密码（自动兼容新旧两种加密方式）
	 *
	 * @param string $password 用户输入的密码
	 * @param string $salt 盐值
	 * @param string $hash 数据库中存储的密码哈希
	 * @return bool
	 */
	public static function verifyPassword($password, $salt, $hash) {
		// 1. 先尝试新算法（password_hash）验证
		if (password_verify($password . $salt, $hash)) {
			return true;
		}
		
		// 2. 再尝试旧算法（md5）验证
		return md5(md5($password) . $salt) === $hash;
	}
	
	/**
	 * 检查密码是否需要升级（是否使用旧算法）
	 *
	 * @param string $hash 数据库中存储的密码哈希
	 * @return bool
	 */
	public static function needUpgrade($hash) {
		return strpos($hash, '$2y$') !== 0;
	}
	
	/**
	 * 生成新密码哈希（用于升级）
	 *
	 * @param string $password 源密码
	 * @param string $salt 盐值
	 * @return string
	 */
	public static function upgradePassword($password, $salt) {
		return password_hash($password . $salt, PASSWORD_DEFAULT);
	}
	
	/**
	 * 安全问题加密
	 *
	 * @param string $question
	 * @param string $answer
	 * @return string
	 */
	public static function buildQuestion($question, $answer) {
		return substr(md5($question . $answer), 8, 8);
	}
	
	public static function appKey($apiId, $time, $secretkey, $get, $post) {
		$array = array('windidkey', 'clientid', 'time', '_json', 'jcallback', 'csrf_token',
					   'Filename', 'Upload', 'token', '__data');
		$str = '';
		ksort($get);
		ksort($post);
		foreach ($get AS $k=>$v) {
			if (in_array($k, $array)) continue;
			$str .=$k.$v;
		}
		foreach ($post AS $k=>$v) {
			if (in_array($k, $array)) continue;
			$str .=$k.$v;
		}
		return md5(md5($apiId.'||'.$secretkey).$time.$str);
	}
	
	public static function buildRequest($url, $params = array(), $isreturn = true, $timeout = 10, $method = 'post') {
		$request = Wind::getComponent('httptransfer', array($url, $timeout));
		
		// 如果组件不存在，使用 CURL 备用方案
		if ($request === null) {
			return self::buildRequestWithCurl($url, $params, $isreturn, $timeout, $method);
		}
		
		$request->setWaitResponse($isreturn);
		if ($method == 'post') {
			if (!$params) $params = array('__data' => '1');
			return $request->post($params);
		} else {
			return $request->get($params);
		}
	}
	
	/**
	 * 使用 CURL 发起请求（备用方案）
	 */
	private static function buildRequestWithCurl($url, $params = array(), $isreturn = true, $timeout = 10, $method = 'post') {
		if (!function_exists('curl_init')) {
			return false;
		}
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, $isreturn);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		
		if ($method == 'post') {
			curl_setopt($ch, CURLOPT_POST, true);
			if ($params) {
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
			}
		} elseif ($method == 'get' && $params) {
			$url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
			curl_setopt($ch, CURLOPT_URL, $url);
		}
		
		$response = curl_exec($ch);
		curl_close($ch);
		return $response;
	}
	
	public static function buildMultiRequest($urls, $params = array()) {
		$result = array();
		foreach ($urls as $k => $url) {
			$request = Wind::getComponent('httptransfer', array($url));
			if ($request !== null) {
				$result[$k] = $request->post($params[$k]);
			} else {
				$result[$k] = self::buildRequestWithCurl($url, $params[$k], true, 10, 'post');
			}
		}
		return $result;
	}
	
	public static function uploadRequest($url, $file, $timeout = 30) {
		if (function_exists('curl_init')) {
			 $curl = curl_init($url);  
			 curl_setopt($curl,CURLOPT_POST, true);  
			 curl_setopt($curl,CURLOPT_POSTFIELDS,  array('FileData'=>'@'.$file));
			 curl_setopt($curl,CURLOPT_TIMEOUT, $timeout);  
			 curl_setopt($curl,CURLOPT_FOLLOWLOCATION, false);  
			 curl_setopt($curl,CURLOPT_RETURNTRANSFER, true);    
			 $response = curl_exec($curl);  
			 curl_close($curl);
			 return $response;
		} elseif (function_exists('fsockopen')) {
			$urlArr = parse_url($url);
			$port = isset($urlArr['port']) ? $urlArr['port'] : 80;
			$boundary = "---------------------".substr(md5(rand(0,32000)),0,10);
			$header = "POST ".$urlArr['path'].'?'. $urlArr['query']." HTTP/1.0\r\n";
			$header .= "Host: ".$urlArr['host']."\r\n";
			$header .= "Content-type: multipart/form-data, boundary=".$boundary."\r\n";
			if (!file_exists($file)) return false;
			$imageInfo = @getimagesize($file);
			$exts = array('1'=>'gif', '2'=>'jpg', '3'=>'png');
			if (!isset($exts[$imageInfo[2]])) return false;
			$ext = $exts[$imageInfo[2]];
			$filename = rand(1000,9999). '.'.$ext;
			$data = '';
			$data .= "--$boundary\r\n";
			$data .="Content-Disposition: form-data; name=\"FileData\"; filename=\"".$filename."\"\r\n";
			$data .= "Content-Type: ".$imageInfo['mime']."\r\n\r\n";
			$data .= WindFile::read($file)."\r\n";
			$data .="--$boundary--\r\n";
			  $header .= "Content-length: " . strlen($data) . "\r\n\r\n";
			  $fp = fsockopen($urlArr['host'], $port);
			fputs($fp, $header.$data);
			$response = '';
			while (!feof($fp)) {
				$response .= fgets($fp, 128);
			}
			fclose($fp);
			  preg_match("/Content-Length:.?(\d+)/", $response, $matches);
			if (isset($matches[1])) {
				$response = substr($response, strlen($response) - intval($matches[1]));
			}
			return $response;
		} else {
			return false;
		}
	}
	
	public static function buildClientUrl($url, $notiFile) {
		$url = $url . '/' .$notiFile;
		$_url  = parse_url($url);
		$query = isset($_url['query']) ? '&' : '?';
		return $url. $query;
	}

	public static function result($result) {
		if ($result instanceof WindidError) {
			return $result->getCode();
		}
		return $result ? WindidError::SUCCESS : WindidError::FAIL;
	}
}