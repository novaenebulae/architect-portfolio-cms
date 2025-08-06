<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Error Controller
 * 
 * Handles error pages
 */
class ErrorController extends Controller
{
    /**
     * Display 404 Not Found page
     *
     * @param Request|string $message Error message or Request object
     * @return Response
     */
    public function notFound($message = null): Response
    {
        // Log the error with appropriate message
        $errorMessage = ($message instanceof Request) ? 'Page Not Found' : ($message ?? 'Not Found');
        error_log("404 Not Found: {$errorMessage}");

        ob_start();
        require APP_ROOT . '/src/Views/errors/404.php';
        $content = ob_get_clean();

        // Return 404 response with the error view
        return (new Response())
            ->setStatusCode(404)
            ->html($content);
    }
    
    /**
     * Display 500 Server Error page
     *
     * @param string $message Error message
     * @return Response
     */
    public function serverError($message = 'Internal Server Error')
    {
        // Log the 500 error
        error_log("500 Server Error: " . $message);
        
        // Return 500 response with the error view
        return (new Response())
            ->setStatusCode(500)
            ->html(file_get_contents(APP_ROOT . '/src/Views/errors/500.php'));
    }
    
    /**
     * Display a custom error page
     *
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @return Response
     */
    public function error($message = 'Error', $statusCode = 400)
    {
        // Log the error
        error_log("$statusCode Error: $message");
        
        // Create a simple error page if no template exists
        $html = '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>' . $statusCode . ' - Error</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    line-height: 1.6;
                    color: #333;
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 2rem;
                    text-align: center;
                }
                h1 {
                    font-size: 3rem;
                    margin-bottom: 1rem;
                    color: #444;
                }
                .error-code {
                    font-size: 8rem;
                    font-weight: bold;
                    color: #e74c3c;
                    margin: 0;
                    line-height: 1;
                }
                .error-message {
                    font-size: 1.5rem;
                    margin-bottom: 2rem;
                    color: #666;
                }
                .back-link {
                    display: inline-block;
                    margin-top: 2rem;
                    padding: 0.75rem 1.5rem;
                    background-color: #3498db;
                    color: white;
                    text-decoration: none;
                    border-radius: 4px;
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <p class="error-code">' . $statusCode . '</p>
                <h1>Error</h1>
                <p class="error-message">' . htmlspecialchars($message) . '</p>
                <a href="/" class="back-link">Return to Home</a>
            </div>
        </body>
        </html>';
        
        // Return response with the error page
        return (new Response())
            ->setStatusCode($statusCode)
            ->html($html);
    }
}