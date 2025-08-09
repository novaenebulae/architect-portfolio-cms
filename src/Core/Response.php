<?php
namespace Core;

/**
 * Response Class
 * 
 * Handles HTTP responses and provides methods for sending
 * different types of responses (HTML, JSON, redirects, etc.)
 */
class Response
{
    /**
     * HTTP status code
     *
     * @var int
     */
    private $statusCode = 200;
    
    /**
     * Response headers
     *
     * @var array
     */
    private $headers = [];
    
    /**
     * Response body
     *
     * @var string|array|null
     */
    private $body = null;
    
    /**
     * Response content type
     *
     * @var string
     */
    private $contentType = 'text/html';
    
    /**
     * HTTP status codes
     *
     * @var array
     */
    private $statusTexts = [
        100 => 'Continue',
        101 => 'Switching Protocols',
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        203 => 'Non-Authoritative Information',
        204 => 'No Content',
        205 => 'Reset Content',
        206 => 'Partial Content',
        300 => 'Multiple Choices',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        305 => 'Use Proxy',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        402 => 'Payment Required',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        407 => 'Proxy Authentication Required',
        408 => 'Request Timeout',
        409 => 'Conflict',
        410 => 'Gone',
        411 => 'Length Required',
        412 => 'Precondition Failed',
        413 => 'Payload Too Large',
        414 => 'URI Too Long',
        415 => 'Unsupported Media Type',
        416 => 'Range Not Satisfiable',
        417 => 'Expectation Failed',
        418 => 'I\'m a teapot',
        422 => 'Unprocessable Entity',
        423 => 'Locked',
        424 => 'Failed Dependency',
        425 => 'Too Early',
        426 => 'Upgrade Required',
        428 => 'Precondition Required',
        429 => 'Too Many Requests',
        431 => 'Request Header Fields Too Large',
        451 => 'Unavailable For Legal Reasons',
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported',
        506 => 'Variant Also Negotiates',
        507 => 'Insufficient Storage',
        508 => 'Loop Detected',
        510 => 'Not Extended',
        511 => 'Network Authentication Required',
    ];

    public function __construct($body = '', $statusCode = 200, $headers = [])
    {
        $this->statusCode = $statusCode;
        $this->body = $body;

        // N'ajouter Content-Type par défaut QUE si pas déjà défini
        if (empty($headers['Content-Type'])) {
            $this->headers = [
                'Content-Type' => 'text/html; charset=UTF-8',
            ];
        } else {
            $this->headers = [];
        }

        // Ajouter les headers fournis
        $this->setHeaders($headers);
    }

    
    /**
     * Set the HTTP status code
     *
     * @param int $statusCode HTTP status code
     * @return self
     */
    public function setStatusCode($statusCode)
    {
        $this->statusCode = $statusCode;
        return $this;
    }
    
    /**
     * Get the HTTP status code
     *
     * @return int
     */
    public function getStatusCode()
    {
        return $this->statusCode;
    }
    
    /**
     * Set a response header
     *
     * @param string $name Header name
     * @param string $value Header value
     * @return self
     */
    public function setHeader($name, $value)
    {
        $this->headers[$name] = $value;
        return $this;
    }
    
    /**
     * Set multiple response headers
     *
     * @param array $headers Headers to set
     * @return self
     */
    public function setHeaders(array $headers)
    {
        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
        return $this;
    }
    
    /**
     * Get all response headers
     *
     * @return array
     */
    public function getHeaders()
    {
        return $this->headers;
    }
    
    /**
     * Set the response body
     *
     * @param string|array $body Response body
     * @return self
     */
    public function setBody($body)
    {
        $this->body = $body;
        return $this;
    }
    
    /**
     * Get the response body
     *
     * @return string|array|null
     */
    public function getBody()
    {
        return $this->body;
    }

    
    /**
     * Send the response
     *
     * @return void
     */
// Dans Response.php, modifiez la méthode send()
    public function send()
    {
        // Send status code
        http_response_code($this->statusCode);

        // Send headers
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        // Send body - CORRECTION pour les binaires
        if ($this->body !== null) {
            if (is_array($this->body) || is_object($this->body)) {
                echo json_encode($this->body);
            } else {
                // Pour les fichiers binaires, pas d'encodage supplémentaire
                echo $this->body;
            }
        }

        exit;
    }

// Modifiez aussi setContentType pour éviter charset sur les images
    public function setContentType($contentType)
    {
        $this->contentType = $contentType;

        // N'ajouter charset que pour les types textuels
        if (strpos($contentType, 'text/') === 0 ||
            strpos($contentType, 'application/json') === 0 ||
            strpos($contentType, 'application/xml') === 0) {
            $this->setHeader('Content-Type', $contentType . '; charset=UTF-8');
        } else {
            // Pour les images, PDF, etc. : pas de charset
            $this->setHeader('Content-Type', $contentType);
        }

        return $this;
    }

    /**
     * Create a HTML response
     *
     * @param string $html HTML content
     * @param int $statusCode HTTP status code
     * @return self
     */
    public function html($html, $statusCode = 200)
    {
        $this->setStatusCode($statusCode);
        $this->setContentType('text/html');
        $this->setBody($html);
        return $this;
    }
    
    /**
     * Create a JSON response
     *
     * @param array|object $data Data to encode as JSON
     * @param int $statusCode HTTP status code
     * @return self
     */
    public function json($data, $statusCode = 200)
    {
        $this->setStatusCode($statusCode);
        $this->setContentType('application/json');
        $this->setBody($data);
        return $this;
    }
    
    /**
     * Create a text response
     *
     * @param string $text Text content
     * @param int $statusCode HTTP status code
     * @return self
     */
    public function text($text, $statusCode = 200)
    {
        $this->setStatusCode($statusCode);
        $this->setContentType('text/plain');
        $this->setBody($text);
        return $this;
    }
    
    /**
     * Create a redirect response
     *
     * @param string $url URL to redirect to
     * @param int $statusCode HTTP status code
     * @return self
     */
    public function redirect($url, $statusCode = 302)
    {
        $this->setStatusCode($statusCode);
        $this->setHeader('Location', $url);
        return $this;
    }
    
    /**
     * Create a file download response
     *
     * @param string $filePath Path to the file
     * @param string $fileName Name of the file to download
     * @param string $contentType Content type of the file
     * @return self
     */
    public function download($filePath, $fileName = null, $contentType = null)
    {
        if (!file_exists($filePath)) {
            return $this->setStatusCode(404)->html('File not found');
        }
        
        $fileName = $fileName ?? basename($filePath);
        $contentType = $contentType ?? mime_content_type($filePath);
        
        $this->setStatusCode(200);
        $this->setContentType($contentType);
        $this->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        $this->setHeader('Content-Length', filesize($filePath));
        $this->setBody(file_get_contents($filePath));
        
        return $this;
    }
    
    /**
     * Create a not found response
     *
     * @param string $message Error message
     * @return self
     */
    public function notFound($message = 'Not Found')
    {
        return $this->setStatusCode(404)->html($message);
    }
    
    /**
     * Create a forbidden response
     *
     * @param string $message Error message
     * @return self
     */
    public function forbidden($message = 'Forbidden')
    {
        return $this->setStatusCode(403)->html($message);
    }
    
    /**
     * Create an unauthorized response
     *
     * @param string $message Error message
     * @return self
     */
    public function unauthorized($message = 'Unauthorized')
    {
        return $this->setStatusCode(401)->html($message);
    }
    
    /**
     * Create a bad request response
     *
     * @param string $message Error message
     * @return self
     */
    public function badRequest($message = 'Bad Request')
    {
        return $this->setStatusCode(400)->html($message);
    }
    
    /**
     * Create a server error response
     *
     * @param string $message Error message
     * @return self
     */
    public function serverError($message = 'Internal Server Error')
    {
        return $this->setStatusCode(500)->html($message);
    }
    
    /**
     * Create a validation error response
     *
     * @param array $errors Validation errors
     * @return self
     */
    public function validationError(array $errors)
    {
        return $this->setStatusCode(422)->json([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => $errors,
        ]);
    }
    
    /**
     * Create a success response
     *
     * @param array $data Response data
     * @param string $message Success message
     * @return self
     */
    public function success($data = [], $message = 'Success')
    {
        return $this->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ]);
    }
    
    /**
     * Create an error response
     *
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @return self
     */
    public function error($message = 'Error', $statusCode = 400)
    {
        return $this->setStatusCode($statusCode)->json([
            'status' => 'error',
            'message' => $message,
        ]);
    }
}