<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('/excel/export-expenses', 'ExcelReportController::exportExpenses');
$routes->get('/excel', 'ExcelReportController::index');
