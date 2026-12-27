<?php
declare(strict_types=1);

namespace Tracelabs\Core;

class Request
{
    private string $method;
    private string $uri;
    private array $queryParams;
    private array $bodyParams;
    private array $headers;

    public function __construct()
    {
        $rawMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->method = ($rawMethod === 'HEAD') ? 'GET' : $rawMethod;
        
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $uriParts = explode('?', $requestUri, 2);
        $this->uri = '/' . trim($uriParts[0], '/');
        if ($this->uri === '//') {
            $this->uri = '/';
        }

        $this->queryParams = $_GET;
        $this->bodyParams = $_POST;

        // Support JSON payload
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            if (!is_array($data) || !str_starts_with(ltrim((string)$input), '{')) {
                throw new \InvalidArgumentException();
            }
            $this->bodyParams = $data;
        }

        foreach ([$this->queryParams, $this->bodyParams] as $fields) {
            foreach ($fields as $name => $value) {
                if (is_array($value) && $name === 'sources' && array_is_list($value) && count($value) <= 5
                    && count(array_filter($value, 'is_string')) === count($value)) {
                    continue;
                }
                if ((!is_string($value) && !is_int($value)) || str_contains((string)$value, "\0")
                    || !preg_match('//u', (string)$value)) {
                    throw new \InvalidArgumentException();
                }
            }
        }
        $this->headers = getallheaders() ?: [];
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->queryParams[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->bodyParams[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->queryParams, $this->bodyParams);
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }
}
