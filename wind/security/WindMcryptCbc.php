<?php
Wind::import('WIND:security.IWindSecurity');
/**
 * 基于 CBC 算法实现的加密组件
 * PHP 8.5: 使用 OpenSSL 替代已废弃的 mcrypt
 *
 * @author Qiong Wu <papa0924@gmail.com> 2011-12-1
 * @copyright ©2003-2103 phpwind.com
 * @license http://www.windframework.com
 * @version $Id$
 * @package security
 */
class WindMcryptCbc implements IWindSecurity {

    /**
     * 加密方法
     * PHP 8.5: 使用 openssl_encrypt 替代 mcrypt_cbc
     *
     * @param string $string 待加密字符串
     * @param string $key 密钥
     * @param string $iv 初始向量（可选）
     * @return string 加密后的字符串（Base64 编码）
     */
    public function encrypt($string, $key, $iv = '') {
        if ($string === '') return '';
        
        if (!extension_loaded('openssl')) {
            throw new WindException('[security.WindMcryptCbc.encrypt] extension \'openssl\' is not loaded.');
        }
        
        if (!$key || !is_string($key)) {
            throw new WindException('[security.WindMcryptCbc.encrypt] security key is required.', 
                WindException::ERROR_PARAMETER_TYPE_ERROR);
        }
        
        // 生成 IV（与 mcrypt 保持兼容）
        $size = 8; // MCRYPT_DES 的块大小
        $iv = substr(md5($iv ? $iv : $key), -$size);
        
        // PKCS#7 填充（与 mcrypt 的填充方式兼容）
        $blockSize = 8; // DES 块大小
        $pad = $blockSize - (strlen($string) % $blockSize);
        $string .= str_repeat(chr($pad), $pad);
        
        // 使用 OpenSSL 加密
        $encrypted = openssl_encrypt(
            $string,
            'DES-CBC',      // 对应 MCRYPT_DES + MCRYPT_MODE_CBC
            $key,
            OPENSSL_RAW_DATA,  // 不进行 Base64 编码
            $iv
        );
        
        if ($encrypted === false) {
            throw new WindException('[security.WindMcryptCbc.encrypt] encryption failed: ' . openssl_error_string());
        }
        
        return $encrypted;
    }

    /**
     * 解密方法
     * PHP 8.5: 使用 openssl_decrypt 替代 mcrypt_cbc
     *
     * @param string $string 待解密的字符串
     * @param string $key 密钥
     * @param string $iv 初始向量（可选）
     * @return string|false 解密后的字符串，失败返回 false
     */
    public function decrypt($string, $key, $iv = '') {
        if ($string === '') return '';
        
        if (!extension_loaded('openssl')) {
            throw new WindException('[security.WindMcryptCbc.decrypt] extension \'openssl\' is not loaded.');
        }
        
        if (!$key || !is_string($key)) {
            throw new WindException('[security.WindMcryptCbc.decrypt] security key is required.', 
                WindException::ERROR_PARAMETER_TYPE_ERROR);
        }
        
        // 生成 IV（与 mcrypt 保持兼容）
        $size = 8; // MCRYPT_DES 的块大小
        $iv = substr(md5($iv ? $iv : $key), -$size);
        
        // 使用 OpenSSL 解密
        $decrypted = openssl_decrypt(
            $string,
            'DES-CBC',      // 对应 MCRYPT_DES + MCRYPT_MODE_CBC
            $key,
            OPENSSL_RAW_DATA,  // 输入数据是原始二进制
            $iv
        );
        
        if ($decrypted === false) {
            throw new WindException('[security.WindMcryptCbc.decrypt] decryption failed: ' . openssl_error_string());
        }
        
        // 移除 PKCS#7 填充（与 mcrypt 的填充方式兼容）
        $pad = ord($decrypted[strlen($decrypted) - 1]);
        if ($pad > strlen($decrypted)) {
            return false;
        }
        if (strspn($decrypted, chr($pad), strlen($decrypted) - $pad) != $pad) {
            return false;
        }
        
        return substr($decrypted, 0, -1 * $pad);
    }
}

?>