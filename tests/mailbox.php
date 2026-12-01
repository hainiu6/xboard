<?php
// Exercise delivery and the recipient boundary against an isolated SQLite database.
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Http\Controllers\V1\User\MailboxController as Inbox;
use App\Http\Controllers\V2\Admin\MailboxController as Composer;
use App\Models\MailboxMessage;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;

$app = new Application(dirname(__DIR__));
Facade::setFacadeApplication($app);
$db = new Capsule($app);
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setAsGlobal();
$db->bootEloquent();
$app->instance('db', $db->getDatabaseManager());
$app->bind('db.schema', fn () => $db->schema());
$validator = new Factory(new Translator(new ArrayLoader(), 'en'), $app);
Request::macro('validate', function (array $rules) use ($validator) {
    return $validator->make($this->all(), $rules)->validate();
});
$app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new class {
    public function json($data, $status = 200, $headers = []) { return new JsonResponse($data, $status, $headers); }
});

$db->schema()->create('v2_user', function (Blueprint $table) {
    $table->increments('id');
    $table->string('email')->unique();
});
$db->table('v2_user')->insert([
    ['id' => 1, 'email' => 'sender@example.test'],
    ['id' => 2, 'email' => 'recipient@example.test'],
    ['id' => 3, 'email' => 'other@example.test'],
]);
$migration = require dirname(__DIR__) . '/database/migrations/2026_12_01_000001_create_mailbox_messages.php';
$migration->up();

function expect($value, string $message): void { if (!$value) throw new RuntimeException($message); }
function requestAs(int $id, array $fields = []): Request
{
    $request = Request::create('/', 'POST', $fields);
    return $request->setUserResolver(fn () => (object) ['id' => $id]);
}

$composer = new Composer();
$inbox = new Inbox();
$fields = [
    'recipient' => 'recipient@example.test',
    'subject' => '订阅升级完成',
    'body' => "测试正文\n<script>普通文本</script>",
    'request_id' => '3d66ac42-1afc-4d0a-ae3e-c4348bc9f034',
];
$response = $composer->send(requestAs(1, $fields));
$id = $response->getData(true)['data']['id'];
expect($composer->send(requestAs(1, $fields))->getData(true)['data']['id'] === $id, 'Retry must reuse the original message.');
expect(MailboxMessage::query()->count() === 1, 'Retry duplicated a message.');
expect($composer->send(requestAs(1, array_replace($fields, ['body' => 'changed'])))->getStatusCode() === 409, 'Request ID reused with different content.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 1, 'Recipient must see an unread message.');
expect($inbox->unread(requestAs(3))->getData(true)['data']['unread'] === 0, 'Unread count exposed another mailbox.');
$list = $inbox->index(requestAs(2))->getData(true)['data']['messages'];
expect($list[0]['id'] === $id && !array_key_exists('body', $list[0]), 'List must expose only recipient metadata.');
expect($inbox->index(requestAs(3))->getData(true)['data']['messages'] === [], 'List exposed another mailbox.');
expect($inbox->read(requestAs(3), $id)->getStatusCode() === 404, 'Another user must not open or mark this message.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 1, 'A rejected read changed the unread count.');
$opened = $inbox->read(requestAs(2), $id)->getData(true)['data'];
expect($opened['body'] === $fields['body'] && $opened['read_at'], 'Opening must return the complete text and set read_at.');
expect($inbox->read(requestAs(2), $id)->getData(true)['data']['read_at'] === $opened['read_at'], 'Repeated read changed the first read timestamp.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 0, 'Read message left an unread count.');
echo "Private mailbox delivery, retries, recipient isolation and read state passed.\n";
