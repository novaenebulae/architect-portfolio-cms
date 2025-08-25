<?php
/**
 * Markdown/HTML Content Renderer
 *
 * Safely renders HTML content with whitelisted tags
 * Expected variables: $content (string with HTML content)
 */

if (!isset($content) || empty($content)) {
    return;
}

/**
 * Sanitize HTML content with whitelist approach
 * Allows only safe HTML tags as specified in documentation
 */
if (!function_exists('sanitizeHtmlContent')) {
    function sanitizeHtmlContent($html) {
        // Allowed tags as per specification: p, br, strong, em, ul, ol, li, h2, h3
        $allowedTags = [
            'p' => [],
            'br' => [],
            'strong' => [],
            'em' => [],
            'ul' => [],
            'ol' => [],
            'li' => [],
            'h2' => [],
            'h3' => [],
            'b' => [], // Convert to strong
            'i' => [], // Convert to em
            'u' => []  // Allow underline
        ];

        // Remove any potentially harmful attributes and scripts
        $html = strip_tags($html, '<' . implode('><', array_keys($allowedTags)) . '>');

        // Convert deprecated tags to semantic equivalents
        $html = str_replace(['<b>', '</b>'], ['<strong>', '</strong>'], $html);
        $html = str_replace(['<i>', '</i>'], ['<em>', '</em>'], $html);

        // Remove any remaining script tags, style tags, and event handlers
        $html = preg_replace('/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi', '', $html);
        $html = preg_replace('/<style\b[^<]*(?:(?!<\/style>)<[^<]*)*<\/style>/mi', '', $html);
        $html = preg_replace('/\son\w+\s*=\s*["\']?[^"\'>]*["\']?/i', '', $html);
        $html = preg_replace('/\s(javascript|vbscript|data):[^"\'>\s]*/i', '', $html);

        // Clean up empty paragraphs and excessive whitespace
        $html = preg_replace('/<p[^>]*>[\s]*<\/p>/', '', $html);
        $html = preg_replace('/[\r\n\t]+/', ' ', $html);
        $html = preg_replace('/[ ]{2,}/', ' ', $html);

        return trim($html);
    }
}

/**
 * Convert simple markdown-style formatting to HTML if needed
 */
if (!function_exists('processBasicMarkdown')) {
    function processBasicMarkdown($content) {
        // Only process if content doesn't already contain HTML tags
        if (strip_tags($content) === $content) {
            // Convert line breaks to <br> tags
            $content = nl2br($content);

            // Convert **bold** to <strong>
            $content = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $content);

            // Convert *italic* to <em>
            $content = preg_replace('/(?<!\*)\*(?!\*)(.*?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $content);

            // Convert simple lists (lines starting with - or *)
            $content = preg_replace('/^[\-\*]\s+(.*)$/m', '<li>$1</li>', $content);

            // Wrap consecutive <li> items in <ul>
            $content = preg_replace('/(<li>.*<\/li>)(?:\s*(<li>.*<\/li>))+/s', '<ul>$0</ul>', $content);
            $content = preg_replace('/(?<!<ul>)(<li>.*?<\/li>)(?!.*<\/li>)/s', '<ul>$1</ul>', $content);

            // Convert # Headings
            $content = preg_replace('/^## (.*)$/m', '<h2>$1</h2>', $content);
            $content = preg_replace('/^### (.*)$/m', '<h3>$1</h3>', $content);

            // Wrap plain text paragraphs
            $lines = explode("\n", $content);
            $inList = false;
            $processedLines = [];

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) {
                    $processedLines[] = '';
                    continue;
                }

                // Skip if already HTML
                if (preg_match('/^<(h[23]|ul|li|br)/', $line)) {
                    $processedLines[] = $line;
                    continue;
                }

                // Wrap in paragraph if not empty and not HTML
                if (!empty($line) && !preg_match('/^</', $line)) {
                    $processedLines[] = '<p>' . $line . '</p>';
                } else {
                    $processedLines[] = $line;
                }
            }

            $content = implode("\n", $processedLines);
        }

        return $content;
    }
}

// Process the content
$processedContent = processBasicMarkdown($content);
$safeContent = sanitizeHtmlContent($processedContent);

// Output the safe content
echo $safeContent;
?>