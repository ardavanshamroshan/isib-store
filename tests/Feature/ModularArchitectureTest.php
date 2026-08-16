<?php

use Nwidart\Modules\Facades\Module;

test('required domain modules exist and are enabled', function () {
    $expected = ['User', 'Product', 'Order', 'Payment', 'Delivery'];

    foreach ($expected as $name) {
        expect(Module::has($name))->toBeTrue("Module [{$name}] missing");
        expect(Module::isEnabled($name))->toBeTrue("Module [{$name}] disabled");
    }
});

test('each module keeps only its required structural roots', function () {
    $modules = ['User', 'Product', 'Order', 'Payment', 'Delivery'];
    $folders = [
        'app',
        'database',
        'tests',
    ];

    foreach ($modules as $module) {
        foreach ($folders as $folder) {
            $path = base_path("Modules/{$module}/{$folder}");

            expect(is_dir($path))->toBeTrue("Missing {$module}/{$folder}");
        }
    }
});
