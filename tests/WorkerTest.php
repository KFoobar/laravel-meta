<?php

namespace KFoobar\LaravelMeta\Tests;

use Throwable;

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use KFoobar\LaravelMeta\Facades\Meta;
use KFoobar\LaravelMeta\MetaServiceProvider;
use Laravel\Octane\ApplicationFactory;
use Laravel\Octane\Contracts\Client;
use Laravel\Octane\OctaneResponse;
use Laravel\Octane\OctaneServiceProvider;
use Laravel\Octane\RequestContext;
use Laravel\Octane\Worker;
use Orchestra\Testbench\TestCase;

class WorkerTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [MetaServiceProvider::class, OctaneServiceProvider::class];
    }

    public function testIsolatedRequestsInAWarmedWorker(): void
    {
        Meta::setTitle('Boot');
        Route::get('/meta/{name}', function ($name) {
            $before = Meta::getTitle();
            Meta::setTitle($name);
            return response()->json([$before, app('meta')->getTitle()]);
        });
        $factory = new class($this->app) extends ApplicationFactory {
            public function __construct(private Application $ready) {}
            public function createApplication(array $initialInstances = []): Application
            {
                foreach ($initialInstances as $key => $value) { $this->ready->instance($key, $value); }
                return $this->ready;
            }
        };
        $client = new class implements Client {
            public array $received = [];
            public function marshalRequest(RequestContext $context): array { return []; }
            public function respond(RequestContext $context, OctaneResponse $response): void
            {
                $this->received[] = [$response->response->getStatusCode(), json_decode($response->response->getContent(), true)];
            }
            public function error(Throwable $error, Application $app, Request $request, RequestContext $context): void { throw $error; }
        };
        $worker = new Worker($factory, $client);
        $worker->boot();
        foreach (['first', 'second'] as $name) {
            $worker->handle(Request::create('/meta/'.$name), new RequestContext());
        }
        $worker->terminate();
        $this->assertSame([[200, [null, 'first']], [200, [null, 'second']]], $client->received);
        $this->assertNull(Meta::getTitle());
    }
}
