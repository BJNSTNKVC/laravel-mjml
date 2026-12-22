<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Mail;

use Illuminate\Contracts\Queue\ShouldQueue;

class QueuedWelcomeNotification extends WelcomeNotification implements ShouldQueue {}
