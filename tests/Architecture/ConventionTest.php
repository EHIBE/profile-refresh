<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Tests\Architecture\FeatureClasses;

it('finds feature namespaces that hold a folder', function (): void {
    expect(FeatureClasses::namespacesWith('Http/Controllers'))->toContain('App\\Features\\Home\\Http\\Controllers')
        ->and(FeatureClasses::namespacesWith('Models'))->toContain('App\\Features\\Accounts\\Models', 'App\\Features\\Profiles\\Models')
        ->and(FeatureClasses::namespacesWith('Missing'))->toBeEmpty();
});

if (FeatureClasses::namespacesWith('Models') !== []) {
    arch('models extend the Eloquent model')
        ->expect(FeatureClasses::namespacesWith('Models'))
        ->classes()
        ->toExtend(Model::class)
        ->ignoring(FeatureClasses::namespacesWith('Models/Queries'));
}

if (FeatureClasses::namespacesWith('Models/Queries') !== []) {
    arch('read queries are final readonly classes named Query')
        ->expect(FeatureClasses::namespacesWith('Models/Queries'))
        ->classes()
        ->toBeFinal()
        ->toBeReadonly()
        ->toHaveSuffix('Query');
}

arch('feature providers are service providers named FeatureProvider')
    ->expect(FeatureClasses::namespacesWith('Providers'))
    ->toExtend(ServiceProvider::class)
    ->toHaveSuffix('FeatureProvider');

$controller_namespaces = [...FeatureClasses::namespacesWith('Http/Controllers'), ...FeatureClasses::namespacesWith('Api/Controllers')];

if ($controller_namespaces !== []) {
    arch('web and api controllers are invokable and named Controller')
        ->expect($controller_namespaces)
        ->toBeInvokable()
        ->toHaveSuffix('Controller')
        ->not->toHaveProtectedMethods();
}

if (FeatureClasses::namespacesWith('Enums') !== []) {
    arch('enums folders hold only enums named Enum')
        ->expect(FeatureClasses::namespacesWith('Enums'))
        ->toBeEnums()
        ->toHaveSuffix('Enum');
}

if (FeatureClasses::namespacesWith('Actions') !== []) {
    arch('actions hold only injected dependencies and document their methods')
        ->expect(FeatureClasses::namespacesWith('Actions'))
        ->toOnlyHaveConstructorDependencies()
        ->toHaveMethodsDocumented()
        ->toHaveSuffix('Action')
        ->ignoring(FeatureClasses::namespacesWith('Actions/Engines'));
}
