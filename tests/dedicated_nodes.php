<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Http\Controllers\V1\Client\ClientController;
use App\Http\Controllers\V2\Admin\Server\ManageController;
use App\Http\Middleware\Client;
use App\Http\Requests\Admin\ServerSave;
use App\Models\Server;
use App\Models\User;
use App\Services\NodeSyncService;
use App\Services\ServerService;
use App\Support\Setting;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;

$root = dirname(__DIR__);
$app = new Application($root);
Facade::setFacadeApplication($app);
$db = new Capsule($app);
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setAsGlobal();
$db->bootEloquent();
$app->instance('db', $db->getDatabaseManager());
$app->bind('db.schema', fn () => $db->schema());
$app->instance('cache', new CacheRepository(new ArrayStore()));
$app->instance(Setting::class, new class {
    public function get(string $key): mixed { return null; }
});
$app->instance('protocols.flags', []);
$app->instance('protocols.manager', new class {
    public function matchProtocolClassName(string $flag): ?string { return null; }
});
$app->instance('auth', new class {
    public User $user;
    public function setUser(User $user): void { $this->user = $user; }
});
$redis = new class {
    public array $messages = [];
    public function publish(string $topic, string $message): void
    {
        $this->messages[] = json_decode($message, true, flags: JSON_THROW_ON_ERROR);
    }
};
$app->instance('redis', $redis);
$validator = new Factory(new Translator(new ArrayLoader(), 'en'), $app);
$app->instance('validator', $validator);
Request::macro('validate', function (array $rules) use ($validator) {
    return $validator->make($this->all(), $rules)->validate();
});
$app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class,
    (new ReflectionClass(ResponseFactory::class))->newInstanceWithoutConstructor());

$db->schema()->create('v2_user', function (Blueprint $table) {
    $table->increments('id');
    $table->string('email')->unique();
    $table->string('uuid');
    $table->string('token')->unique();
    $table->integer('group_id')->nullable();
    $table->integer('plan_id')->default(1);
    $table->integer('transfer_enable')->default(100);
    $table->integer('u')->default(0);
    $table->integer('d')->default(0);
    $table->boolean('banned')->default(false);
    $table->integer('expired_at')->nullable();
    $table->integer('speed_limit')->nullable();
    $table->integer('device_limit')->nullable();
});
$db->schema()->create('v2_server', function (Blueprint $table) {
    $table->increments('id');
    $table->string('name');
    $table->string('type');
    $table->string('host');
    $table->string('port');
    $table->integer('server_port');
    $table->decimal('rate');
    $table->integer('sort')->nullable();
    $table->integer('parent_id')->nullable();
    $table->integer('transfer_enable')->nullable();
    $table->integer('u')->default(0);
    $table->integer('d')->default(0);
    $table->json('group_ids')->nullable();
    $table->json('protocol_settings')->nullable();
    $table->boolean('show')->default(true);
    $table->timestamps();
});
$node = [
    'name' => 'Group node', 'host' => 'group.example.test', 'port' => '443', 'server_port' => 443,
    'type' => 'trojan', 'rate' => 1, 'group_ids' => ['1'],
    'protocol_settings' => ['network' => 'tcp', 'tls' => 1],
];
$public = Server::create($node);
$migration = require $root . '/database/migrations/2026_12_12_000001_add_assigned_user_to_servers.php';
$migration->up();
foreach ([1 => 'one', 2 => 'two'] as $id => $name) {
    $db->table('v2_user')->insert([
        'id' => $id, 'email' => $name . '@example.test', 'uuid' => '11111111-1111-4111-8111-11111111111' . $id,
        'token' => str_repeat((string) $id, 32), 'group_id' => 1,
    ]);
}
$first = User::findOrFail(1);
$second = User::findOrFail(2);

function expect(bool $result, string $message): void
{
    if (!$result) throw new RuntimeException($message);
}

$admin = new ManageController();
$save = function (array $data) use ($admin, $validator) {
    $request = ServerSave::create('/', 'POST', $data);
    $request->setValidator($validator->make($request->all(), $request->rules()));
    return $admin->save($request);
};
$subscribe = function (User $user) use ($app): string {
    $request = Request::create('/subscribe', 'GET', ['token' => $user->token, 'user_id' => 1]);
    $request->setUserResolver(fn () => $app['auth']->user);
    $response = (new Client())->handle($request, fn ($request) => (new ClientController())->subscribe($request));
    expect($response->getStatusCode() === 200, 'Subscription request failed.');
    return base64_decode($response->getContent(), true);
};

$dedicated = ['name' => 'Dedicated node', 'host' => 'private.example.test', 'assigned_email' => $first->email] + $node;
expect($save(['assigned_email' => 'missing@example.test'] + $dedicated)->getStatusCode() === 422, 'A nonexistent user was accepted.');
expect($save(['id' => $public->id] + $dedicated)->getStatusCode() === 422, 'A public node was silently converted to private.');
try {
    $save(['assigned_email' => ''] + $dedicated);
    throw new RuntimeException('A blank owner was accepted.');
} catch (ValidationException $expected) {
    expect(isset($expected->errors()['assigned_email']), 'Expected validation on the owner field.');
}
expect($save($dedicated)->getStatusCode() === 200, 'Creating a dedicated node failed.');
$private = Server::where('host', 'private.example.test')->firstOrFail();
expect($private->assigned_user_id === $first->id, 'Dedicated owner did not persist: ' . json_encode([$private->assigned_user_id, $first->id]));
expect($private->group_ids === [], 'Dedicated node retained legacy group access: ' . json_encode($private->group_ids));
expect($save(['parent_id' => $private->id] + $node)->getStatusCode() === 422, 'A public child can reuse a private node.');

expect(str_contains($subscribe($first), $private->host) && str_contains($subscribe($first), $first->uuid), 'Owner subscription is missing the node or credential.');
$other = $subscribe($second);
expect(str_contains($other, $public->host) && !str_contains($other, $private->host), 'Another user in the same group received the dedicated node.');
expect(array_column(ServerService::getAvailableServers($first), 'assigned_user_id') === [], 'Owner ID leaked into client data.');
expect(ServerService::getAvailableUsers($private)->pluck('id')->all() === [$first->id], 'Node user list was not owner-only.');
expect(ServerService::getAvailableUsers($public)->pluck('id')->all() === [$first->id, $second->id], 'Public node group access changed.');
$db->table('v2_user')->where('id', $first->id)->update(['group_id' => null]);
$withoutGroup = $subscribe($first->refresh());
expect(str_contains($withoutGroup, $private->host) && !str_contains($withoutGroup, $public->host), 'Dedicated visibility relied on group membership.');

$app['cache']->put('node_ws_alive:' . $private->id, true);
NodeSyncService::notifyUserChanged($second);
expect($redis->messages === [], 'The WebSocket path sent an unrelated user to the private node.');
NodeSyncService::notifyUserChanged($first);
expect(array_column($redis->messages[0]['data']['users'], 'id') === [$first->id], 'WebSocket update was not owner-only.');

expect($save(['id' => $private->id, 'assigned_email' => $second->email] + $dedicated)->getStatusCode() === 200, 'Reassigning the node failed.');
expect(!str_contains($subscribe($first), $private->host) && str_contains($subscribe($second), $private->host), 'Reassignment did not replace the previous owner.');
expect(ServerService::getAvailableUsers($private->refresh())->pluck('id')->all() === [$second->id], 'Reassignment did not replace backend credentials.');
$private->update(['show' => false]);
expect(!str_contains($subscribe($second), $private->host), 'Hidden node appeared in the subscription.');
$second->delete();
NodeSyncService::notifyAssignedUserDeleted($second->id);
expect(end($redis->messages)['data']['users'] === [], 'Deleted owner credentials were not cleared.');
expect($private->refresh()->assigned_user_id === $second->id && ServerService::getAvailableUsers($private)->isEmpty(), 'Deleting an owner exposed their private node.');
echo "Dedicated node creation, subscription isolation, node credentials, WebSocket updates and reassignment passed.\n";
