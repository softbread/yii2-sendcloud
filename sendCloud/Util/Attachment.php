<?php

namespace SendCloud\Util;

/**
 *
 * @author xjm
 *
 */
class Attachment implements \JsonSerializable
{
    private $content, $type, $filename, $disposition, $content_id;
    
    public function setType($type)
    {
        if ($type !== null && (!is_string($type) || preg_match('/[\x00-\x1f\x7f]/', $type))) {
            throw new \InvalidArgumentException('Invalid attachment MIME type.');
        }
        $this->type = $type;
    }
    
    public static function validateFilename($filename)
    {
        if (!is_string($filename) || trim($filename) === '' || $filename === '.' || $filename === '..'
            || preg_match('~[\\\\/:"\x00-\x1f\x7f]~', $filename)) {
            throw new \InvalidArgumentException('Expected a plain attachment filename.');
        }
    }

    public function setFilename($filename)
    {
        self::validateFilename($filename);
        $this->filename = $filename;
    }
    
    public function setDisposition($disposition)
    {
        $this->disposition = $disposition;
    }
    
    public function setContentID($content_id)
    {
        $this->content_id = $content_id;
    }
    
    public function jsonSerialize(): array
    {
        return array_filter([
                                'content'     => $this->getContent(),
                                'type'        => $this->getType(),
                                'filename'    => $this->getFilename(),
                                'disposition' => $this->getDisposition(),
                                'content_id'  => $this->getContentID(),
                            ]);
    }
    
    public function getContent()
    {
        return $this->content;
    }
    
    public function setContent($content)
    {
        $this->content = $content;
    }
    
    public function getType()
    {
        return $this->type;
    }
    
    public function getFilename()
    {
        return $this->filename;
    }
    
    public function getDisposition()
    {
        return $this->disposition;
    }
    
    public function getContentID()
    {
        return $this->content_id;
    }
}
