<?php

namespace App\Agents;

use Laravel\Ai\AnonymousAgent;

class BeanOriginChatAgent extends AnonymousAgent
{
    /** Keep tool use bounded to one discovery call and a final answer. */
    public function maxSteps(): int
    {
        return 3;
    }
}
