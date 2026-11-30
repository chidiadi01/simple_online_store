<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

route_dispatch(__DIR__ . '/controllers', [

    // Public
    'GET /categories'                 => 'CategoryList',      // the category tree (?personalized=1 ?view=1)
    'GET /categories/{id}/products'   => 'CategoryProducts',

    // Auth
    'POST /categories/{id}/view'      => ['CategoryView', 'auth'],   // record a category view

    // Admin
    'POST /categories'                => ['CategoryCreate', 'categories.manage'],
    'PATCH /categories/{id}'          => ['CategoryUpdate', 'categories.manage'],
    'DELETE /categories/{id}'         => ['CategoryDelete', 'categories.manage'],
]);