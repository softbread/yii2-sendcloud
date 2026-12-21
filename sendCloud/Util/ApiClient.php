<?php

namespace SendCloud\Util;

use yii\httpclient\Client;

final class ApiClient extends Client
{
    public function createRequest()
    {
        // Yii's StreamTransport disables peer verification by default.
        return parent::createRequest()->addOptions([
            'sslVerifyPeer' => true,
            'sslVerifyPeerName' => true,
            'followLocation' => 0,
            'timeout' => 30,
        ]);
    }

    public function createRequestLogToken($method, $url, $headers, $content)
    {
        // SendCloud puts credentials and private message data in the body.
        return strtoupper($method) . ' SendCloud';
    }
}
