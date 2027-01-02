<?php

// One client of BookingRaceTest in its own process: waits at the start line, runs one booking action and prints the answer.

use App\Actions\Booking\ConfirmBooking;
use App\Actions\Booking\HoldSlot;
use App\Models\Service;
use App\Models\Worker;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$job = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR);
config([
    'database.default' => 'pgsql',
    'database.connections.pgsql.url' => null,
    'database.connections.pgsql.database' => getenv('TEST_PGSQL_DATABASE'),
]);
Carbon::setTestNow(Carbon::parse($job['now']));
CarbonImmutable::setTestNow(CarbonImmutable::parse($job['now']));

$session = new Store('race', new ArraySessionHandler(10));
$session->put($job['session']);
if ($job['action'] === 'hold') {
    $worker = Worker::query()->findOrFail($job['worker']);
    $service = Service::query()->where('slug', $job['service'])->firstOrFail();
    $run = fn () => app(HoldSlot::class)->handle($session, $worker, $service, CarbonImmutable::parse($job['starts_at']));
} else {
    $run = fn () => app(ConfirmBooking::class)->handle($session, $job['client']);
}

DB::select('select pg_advisory_lock_shared(?)', [$job['start_line']]);

try {
    $run();
    $answer = ['status' => 201];
} catch (ValidationException $error) {
    $answer = ['status' => 422, 'message' => $error->getMessage()];
} catch (HttpExceptionInterface $error) {
    $answer = ['status' => $error->getStatusCode(), 'message' => $error->getMessage()];
} catch (Throwable $error) {
    $answer = ['status' => 500, 'message' => $error->getMessage()];
}

echo json_encode($answer);
