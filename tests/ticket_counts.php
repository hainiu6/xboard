<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Http\Controllers\V1\User\TicketController as UserTickets;
use App\Http\Controllers\V2\Admin\TicketController as AdminTickets;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\ResponseFactory;

$app = new Application(dirname(__DIR__));
$db = new Capsule($app);
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setAsGlobal();
$db->bootEloquent();
$app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class,
    (new ReflectionClass(ResponseFactory::class))->newInstanceWithoutConstructor());

$db->schema()->create('v2_ticket', function (Blueprint $table) {
    $table->increments('id');
    $table->integer('user_id');
    $table->integer('status');
    $table->integer('reply_status');
});
$db->table('v2_ticket')->insert([
    ['id' => 1, 'user_id' => 1, 'status' => 0, 'reply_status' => 0],
    ['id' => 2, 'user_id' => 1, 'status' => 0, 'reply_status' => 1],
    ['id' => 3, 'user_id' => 1, 'status' => 1, 'reply_status' => 0],
    ['id' => 4, 'user_id' => 2, 'status' => 0, 'reply_status' => 0],
]);

$user = new UserTickets();
$admin = new AdminTickets();
$request = Request::create('/')->setUserResolver(fn () => (object) ['id' => 1]);
$count = fn ($response) => $response->getData(true)['data']['count'];
if ($count($user->openCount($request)) !== 2 || $count($admin->pendingCount()) !== 2) {
    throw new RuntimeException('User counts must be owner-scoped and admin counts must exclude replied and closed tickets.');
}
$db->table('v2_ticket')->where('id', 1)->update(['reply_status' => 1]);
if ($count($user->openCount($request)) !== 2 || $count($admin->pendingCount()) !== 1) {
    throw new RuntimeException('A staff reply must clear the pending count while the ticket remains open.');
}
$db->table('v2_ticket')->where('id', 4)->update(['status' => 1]);
if ($count($admin->pendingCount()) !== 0) {
    throw new RuntimeException('Closing a ticket must clear it from the pending count.');
}
echo "User ticket isolation, open counts and admin counts after reply and close passed.\n";
