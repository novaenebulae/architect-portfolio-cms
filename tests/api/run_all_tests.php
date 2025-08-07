<?php
/**
 * API Tests Runner
 *
 * Runs all API tests in sequence
 */

define('APP_ROOT', dirname(__DIR__, 2));

// Include test classes
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/src/Core/Database.php';
require_once APP_ROOT . '/src/Core/Model.php';
require_once APP_ROOT . '/src/Models/Item.php';
require_once 'CabinetApiTest.php';
require_once 'LayoutApiTest.php';
require_once 'ProjectApiTest.php';
require_once APP_ROOT . '/src/Models/User.php';
require_once APP_ROOT . '/src/Models/User.php';

/**
 * Run all API tests
 */
function runAllTests() {
    echo "======================================================\n";
    echo "           RUNNING ALL API TESTS                      \n";
    echo "======================================================\n";

    $startTime = microtime(true);
    $testsPassed = true;

    try {
        // Run Project API tests
        echo "\n\n======================================================\n";
        echo "           PROJECT API TESTS                          \n";
        echo "======================================================\n";
        $projectTest = new ProjectApiTest();
        $projectTest->runTests();

        // Run Layout API tests
        echo "\n\n======================================================\n";
        echo "           LAYOUT API TESTS                           \n";
        echo "======================================================\n";
        $layoutTest = new LayoutApiTest();
        $layoutTest->runTests();

        // Run Cabinet API tests
        echo "\n\n======================================================\n";
        echo "           CABINET API TESTS                          \n";
        echo "======================================================\n";
        $cabinetTest = new CabinetApiTest();
        $cabinetTest->runTests();

    } catch (Exception $e) {
        echo "\nERROR: " . $e->getMessage() . "\n";
        $testsPassed = false;
    }

    $endTime = microtime(true);
    $executionTime = round($endTime - $startTime, 2);

    echo "\n\n======================================================\n";
    echo "           TEST SUMMARY                               \n";
    echo "======================================================\n";
    echo "Total execution time: {$executionTime} seconds\n";

    if ($testsPassed) {
        echo "All tests completed successfully!\n";
    } else {
        echo "Some tests failed. Please check the output above for details.\n";
    }

    echo "\n======================================================\n";
}

// Run all tests
runAllTests();

/**
 * Usage instructions
 *
 * To run all API tests:
 * php tests/api/run_all_tests.php
 *
 * To run individual test suites:
 * php tests/api/ProjectApiTest.php
 * php tests/api/LayoutApiTest.php
 * php tests/api/CabinetApiTest.php
 */