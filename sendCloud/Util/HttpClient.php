<?php

namespace SendCloud\Util;

class HttpClient
{
    private $host;

    public function __construct($host)
    {
        if (strpos($host, 'https://') !== 0) {
            throw new \InvalidArgumentException('SendCloud requires HTTPS.');
        }
        $this->host = rtrim($host, '/');
    }

    private function createPost($url, array $param)
    {
        $client = new ApiClient(['baseUrl' => $this->host]);
        $request = $client->post($url, $param);
        if (strpos($request->getFullUrl(), $this->host . '/') !== 0) {
            throw new \InvalidArgumentException('Unexpected SendCloud endpoint.');
        }
        return $request;
    }
    
    /**
     * @param       $url
     * @param array $param
     * @return \yii\httpclient\Response
     */
    public function post($url, array $param)
    {
        return $this->createPost($url, $param)->send();
    }
    
    /**
     * @param       $url
     * @param array $param
     * @param array $attachments
     * @return \yii\httpclient\Response
     */
    public function postWithAttachments($url, array $param, array $attachments)
    {
        $request = $this->createPost($url, $param);
        
        /** @var Attachment $attachment */
        foreach ($attachments as $attachment) {
            $request->addFileContent(
                'attachments',
                $attachment->getContent(),
                [
                    'fileName' => $attachment->getFilename(),
                    'mimeType' => $attachment->getType(),
                ]
            );
        }
        return $request->send();
    }
}
