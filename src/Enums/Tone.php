<?php

namespace Pixavel\Enums;

/** What a colour means. The app decides which colour that is, in light and dark. */
enum Tone: string
{
    case Normal = 'normal';
    case Muted = 'muted';
    case Primary = 'primary';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
    case Info = 'info';
}
