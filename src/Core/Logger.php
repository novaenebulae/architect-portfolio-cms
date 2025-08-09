<?php
namespace Core;

/**
 * Logger Class
 *
 * Centralise tous les logs de l'application avec différents niveaux
 */
class Logger
{
    const DEBUG = 'DEBUG';
    const INFO = 'INFO';
    const NOTICE = 'NOTICE';
    const WARNING = 'WARNING';
    const ERROR = 'ERROR';
    const CRITICAL = 'CRITICAL';

    /**
     * Configuration du logger
     *
     * @var array
     */
    private static $config = [
        'enabled' => true,
        'level' => 'debug',
        'file' => null,
        'error_file' => null,
        'format' => '[{timestamp}] {level}: {message} {context}'
    ];

    /**
     * Instance singleton
     *
     * @var Logger
     */
    private static $instance = null;

    /**
     * Niveaux de log avec priorités
     *
     * @var array
     */
    private static $levels = [
        'debug' => 100,
        'info' => 200,
        'notice' => 250,
        'warning' => 300,
        'error' => 400,
        'critical' => 500
    ];

    /**
     * Constructor privé pour singleton
     */
    private function __construct() {}

    /**
     * Obtenir l'instance du logger
     *
     * @return Logger
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
            self::loadConfig();
        }
        return self::$instance;
    }

    /**
     * Charger la configuration
     *
     * @return void
     */
    private static function loadConfig()
    {
        global $config;

        // Configuration par défaut
        self::$config['file'] = APP_ROOT . '/logs/app.log';
        self::$config['error_file'] = APP_ROOT . '/logs/php_errors.log';

        // Charger depuis la config de l'app
        if (isset($config['app']['logging'])) {
            $logging = $config['app']['logging'];

            if (isset($logging['enabled'])) {
                self::$config['enabled'] = $logging['enabled'];
            }

            if (isset($logging['level'])) {
                self::$config['level'] = strtolower($logging['level']);
            }

            if (isset($logging['file'])) {
                self::$config['file'] = $logging['file'];
            }

            if (isset($logging['error_file'])) {
                self::$config['error_file'] = $logging['error_file'];
            }
        }

        // Créer les dossiers si nécessaire
        foreach ([self::$config['file'], self::$config['error_file']] as $file) {
            if ($file) {
                $dir = dirname($file);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
            }
        }
    }

    /**
     * Logger un message avec niveau DEBUG
     *
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function debug($message, $context = [])
    {
        self::log(self::DEBUG, $message, $context);
    }

    /**
     * Logger un message avec niveau INFO
     *
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function info($message, $context = [])
    {
        self::log(self::INFO, $message, $context);
    }

    /**
     * Logger un message avec niveau NOTICE
     *
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function notice($message, $context = [])
    {
        self::log(self::NOTICE, $message, $context);
    }

    /**
     * Logger un message avec niveau WARNING
     *
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function warning($message, $context = [])
    {
        self::log(self::WARNING, $message, $context);
    }

    /**
     * Logger un message avec niveau ERROR
     *
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function error($message, $context = [])
    {
        self::log(self::ERROR, $message, $context);
    }

    /**
     * Logger un message avec niveau CRITICAL
     *
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function critical($message, $context = [])
    {
        self::log(self::CRITICAL, $message, $context);
    }

    /**
     * Logger un message avec un niveau spécifique
     *
     * @param string $level Niveau du log
     * @param string $message Message à logger
     * @param array $context Contexte additionnel
     * @return void
     */
    public static function log($level, $message, $context = [])
    {
        // Initialiser si nécessaire
        if (self::$instance === null) {
            self::getInstance();
        }

        // Vérifier si le logging est activé
        if (!self::$config['enabled']) {
            return;
        }

        // Vérifier le niveau de log
        $currentLevelPriority = self::$levels[self::$config['level']] ?? 100;
        $messageLevelPriority = self::$levels[strtolower($level)] ?? 100;

        if ($messageLevelPriority < $currentLevelPriority) {
            return;
        }

        // Formater le message
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';

        $formattedMessage = str_replace(
            ['{timestamp}', '{level}', '{message}', '{context}'],
            [$timestamp, $level, $message, $contextStr],
            self::$config['format']
        );

        // Écrire dans les fichiers
        self::writeToFile($formattedMessage, $level);

        // Écrire aussi dans le log PHP pour compatibilité
        error_log("[$level] $message" . $contextStr);
    }

    /**
     * Écrire dans le fichier approprié
     *
     * @param string $message Message formaté
     * @param string $level Niveau du log
     * @return void
     */
    private static function writeToFile($message, $level)
    {
        // Déterminer le fichier à utiliser
        $file = self::$config['file'];

        // Les erreurs et critiques vont aussi dans error_file
        if (in_array(strtolower($level), ['error', 'critical']) && self::$config['error_file']) {
            error_log($message, 3, self::$config['error_file']);
        }

        // Tous les logs vont dans le fichier principal
        if ($file) {
            error_log($message, 3, $file);
        }
    }

    /**
     * Logger une exception
     *
     * @param \Exception $exception Exception à logger
     * @param string $level Niveau du log (par défaut ERROR)
     * @return void
     */
    public static function exception(\Exception $exception, $level = self::ERROR)
    {
        $context = [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ];

        self::log($level, $exception->getMessage(), $context);
    }

    /**
     * Logger les informations de débogage d'une variable
     *
     * @param mixed $var Variable à déboguer
     * @param string $label Label pour identifier la variable
     * @return void
     */
    public static function dump($var, $label = 'DEBUG_DUMP')
    {
        $dump = print_r($var, true);
        self::debug("$label: $dump");
    }
}