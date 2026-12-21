<?php

use SendCloud\Mail\Mailer;
use SendCloud\Mail\Message;
use SendCloud\Mail\SendCloudClient;
use SendCloud\Util\Attachment;
use SendCloud\Util\HttpClient;
use SendCloud\Util\Mail;
use SendCloud\Util\SmsMsg;
use SendCloud\Util\VoiceMsg;
use yii\httpclient\StreamTransport;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

function check($condition, $description)
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
}

function rejects(callable $operation)
{
    try {
        $operation();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('Unsafe input accepted');
}

Yii::$app = (object) ['charset' => 'UTF-8'];

// Capture prepared requests without contacting SendCloud.
$transport = new class extends StreamTransport {
    public $urls = [];
    public $body;

    public function send($request)
    {
        $request->prepare();
        $options = $request->getOptions();
        check($options['sslVerifyPeer'] && $options['sslVerifyPeerName'], 'Certificate verification');
        check($options['followLocation'] === 0, 'Redirects disabled');
        $url = $request->getFullUrl();
        check(strpos($url, 'https://') === 0, 'HTTPS required');
        $this->urls[] = $url;
        $this->body = $request->getContent();
        $token = $request->client->createRequestLogToken('POST', $url, [], $this->body);
        check($token === 'POST SendCloud', 'Request log redaction');
        return $request->client->createResponse('{"result":true,"statusCode":200}', [
            'http-code' => 200, 'Content-Type' => 'application/json',
        ]);
    }
};
Yii::$container->setSingleton(StreamTransport::class, $transport);

rejects(fn() => new HttpClient('http://example.org'));
rejects(fn() => (new HttpClient('https://example.org'))->post('https://other.example.org/', []));
rejects(fn() => (new Attachment())->setType("text/plain\r\n"));
$message = (new Message())->setFrom('from@example.org')->setTo('to@example.org')->setSubject('Test');
foreach (['', '..', '../file', 'path\\file', '/absolute', "bad\0name", "bad\r\nname", 'bad"name'] as $name) {
    rejects(fn() => $message->attachContent('data', ['fileName' => $name]));
    rejects(fn() => $message->embedContent('data', ['fileName' => $name]));
}
$message->attachContent("private\xff", ['fileName' => '附件.txt']);
$cid = $message->embedContent('second', ['fileName' => '附件.txt']);
check(strpos($cid, 'cid:') === 0, 'Inline content ID');
check(!isset($message->getAttachments()[0]['File']), 'In-memory attachment');
check(!empty($message->toString()) && strpos($message->toString(), 'private') === false, 'Binary content excluded');

$mailer = new class extends Mailer {
    public function deliver($message)
    {
        return $this->sendMessage($message);
    }
};
$mailer->api_user = 'test';
$mailer->api_key = 'secret';
check($mailer->deliver($message), 'Mail delivery');
check(strpos($transport->body, "private\xff") !== false && strpos($transport->body, 'second') !== false, 'Both attachments');
check(strpos($transport->body, '附件.txt') !== false, 'Original filename');
$message->attach(__DIR__ . '/../composer.json', ['fileName' => 'package.json']);
check($mailer->deliver($message) && strpos($transport->body, 'package.json') !== false, 'Local file alias');
$message->attach('php://memory', ['fileName' => 'test.txt']);
check(!$mailer->deliver($message), 'Stream wrappers rejected');
$mail = new Mail('from@example.org', 'to@example.org', 'Test');
$mail->addTo('to@example.org');
foreach (['v1', 'v2'] as $version) {
    $client = new SendCloudClient('user', 'secret', $version);
    $client->sendCommon($mail);
    $client->sendTemplate($mail);
}
$sms = new SmsMsg();
$sms->addPhoneList(['123']);
$sms->addVars('test', 'value');
$client = new SendCloud\Sms\SendCloudClient('test', 'secret');
check($client->send($sms) && $client->sendVoice(new VoiceMsg()), 'SMS and voice');
check(count($transport->urls) === 8, 'Expected request count');
echo "Security checks passed.\n";
