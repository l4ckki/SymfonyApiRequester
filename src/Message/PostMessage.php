<?php

namespace App\Message;

final class PostMessage
{
    public function __construct(
        public readonly string $postId
    ) {}   
}
