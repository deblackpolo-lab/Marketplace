<?php

declare(strict_types=1);

/* A single bounded native reset attempt. Private settings/proofs arrive on stdin. */
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');

try {
    if (PHP_SAPI !== 'cli' || count($argv) !== 1) {
        throw new LogicException('Worker invocation refused.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $input = json_decode((string) stream_get_contents(STDIN, 8193), true, 8, JSON_THROW_ON_ERROR);
    if (!is_array($input) || !in_array($input['slot'] ?? null, [1, 2], true)
        || !is_string($input['case'] ?? null) || !preg_match('/\Aparallel-reset-[a-f0-9]{16}\z/D', $input['case'])
        || ($input['email'] ?? null) !== $input['case'].'@example.test'
        || !is_string($input['token'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/D', $input['token'])
        || !is_string($input['replacement'] ?? null) || strlen($input['replacement']) < 12 || strlen($input['replacement']) > 72) {
        throw new LogicException('Bounded fictional worker input required.');
    }
    Tests\Support\Stage16NativeEnvironment::initialize($input);
    $caseDirectory = Tests\Support\Stage16NativeEnvironment::runtime().'/'.$input['case'];
    if (str_replace('\\', '/', (string) realpath($caseDirectory)) !== $caseDirectory) {
        throw new LogicException('Private existing case directory required.');
    }
    $app = Tests\Support\Stage16NativeEnvironment::application('/reset-password');
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $connection = $app['db']->connection();
    Tests\Support\Stage16NativeEnvironment::verify($connection->getPdo());
    $delayed = false;
    $connection->listen(static function (Illuminate\Database\Events\QueryExecuted $event) use (&$delayed): void {
        if (!$delayed && preg_match('/\Aselect\b/i', $event->sql)
            && str_contains($event->sql, '`client_password_reset_tokens`')) {
            $delayed = true;
            // Widen the vulnerable read-before-delete window; never wait for a peer holding a row lock.
            usleep(250000);
        }
    });
    $ready = fopen($caseDirectory.'/ready-'.$input['slot'].'.json', 'xb');
    if ($ready === false || fwrite($ready, '{"ready":true}') !== 14) {
        throw new LogicException('Exclusive worker readiness failed.');
    }
    fclose($ready);
    $deadline = microtime(true) + 12;
    while (!is_file($caseDirectory.'/start.json')) {
        if (microtime(true) >= $deadline) {
            throw new LogicException('Worker barrier expired.');
        }
        usleep(10000);
    }
    $request = Illuminate\Http\Request::create(config('app.url').'/reset-password', 'POST', [
        'email' => $input['email'], 'token' => $input['token'],
        'password' => $input['replacement'], 'password_confirmation' => $input['replacement'],
    ]);
    $session = $app['session']->driver();
    $session->start();
    $session->regenerateToken();
    $request->setLaravelSession($session);
    $app->instance('request', $request);
    $app['url']->setRequest($request);
    $response = $app->make(App\Http\Controllers\Auth\NewPasswordController::class)->store($request);
    $accepted = $response->getTargetUrl() === route('client');
    $rejected = $response->getTargetUrl() === route('password.request');
    if (!$accepted && !$rejected) {
        throw new LogicException('Unexpected reset outcome.');
    }
    $connection->disconnect();
    unset($input, $request);
    echo json_encode(['ok' => true, 'accepted' => $accepted, 'delayed' => $delayed], JSON_THROW_ON_ERROR);
    exit(0);
} catch (Throwable) {
    // No exception message, SQL, URL, credentials, proofs or session contents leave this worker.
    echo '{"ok":false,"accepted":false,"delayed":false}';
    exit(1);
}
