<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('/', 'Home::index');
$routes->get('home', 'Home::index');

// 迁移期占位：后续按阶段替换为 actual controllers
$routes->get('sheet', 'Sheet::index');
$routes->get('search', 'Search::index');
$routes->get('login', 'Auth::login');
$routes->get('logout', 'Auth::logout');
$routes->get('admin', 'Admin::index');
$routes->get('music', 'Music::index');
$routes->get('api/(:any)', 'Api::handle/$1');
$routes->post('api/(:any)', 'Api::handle/$1');
$routes->post('upload/(:any)', 'Upload::handle/$1');
