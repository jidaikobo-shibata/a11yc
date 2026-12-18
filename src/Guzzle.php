<?php

namespace Jidaikobo\A11yc;

class Guzzle
{
    private const MAX_RESPONSE_BYTES = 4 * 1024 * 1024;
    private const UNSAFE_URL = 'Unsafe remote URL.';
    private static ?float $deadline = null;
    private static int $remainingRequests = 0;
    private static ?int $remainingBytes = null;

    /**
     * Shares a budget across all HTTP requests in one standalone analysis.
     */
    public static function withFetchBudget(callable $callback): mixed
    {
        if (self::$deadline !== null) {
            return $callback();
        }

        self::$deadline = (hrtime(true) / 1e9) + 20;
        self::$remainingRequests = 24;
        self::$remainingBytes = 16 * 1024 * 1024;
        try {
            return $callback();
        } finally {
            self::$deadline = null;
            self::$remainingRequests = 0;
            self::$remainingBytes = null;
        }
    }

    protected $cons = array();
    protected $errors = array();
    protected $cons_tmp = array();
    protected $url;
    protected $real_url;
    protected $headers;
    protected $status_code;
    protected $body;
    protected $is_exists;
    protected $is_html;
    protected $is_xml;
    protected $is_pdf;
    protected $is_other;

    public static function init()
    {
        if (! static::envCheck()) {
            return;
        }

        if (! class_exists('\GuzzleHttp\Client')) {
            Util::error('Guzzle is not found');
        }
    }

    private static function client(?callable $observeRequest = null): \GuzzleHttp\Client
    {
        $transport = new \GuzzleHttp\Handler\CurlHandler();
        // This transport runs for the initial request and every redirect hop.
        $stack = \GuzzleHttp\HandlerStack::create(
            static function (\Psr\Http\Message\RequestInterface $request, array $options) use ($transport) {
                if (
                    self::$deadline !== null &&
                    (self::$remainingRequests <= 0 || (hrtime(true) / 1e9) >= self::$deadline)
                ) {
                    throw new \GuzzleHttp\Exception\RequestException('Remote request budget exhausted.', $request);
                }
                if (self::$deadline !== null) {
                    --self::$remainingRequests;
                }

                $uri = $request->getUri();
                $addresses = self::validatedAddresses((string) $uri);
                if ($addresses === array()) {
                    throw new \GuzzleHttp\Exception\RequestException(self::UNSAFE_URL, $request);
                }

                $remaining = self::$deadline === null ? 10.0 : min(10.0, self::$deadline - (hrtime(true) / 1e9));
                if ($remaining <= 0) {
                    throw new \GuzzleHttp\Exception\RequestException('Remote request budget exhausted.', $request);
                }
                $options['timeout'] = $remaining;
                $options['connect_timeout'] = min(5.0, $remaining);
                $options['proxy'] = '';
                $options['curl'] = self::pinnedCurlOptions($uri, $addresses);
                $options['sink'] = self::boundedSink();

                return $transport($request, $options);
            }
        );
        if ($observeRequest !== null) {
            $stack->push(\GuzzleHttp\Middleware::mapRequest($observeRequest));
        }

        return new \GuzzleHttp\Client(array(
            'handler' => $stack,
            'http_errors' => false,
            'verify' => true,
            'allow_redirects' => array('protocols' => array('http', 'https'), 'max' => 5),
        ));
    }

    private static function pinnedCurlOptions(\Psr\Http\Message\UriInterface $uri, array $addresses): array
    {
        $host = $uri->getHost();
        $options = array(CURLOPT_FRESH_CONNECT => true, CURLOPT_FORBID_REUSE => true);
        if (! filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            $port = $uri->getPort() ?? ($uri->getScheme() === 'https' ? 443 : 80);
            $ip = $addresses[0];
            $address = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
            $options[CURLOPT_RESOLVE] = array($host . ':' . $port . ':' . $address);
        }

        return $options;
    }

    private static function boundedSink(): \Psr\Http\Message\StreamInterface
    {
        $stream = \GuzzleHttp\Psr7\Utils::streamFor();
        $remaining = self::MAX_RESPONSE_BYTES;
        return \GuzzleHttp\Psr7\FnStream::decorate($stream, array(
            'write' => static function (string $chunk) use ($stream, &$remaining): int {
                if (strlen($chunk) > min($remaining, self::$remainingBytes ?? $remaining)) {
                    return 0;
                }
                $written = $stream->write($chunk);
                $remaining -= $written;
                if (self::$remainingBytes !== null) {
                    self::$remainingBytes -= $written;
                }
                return $written;
            },
        ));
    }

    public static function isSafeRemoteUrl(string $url): bool
    {
        return self::validatedAddresses($url) !== array();
    }

    private static function validatedAddresses(string $url): array
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return array();
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if (! in_array($scheme, array('http', 'https'), true) || $host === '') {
            return array();
        }
        $defaultPort = $scheme === 'https' ? 443 : 80;
        if (($parts['port'] ?? $defaultPort) !== $defaultPort || isset($parts['user']) || isset($parts['pass'])) {
            return array();
        }
        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return array();
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $addresses = array($host);
        } else {
            if (! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                return array();
            }
            // Only accept DNS names with an alphabetic first character in the final label.
            if (! preg_match('/\.[a-z][a-z0-9-]*$/D', $host)) {
                return array();
            }
            $addresses = self::resolveHost($host);
        }

        foreach ($addresses as $address) {
            $packed = inet_pton($address);
            if ($packed === false) {
                return array();
            }
            $firstByte = ord($packed[0]);
            $multicast = strlen($packed) === 4
                ? ($firstByte >= 224 && $firstByte <= 239)
                : $firstByte === 255;
            if (
                ! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) ||
                $multicast ||
                str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff")
            ) {
                return array();
            }
        }

        // Prefer IPv4 where both address families are available.
        usort($addresses, static fn (string $a, string $b): int =>
            (int) str_contains($a, ':') <=> (int) str_contains($b, ':'));
        return $addresses;
    }

    private static function resolveHost(string $host): array
    {
        $deadline = min(self::$deadline ?? INF, (hrtime(true) / 1e9) + 3);
        $cli = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php';
        if (! function_exists('proc_open') || ! is_executable($cli)) {
            return array();
        }

        // Run the system DNS lookup separately so a slow resolver can be stopped.
        $lookup = <<<'PHP'
            $records = @dns_get_record($argv[1] . '.', DNS_A | DNS_AAAA);
            $addresses = [];
            foreach ($records ?: [] as $record) {
                $address = $record['ip'] ?? $record['ipv6'] ?? null;
                if ($address !== null) {
                    $addresses[] = $address;
                }
            }
            echo json_encode(array_values(array_unique($addresses)));
            PHP;
        $process = @proc_open(
            array($cli, '-n', '-r', $lookup, '--', $host),
            array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('file', '/dev/null', 'w')),
            $pipes
        );
        if (! is_resource($process)) {
            return array();
        }

        $output = '';
        try {
            stream_set_blocking($pipes[1], false);
            while (! feof($pipes[1])) {
                $remaining = (int) (($deadline - (hrtime(true) / 1e9)) * 1000000);
                if ($remaining <= 0 || strlen($output) >= 65536) {
                    return array();
                }
                $read = array($pipes[1]);
                $write = $except = null;
                if (stream_select($read, $write, $except, intdiv($remaining, 1000000), $remaining % 1000000) !== 1) {
                    return array();
                }
                $chunk = fread($pipes[1], 8192);
                if ($chunk === false) {
                    return array();
                }
                $output .= $chunk;
            }
        } finally {
            fclose($pipes[1]);
            proc_terminate($process, 9);
            proc_close($process);
        }

        $addresses = json_decode($output, true);
        return is_array($addresses) ? $addresses : array();
    }

    public static function envCheck()
    {
        if (version_compare(PHP_VERSION, '5.6.0') <= 0) {
            return false;
        }
        return true;
    }

    public static function forge($url, $cons = array()): self
    {
        return new self($url, $cons);
    }

    public function __construct($url, $cons = array())
    {
        $this->url = $url;
        $this->cons = $cons;
    }

    private function head()
    {
        if (isset($this->status_code) && $this->status_code) {
            return true;
        }
        $response = $this->send('HEAD');
        if ($response === null) {
            return null;
        }

        if ($response->getStatusCode() == '405') {
            return self::get();
        }

        $this->status_code = $response->getStatusCode();
        $this->headers     = $response->getHeaders();
        $this->is_exists   = ($this->status_code == 200);
        $this->is_html     = $this->isHtml($response);
        return true;
    }

    private function get()
    {
        if (isset($this->body)) {
            return true;
        }
        $response = $this->send('GET');
        if ($response === null) {
            return false;
        }

        $this->body     = $this->encoding($response->getBody()->getContents());
        $this->status_code = $response->getStatusCode();
        $this->headers     = $response->getHeaders();
        $this->is_exists   = ($this->status_code == 200);
        $this->is_html     = $this->isHtml($response);
        return true;
    }

    private function send(string $method): ?\Psr\Http\Message\ResponseInterface
    {
        if (! is_string($this->url)) {
            $this->errors[] = 'UnsafeUrl';
            return null;
        }
        if (! extension_loaded('curl')) {
            $this->errors[] = 'CurlUnavailable';
            return null;
        }

        $lastUri = null;
        try {
            $client = self::client(static function (\Psr\Http\Message\RequestInterface $request) use (&$lastUri) {
                $lastUri = (string) $request->getUri();
                return $request;
            });
            $request = new \GuzzleHttp\Psr7\Request($method, $this->url, $this->getConfig());
            $response = $client->send($request);
            $this->real_url = $lastUri;
            return $response;
        } catch (\GuzzleHttp\Exception\GuzzleException | \InvalidArgumentException $error) {
            $this->errors[] = $error->getMessage() === self::UNSAFE_URL ? 'UnsafeUrl' : 'RequestException';
            return null;
        }
    }

    private function encoding($body)
    {
        if (strpos($body, 'charset="UTF-8"') !== false) {
            return $body;
        }

        $encodes = array("ASCII", "SJIS-win", "SJIS", "ISO-2022-JP", "EUC-JP");
        $encode = mb_detect_encoding($body, array_merge($encodes, array("UTF-8")));

        if (in_array($encode, $encodes)) {
            $body = mb_convert_encoding($body, "UTF-8", $encode);
        }
        return $body;
    }

    private function isHtml($response)
    {
        return strpos($response->getHeaderLine('Content-Type'), 'html') !== false;
    }

    public function setConfig($name, $val)
    {
        $this->cons = array_merge($this->cons, array($name => $val));
        $this->status_code = '';
        $this->body = null;
    }

    private function getConfig()
    {
        return $this->cons;
    }

    public function __get($name)
    {
        if (property_exists($this, $name)) {
            if ($name == 'errors') {
                return $this->errors;
            } elseif (in_array($name, array('status_code', 'headers', 'is_exists', 'is_html'))) {
                if (is_null($this->head())) {
                    return null;
                }
            } else {
                if (! $this->get()) {
                    return null;
                }
            }
            return $this->$name;
        }
    }
}
