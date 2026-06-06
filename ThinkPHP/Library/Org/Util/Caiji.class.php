<?php
namespace Org\Util;

class Caiji
{
    public $randip;
    public $timeout;
    public $user_agent;
    public $referer;
    public $proxy;
    public $proxy_mode;

    public function __construct($proxyUrl = null)
    {
        if ($proxyUrl) {
            if (strexists($proxyUrl, 'api##')) {
                list($proxyPrefix, $proxyUrl) = explode('##', $proxyUrl);
                $this->proxy = $proxyUrl;
                $this->proxy_mode = 'api';
            } else {
                $proxyParts = explode('//', $proxyUrl);
                $proxyParts = explode(':', $proxyParts[1]);
                $this->randip = $proxyParts[0];
                $this->proxy = $proxyUrl;
            }
        } else {
            $this->randip = rand(13, 255) . '.' . rand(13, 255) . '.' . rand(13, 255) . '.' . rand(13, 255);
        }
        $this->timeout = 8;
        $this->user_agent = 'Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)';
        $this->referer = 'https://www.baidu.com/s?wd=%E7%99%BE%E5%BA%A6&rsv_spt=1&rsv_iqid=0xe5a39f3b0003c303&issp=1&f=8&rsv_bp=0&rsv_idx=2&ie=utf-8&tn=baiduhome_pg&rsv_enter=1&rsv_sug3=6&rsv_sug1=4&rsv_sug7=100';
    }

    public function get_url($url, $stripHeader = true)
    {
        if (function_exists('curl_init') && function_exists('curl_exec')) {
            $content = $this->curl_get_contents($url, $stripHeader);
        } elseif (function_exists('fsockopen') || function_exists('pfsockopen')) {
            $content = $this->fsock_get_contents($url);
        } elseif (function_exists('file_get_content')) {
            $content = $this->fget_contents($url);
        } else {
            return null;
        }
        $rawLength = strlen($content);
        $decodedContent = @gzdecode($content);
        $decodedLength = strlen($decodedContent);
        if ($decodedContent && $decodedLength > $rawLength) {
            $content = $decodedContent;
        }
        return $content;
    }

    private function fget_contents($url)
    {
        for ($i = 0; $i < 3; $i++) {
            if (function_exists('stream_context_create')) {
                $options = array(
                    'http' => array(
                        'timeout' => $this->timeout,
                        'header' => "User-Agent: {$this->user_agent}\r\nReferer: {$this->referer}\r\n"
                    )
                );
                $options['header'] .= "X-FORWARDED-FOR: {$this->randip}\r\n";
                $options['header'] .= "CLIENT-IP: {$this->randip}\r\n";
                $context = stream_context_create($options);
                $content = file_get_contents('compress.zlib://' . $url, false, $context) || die('服务器不支持采集');
            } else {
                $content = file_get_contents('compress.zlib://' . $url) || die('服务器不支持采集');
            }
            if ($content) {
                break;
            }
        }
        return $content;
    }

    private function fsock_get_contents($url)
    {
        $parsedUrl = parse_url($url);
        $path = $parsedUrl['path'] ? $parsedUrl['path'] : '/';
        $host = $parsedUrl['host'];
        $port = isset($parsedUrl['port']) ? $parsedUrl['port'] : 80;
        if ($parsedUrl['query']) {
            $path .= '?' . $parsedUrl['query'];
        }
        $transport = 'tcp://';
        $defaultPort = '80';
        $context = $sslOptions = false;
        if ($parsedUrl['scheme'] == 'https') {
            $transport = 'ssl://';
            $defaultPort = '443';
            $sslOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false
                )
            );
            $context = stream_context_create($sslOptions);
        }
        $remoteSocket = $transport . $host;
        $port = $defaultPort;
        $timeout = $this->timeout;
        $errNo = 0;
        $errStr = '';
        if (function_exists('fsockopen')) {
            $socket = fsockopen($remoteSocket, $port, $errNo, $errStr, $timeout);
        } else if (function_exists('pfsockopen')) {
            $socket = pfsockopen($remoteSocket, $port, $errNo, $errStr, $timeout);
        } else if (function_exists('stream_socket_client')) {
            $socket = stream_socket_client($remoteSocket . ':' . $port, $errNo, $errStr, $timeout, STREAM_CLIENT_CONNECT, $context);
        }
        if (!$socket) {
            echo "$errStr ($errNo)";
            return false;
        }
        stream_set_timeout($socket, $timeout);
        $request = "GET {$path} HTTP/1.1\r\n";
        $request .= "Host: {$host}\r\n";
        $request .= "User-Agent: {$this->user_agent}\r\n";
        $request .= "Accept: */*\r\n";
        $request .= "Accept-Language: zh-cn\r\n";
        $request .= "Accept-Encoding: identity\r\n";
        $request .= "Referer: {$this->referer}\r\n";
        $request .= "X-FORWARDED-FOR: {$this->randip}\r\n";
        $request .= "CLIENT-IP: {$this->randip}\r\n";
        $request .= "Connection: Close\r\n\r\n";
        fputs($socket, $request);
        $response = '';
        $statusCode = substr(fgets($socket, 13), 9, 3);
        while ($line = @fgets($socket, 2048)) {
            $response .= $line;
        }
        fclose($socket);
        if (preg_match('/Content-Length:.?(\d+)/', $response, $matches)) {
            $response = substr($response, strlen($response) - $matches[1]);
            $GLOBALS['debug'][] = 'ContentType：' . $matches[1];
        } else {
            $response = substr($response, strpos($response, '<'));
        }
        return $response;
    }

    private function curl_get_contents($url, $stripHeader = true)
    {
        if ($this->proxy_mode == 'api') {
            $this->proxy_mode = null;
            return $this->curl_get_contents($this->proxy . '?url=' . urlencode($url), true);
        }
        $ch = curl_init();
        $isHttps = substr($url, 0, 8) == 'https://' ? true : false;
        $headers = array(
            'CLIENT-IP:' . $this->randip,
            'X-FORWARDED-FOR:' . $this->randip,
        );
        if ($this->proxy) {
            curl_setopt($ch, CURLOPT_PROXY, $this->proxy);
        }
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, $this->user_agent);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        if ($isHttps) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        }
        $content = curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) == '200' && $stripHeader) {
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $content = substr($content, $headerSize);
        }
        curl_close($ch);
        return $content;
    }
}