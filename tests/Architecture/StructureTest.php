<?php

declare(strict_types=1);

use Tests\Architecture\ClassRules;

it('keeps every action final readonly, named Action, with one public execute method', function (): void {
    expect(ClassRules::actions())->toBeEmpty();
});

it('keeps every pure engine final readonly with one public execute method', function (): void {
    expect(ClassRules::engines())->toBeEmpty();
});

it('keeps every web and api controller final and invokable', function (): void {
    expect(ClassRules::controllers())->toBeEmpty();
});

it('dispatches every domain event after commit', function (): void {
    expect(ClassRules::events())->toBeEmpty();
});

it('queues every listener', function (): void {
    expect(ClassRules::listeners())->toBeEmpty();
});

it('names every job with the Job suffix and queues it', function (): void {
    expect(ClassRules::jobs())->toBeEmpty();
});

it('keeps every data transfer object final and readonly', function (): void {
    expect(ClassRules::dataTransferObjects())->toBeEmpty();
});

it('keeps every concrete application class final', function (): void {
    expect(ClassRules::finalClasses())->toBeEmpty();
});

it('lists every feature provider in bootstrap providers', function (): void {
    expect(ClassRules::unregisteredProviders())->toBeEmpty();
});

it('keeps the horizontal layer folders empty', function (): void {
    expect(ClassRules::forbiddenGlobalFolders())->toBeEmpty();
});
