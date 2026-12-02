<?php

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\UseSmartestModel;

/**
 * The "Smart" mode: the same assistant, but on the provider's most capable text model.
 */
#[UseSmartestModel]
class SmartAssistant extends Assistant
{
    //
}
