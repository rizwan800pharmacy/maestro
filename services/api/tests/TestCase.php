<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $application = parent::createApplication();
        $application['config']->set('database.default', 'sqlite');
        $application['config']->set('database.connections.sqlite.database', ':memory:');
        $application['config']->set('cache.default', 'array');
        $application['config']->set('queue.default', 'sync');
        $application['config']->set('mail.default', 'array');

        return $application;
    }
}
