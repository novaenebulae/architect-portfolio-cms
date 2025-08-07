<?php
namespace Utils;

use Models\User;
use Core\Database;

/**
 * Token Cleaner Utility
 *
 * Handles cleanup of expired tokens and sessions
 */
class TokenCleaner
{
    /**
     * User model instance
     *
     * @var User
     */
    protected $userModel;

    /**
     * Database instance
     *
     * @var Database
     */
    protected $db;

    /**
     * Constructor
     *
     * @param Database|null $db Database instance
     */
    public function __construct($db = null)
    {
        // Get database instance from global scope if not provided
        if ($db === null) {
            global $db;
            $this->db = $db;
        } else {
            $this->db = $db;
        }

        $this->userModel = new User($this->db);
    }

    /**
     * Clean expired tokens from the database
     *
     * @return int Number of tokens cleaned
     */
    public function cleanExpiredTokens()
    {
        return $this->userModel->clearExpiredTokens();
    }

    /**
     * Clean expired sessions
     *
     * This method removes session files that are older than the session timeout
     *
     * @param int $maxLifetime Maximum session lifetime in seconds (default: 8 hours)
     * @return int Number of sessions cleaned
     */
    public function cleanExpiredSessions($maxLifetime = 28800)
    {
        $count = 0;
        $sessionPath = session_save_path();

        // If no session path is set, use the default tmp directory
        if (empty($sessionPath)) {
            $sessionPath = sys_get_temp_dir();
        }

        // Get all session files
        $sessionFiles = glob($sessionPath . '/sess_*');

        if (!$sessionFiles) {
            return 0;
        }

        $now = time();

        foreach ($sessionFiles as $file) {
            // Skip if not a file or not readable
            if (!is_file($file) || !is_readable($file)) {
                continue;
            }

            // Check if the file is older than the maximum lifetime
            if ($now - filemtime($file) > $maxLifetime) {
                // Try to delete the file
                if (@unlink($file)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Run all cleanup tasks
     *
     * @return array Array with counts of cleaned items
     */
    public function runCleanup()
    {
        $tokensCount = $this->cleanExpiredTokens();
        $sessionsCount = $this->cleanExpiredSessions();

        return [
            'tokens' => $tokensCount,
            'sessions' => $sessionsCount
        ];
    }
}