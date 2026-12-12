<?php
// Exercise delivery and the recipient boundary against an isolated SQLite database.
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Http\Controllers\V1\User\MailboxController as Inbox;
use App\Http\Controllers\V2\Admin\MailboxController as Composer;
use App\Models\MailboxMessage;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\ResponseFactory;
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
$app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class,
    (new ReflectionClass(ResponseFactory::class))->newInstanceWithoutConstructor());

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
$legacy = MailboxMessage::query()->create([
    'user_id' => 3, 'sender_id' => 1, 'subject' => '历史私信', 'body' => '升级前已发送',
    'request_id' => '61f64849-f5f1-4db8-8795-6cfa0368c276',
]);
$conversations = require dirname(__DIR__) . '/database/migrations/2026_12_02_000001_add_mailbox_conversations.php';
$conversations->up();
expect($inbox->read(requestAs(3), $legacy->id)->getData(true)['data']['messages'][0]['body'] === '升级前已发送',
    'An existing message must open as the first message of a thread after migration.');

$response = $composer->send(requestAs(1, $fields));
$id = $response->getData(true)['data']['id'];
expect($composer->send(requestAs(1, $fields))->getData(true)['data']['id'] === $id, 'Retry must reuse the original message.');
expect(MailboxMessage::query()->count() === 2, 'Retry duplicated a message.');
expect($composer->send(requestAs(1, array_replace($fields, ['body' => 'changed'])))->getStatusCode() === 409, 'Request ID reused with different content.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 1, 'Recipient must see an unread message.');
expect($inbox->unread(requestAs(3))->getData(true)['data']['unread'] === 0, 'Unread count exposed another mailbox.');
$list = $inbox->index(requestAs(2))->getData(true)['data']['messages'];
expect($list[0]['id'] === $id && !array_key_exists('body', $list[0]), 'List must expose only recipient metadata.');
expect(array_column($inbox->index(requestAs(3))->getData(true)['data']['messages'], 'id') === [$legacy->id], 'List exposed another mailbox.');
expect($inbox->read(requestAs(3), $id)->getStatusCode() === 404, 'Another user must not open or mark this message.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 1, 'A rejected read changed the unread count.');
$opened = $inbox->read(requestAs(2), $id)->getData(true)['data'];
expect($opened['body'] === $fields['body'] && $opened['read_at'], 'Opening must return the complete text and set read_at.');
expect($inbox->read(requestAs(2), $id)->getData(true)['data']['read_at'] === $opened['read_at'], 'Repeated read changed the first read timestamp.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 0, 'Read message left an unread count.');

$userReply = ['body' => '谢谢！我的连接仍然有问题。', 'request_id' => 'e6c717b8-d3b2-4de9-af78-bda18b2c3ea1'];
expect($inbox->reply(requestAs(3, $userReply), $id)->getStatusCode() === 404, 'Another user must not reply to this thread.');
$reply = $inbox->reply(requestAs(2, $userReply), $id)->getData(true)['data'];
expect($reply['from_user'] === true, 'User reply direction is incorrect.');
expect($inbox->reply(requestAs(2, $userReply), $id)->getData(true)['data']['id'] === $reply['id'], 'Reply retry must reuse the same message.');
expect($inbox->reply(requestAs(2, ['body' => 'changed'] + $userReply), $id)->getStatusCode() === 409, 'Conflicting user reply was accepted.');
expect($inbox->read(requestAs(2), $reply['id'])->getStatusCode() === 404, 'A reply ID is not a thread ID.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 0, 'Sending a reply marked the sender unread.');
expect($composer->unread()->getData(true)['data']['unread'] === 1, 'Admin must see the user reply as unread.');
$adminList = $composer->index(requestAs(1))->getData(true)['data']['messages'];
expect($adminList[0]['id'] === $id && $adminList[0]['has_unread_reply'] && $adminList[0]['recipient']['email'] === $fields['recipient'],
    'Admin list must surface the unread thread with the recipient email.');
expect(!$adminList[1]['has_unread_reply'], 'An unrelated thread shows an unread reply.');
$adminThread = $composer->read(requestAs(1), $id)->getData(true)['data'];
expect(array_column($adminThread['messages'], 'id') === [$id, $reply['id']], 'Admin history must show both messages in order.');
expect($composer->unread()->getData(true)['data']['unread'] === 0, 'Admin read left an unread count.');
$answer = ['body' => '请试一下切换节点。', 'request_id' => '1b8cb464-c25f-4d0c-bf97-268e337e0615'];
$answerId = $composer->reply(requestAs(1, $answer), $id)->getData(true)['data']['id'];
expect($composer->reply(requestAs(1, $answer), $id)->getData(true)['data']['id'] === $answerId, 'Repeated admin reply was duplicated.');
expect($composer->unread()->getData(true)['data']['unread'] === 0, 'Admin receives their own reply as unread.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 1, 'Admin reply must trigger the user badge.');
expect($inbox->index(requestAs(2))->getData(true)['data']['messages'][0]['has_unread_reply'], 'User list missed the unread admin reply.');
expect($inbox->unread(requestAs(3))->getData(true)['data']['unread'] === 0, 'An unrelated user saw a badge.');
$thread = $inbox->read(requestAs(2), $id)->getData(true)['data'];
expect(array_column($thread['messages'], 'id') === [$id, $reply['id'], $answerId], 'User history must include the admin follow-up.');
expect($inbox->unread(requestAs(2))->getData(true)['data']['unread'] === 0, 'Opening the conversation must clear its incoming unread replies.');

for ($i = 0; $i < 30; $i++) {
    $composer->reply(requestAs(1, ['body' => "后续消息 $i", 'request_id' => (string) \Illuminate\Support\Str::uuid()]), $id);
}
$latest = $inbox->read(requestAs(2), $id)->getData(true)['data'];
$earlier = $inbox->read(requestAs(2, ['before' => $latest['messages'][0]['id']]), $id)->getData(true)['data'];
expect(count($latest['messages']) === 30 && $latest['has_more'] && !$earlier['has_more'], 'Long histories must paginate.');
expect(array_column($earlier['messages'], 'id') === [$id, $reply['id'], $answerId], 'Older history must preserve order and avoid duplicates.');
$letter = ['subject' => '询问套餐', 'body' => '可以续费吗？', 'user_id' => 2,
    'request_id' => '91f64849-f5f1-4db8-8795-6cfa0368c276'];
$newId = $inbox->send(requestAs(3, $letter))->getData(true)['data']['id'];
expect($inbox->send(requestAs(3, $letter))->getData(true)['data']['id'] === $newId, 'Retry duplicated the letter');
expect($inbox->read(requestAs(2), $newId)->getStatusCode() === 404, 'Sender must not choose another recipient');
$letter['body'] = 'changed';
expect($inbox->send(requestAs(3, $letter))->getStatusCode() === 409, 'Request id reused');
$list = $inbox->index(requestAs(3))->getData(true)['data'];
expect($list['can_send'] && $list['messages'][0]['read_at'], 'Sender should see own letter as read');
expect($composer->unread()->getData(true)['data']['unread'] === 1, 'Staff did not receive the letter');
expect($composer->index(requestAs(1))->getData(true)['data']['messages'][0]['has_unread_reply'], 'Missing staff indicator');
$composer->read(requestAs(1), $newId);
$composer->reply(requestAs(1, ['body' => '可以', 'request_id' => (string) \Illuminate\Support\Str::uuid()]), $newId);
expect($inbox->unread(requestAs(3))->getData(true)['data']['unread'] === 1, 'Staff reply missing');
echo "Mailbox upgrade, two-way replies, retries, recipient isolation, unread indicators and history paging passed.\n";
