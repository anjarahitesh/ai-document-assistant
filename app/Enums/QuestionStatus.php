<?php

namespace App\Enums;

enum QuestionStatus: string
{
    case Answering = 'answering';
    case Answered = 'answered';
    case Failed = 'failed';
}
